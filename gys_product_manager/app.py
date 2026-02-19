from __future__ import annotations

from pathlib import Path
from typing import Any

from .api_client import WooCommerceAPIClient
from .config import APIConfig
from .plugin_manager import PluginManager
from .services.product_service import ProductService, ProductVariantDefinition


class GYSProductManager:
    """Application facade for product management workflows."""

    def __init__(self, config: APIConfig, plugins_dir: str | Path = "gys_product_manager/plugins"):
        self.client = WooCommerceAPIClient(config)
        self.products = ProductService(self.client)
        self.plugin_manager = PluginManager(plugins_dir)
        self.commands: dict[str, Any] = {}

    def register_command(self, name: str, handler: Any) -> None:
        self.commands[name] = handler

    def load_plugins(self) -> None:
        self.plugin_manager.load(self)

    def get_product_full_data(self, product_id: int) -> dict[str, Any]:
        product = self.products.get_product(product_id)
        if product.get("type") == "variable":
            product["variations_data"] = self.client.get(
                f"products/{product_id}/variations", params={"per_page": 100}
            )
        return product

    def build_variable_product(self, product_payload: dict[str, Any], regular_price: str, sku_prefix: str) -> dict[str, Any]:
        attributes = [
            ProductVariantDefinition(
                attribute_name=attr["name"],
                options=attr["options"],
            )
            for attr in product_payload.get("attributes", [])
            if attr.get("variation")
        ]
        created = self.products.create_product(product_payload)
        variations = self.products.generate_variations_payload(attributes, regular_price, sku_prefix)
        if variations:
            self.products.create_variations(created["id"], variations)
        return self.get_product_full_data(created["id"])
