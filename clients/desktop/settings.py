"""Settings of the desktop app: API base URL and language, kept in settings.json next to app.py."""

from __future__ import annotations

import json
import sys
from dataclasses import asdict, dataclass
from pathlib import Path

from api_client import DEFAULT_BASE_URL

# Next to app.py, or next to the .exe when built with PyInstaller.
_HOME = Path(sys.executable).parent if getattr(sys, "frozen", False) else Path(__file__).parent
SETTINGS_FILE = _HOME / "settings.json"


@dataclass
class Settings:
    base_url: str = DEFAULT_BASE_URL
    language: str = "en"

    @classmethod
    def load(cls, path: Path = SETTINGS_FILE) -> "Settings":
        try:
            data = json.loads(path.read_text(encoding="utf-8"))
        except (OSError, ValueError):
            return cls()
        return cls(
            base_url=str(data.get("base_url") or DEFAULT_BASE_URL),
            language="ar" if data.get("language") == "ar" else "en",
        )

    def save(self, path: Path = SETTINGS_FILE) -> None:
        path.write_text(json.dumps(asdict(self), indent=2), encoding="utf-8")
