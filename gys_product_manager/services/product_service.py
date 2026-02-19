from __future__ import annotations

from dataclasses import dataclass
from itertools import product
from typing import Any

from ..api_client import WooCommerceAPIClient


@dataclass(slots=True)
class ProductVariantDefinition:
    attribute_name: str
    options: list[str]


class ProductService:
    def __init__(self, api_client: WooCommerceAPIClient):
        self.api = api_client

    def get_product(self, product_id: int) -> dict[str, Any]:
        return self.api.get(f"products/{product_id}")

    def list_attributes(self) -> list[dict[str, Any]]:
        return self.api.get("products/attributes", params={"per_page": 100})

    def create_product(self, payload: dict[str, Any]) -> dict[str, Any]:
        return self.api.post("products", payload)

    def update_product(self, product_id: int, payload: dict[str, Any]) -> dict[str, Any]:
        return self.api.put(f"products/{product_id}", payload)

    def create_or_update_product(
        self, payload: dict[str, Any], product_id: int | None = None
    ) -> dict[str, Any]:
        if product_id is None:
            return self.create_product(payload)
        return self.update_product(product_id, payload)

    def generate_variations_payload(
        self, attributes: list[ProductVariantDefinition],
        regular_price: str,
        sku_prefix: str,
    ) -> list[dict[str, Any]]:
        if not attributes:
            return []

        option_sets = [attr.options for attr in attributes]
        variations: list[dict[str, Any]] = []

        for idx, option_combo in enumerate(product(*option_sets), start=1):
            combo_attributes = []
            sku_parts = [sku_prefix]
            for attr, option in zip(attributes, option_combo, strict=True):
                combo_attributes.append({"name": attr.attribute_name, "option": option})
                sku_parts.append(option.replace(" ", "-").upper())

            variations.append(
                {
                    "regular_price": regular_price,
                    "sku": "-".join(sku_parts) + f"-{idx}",
                    "attributes": combo_attributes,
                }
            )

        return variations

    def create_variations(self, product_id: int, variations: list[dict[str, Any]]) -> dict[str, Any]:
        return self.api.post(f"products/{product_id}/variations/batch", {"create": variations})
