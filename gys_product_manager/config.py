from __future__ import annotations

import json
import os
from dataclasses import dataclass
from pathlib import Path


@dataclass(slots=True)
class APIConfig:
    """WooCommerce API credentials and endpoint configuration."""

    base_url: str
    consumer_key: str
    consumer_secret: str
    timeout_seconds: int = 30

    @classmethod
    def from_file(cls, file_path: str | Path) -> "APIConfig":
        path = Path(file_path)
        data = json.loads(path.read_text(encoding="utf-8"))
        return cls(
            base_url=data["base_url"],
            consumer_key=data["consumer_key"],
            consumer_secret=data["consumer_secret"],
            timeout_seconds=data.get("timeout_seconds", 30),
        )

    @classmethod
    def from_env(cls) -> "APIConfig":
        return cls(
            base_url=os.environ["WC_BASE_URL"],
            consumer_key=os.environ["WC_CONSUMER_KEY"],
            consumer_secret=os.environ["WC_CONSUMER_SECRET"],
            timeout_seconds=int(os.environ.get("WC_TIMEOUT", "30")),
        )
