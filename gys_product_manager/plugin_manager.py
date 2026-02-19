from __future__ import annotations

import importlib.util
from pathlib import Path
from types import ModuleType


class PluginManager:
    """Loads plugins from a folder. Each plugin should implement register(app)."""

    def __init__(self, plugins_dir: str | Path):
        self._plugins_dir = Path(plugins_dir)
        self.loaded_modules: list[ModuleType] = []

    def load(self, app: object) -> None:
        if not self._plugins_dir.exists():
            return

        for plugin_file in sorted(self._plugins_dir.glob("*.py")):
            if plugin_file.name.startswith("_"):
                continue
            module = self._load_module(plugin_file)
            register = getattr(module, "register", None)
            if callable(register):
                register(app)
            self.loaded_modules.append(module)

    def _load_module(self, file_path: Path) -> ModuleType:
        module_name = f"gys_plugin_{file_path.stem}"
        spec = importlib.util.spec_from_file_location(module_name, file_path)
        if spec is None or spec.loader is None:
            raise RuntimeError(f"Cannot load plugin from {file_path}")
        module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(module)
        return module
