from __future__ import annotations

import json
from typing import Any
from urllib.parse import urlencode
from urllib.request import Request, urlopen

from .config import APIConfig


class WooCommerceAPIClient:
    """Thin HTTP client for WooCommerce REST API."""

    def __init__(self, config: APIConfig):
        self._config = config

    @property
    def api_root(self) -> str:
        return f"{self._config.base_url.rstrip('/')}/wp-json/wc/v3"

    def _request(self, method: str, endpoint: str, **kwargs: Any) -> Any:
        params = kwargs.pop("params", {})
        params.update(
            {
                "consumer_key": self._config.consumer_key,
                "consumer_secret": self._config.consumer_secret,
            }
        )
        query = urlencode(params)
        url = f"{self.api_root}/{endpoint.lstrip('/')}"
        if query:
            url = f"{url}?{query}"

        payload = kwargs.pop("json", None)
        data = None
        headers = {}
        if payload is not None:
            data = json.dumps(payload).encode("utf-8")
            headers["Content-Type"] = "application/json"

        request = Request(url=url, method=method.upper(), data=data, headers=headers)
        with urlopen(request, timeout=self._config.timeout_seconds) as response:
            body = response.read().decode("utf-8")
            if body:
                return json.loads(body)
            return None

    def get(self, endpoint: str, params: dict[str, Any] | None = None) -> Any:
        return self._request("GET", endpoint, params=params or {})

    def post(self, endpoint: str, payload: dict[str, Any]) -> Any:
        return self._request("POST", endpoint, json=payload)

    def put(self, endpoint: str, payload: dict[str, Any]) -> Any:
        return self._request("PUT", endpoint, json=payload)
