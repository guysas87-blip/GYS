from __future__ import annotations

import json
from pathlib import Path
from typing import Any

from .app import GYSProductManager


def _prompt_json_path(label: str) -> dict[str, Any]:
    path = input(f"{label} (path to JSON file): ").strip()
    return json.loads(Path(path).read_text(encoding="utf-8"))


def run_interactive_shell(app: GYSProductManager) -> None:
    """Simple interactive mode for non-technical users running main.py directly."""
    menu = """
=== GYS PRODUCT MENGER ===
1) Get product full data
2) List attributes
3) Create new product (from JSON)
4) Update product (from JSON)
5) Build variable product automatically
6) Exit
Choose an option: """

    while True:
        choice = input(menu).strip()

        if choice == "1":
            product_id = int(input("Product ID: ").strip())
            result = app.get_product_full_data(product_id)
        elif choice == "2":
            result = app.products.list_attributes()
        elif choice == "3":
            payload = _prompt_json_path("Product payload")
            result = app.products.create_product(payload)
        elif choice == "4":
            product_id = int(input("Product ID to update: ").strip())
            payload = _prompt_json_path("Product payload")
            result = app.products.update_product(product_id, payload)
        elif choice == "5":
            payload = _prompt_json_path("Variable product payload")
            regular_price = input("Regular price for generated variations: ").strip()
            sku_prefix = input("SKU prefix: ").strip()
            result = app.build_variable_product(payload, regular_price, sku_prefix)
        elif choice == "6":
            print("Bye.")
            break
        else:
            print("Invalid option, try again.")
            continue

        print(json.dumps(result, ensure_ascii=False, indent=2))
