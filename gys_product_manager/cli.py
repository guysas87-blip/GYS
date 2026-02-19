from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path
from typing import Any

from .app import GYSProductManager
from .config import APIConfig
from .interactive import run_interactive_shell


def _load_json(path: str) -> dict[str, Any]:
    return json.loads(Path(path).read_text(encoding="utf-8"))


def build_parser(app: GYSProductManager | None = None) -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(description="GYS PRODUCT MENGER")
    parser.add_argument(
        "--config",
        default="api_config.json",
        help="Path to API config JSON file (default: api_config.json)",
    )

    sub = parser.add_subparsers(dest="command")

    get_product = sub.add_parser("get-product", help="Load product full data")
    get_product.add_argument("product_id", type=int)

    sub.add_parser("list-attributes", help="List product attributes from site")

    save_product = sub.add_parser("save-product", help="Create or update product")
    save_product.add_argument("--product-json", required=True, help="Path to product payload JSON")
    save_product.add_argument("--product-id", type=int)

    variable_builder = sub.add_parser("build-variable", help="Create variable product with generated variations")
    variable_builder.add_argument("--product-json", required=True)
    variable_builder.add_argument("--regular-price", required=True)
    variable_builder.add_argument("--sku-prefix", required=True)

    if app is not None:
        for command_name in app.commands:
            sub.add_parser(command_name, help=f"Plugin command: {command_name}")

    return parser


def _load_app(config_path: str) -> GYSProductManager:
    config_file = Path(config_path)
    if not config_file.exists():
        raise SystemExit(
            f"Config file not found: {config_path}. Create it (see README) or pass --config <path>."
        )
    config = APIConfig.from_file(config_file)
    app = GYSProductManager(config)
    app.load_plugins()
    return app


def main() -> None:
    # If user runs `python main.py` without arguments, open interactive mode.
    if len(sys.argv) == 1:
        app = _load_app("api_config.json")
        run_interactive_shell(app)
        return

    bootstrap = argparse.ArgumentParser(add_help=False)
    bootstrap.add_argument("--config", default="api_config.json")
    known_args, _ = bootstrap.parse_known_args()

    app: GYSProductManager | None = None
    if Path(known_args.config).exists():
        app = _load_app(known_args.config)

    parser = build_parser(app)
    args = parser.parse_args()

    if app is None:
        app = _load_app(args.config)

    if args.command == "get-product":
        result = app.get_product_full_data(args.product_id)
    elif args.command == "list-attributes":
        result = app.products.list_attributes()
    elif args.command == "save-product":
        payload = _load_json(args.product_json)
        result = app.products.create_or_update_product(payload, args.product_id)
    elif args.command == "build-variable":
        payload = _load_json(args.product_json)
        result = app.build_variable_product(payload, args.regular_price, args.sku_prefix)
    elif args.command is not None:
        plugin_handler = app.commands.get(args.command)
        if plugin_handler is None:
            raise SystemExit(f"Unknown command: {args.command}")
        result = plugin_handler(args, app)
    else:
        run_interactive_shell(app)
        return

    print(json.dumps(result, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()
