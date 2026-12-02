"""Base class of all screens: a frame with a title row and a Back button."""

from __future__ import annotations

from tkinter import ttk
from typing import TYPE_CHECKING

if TYPE_CHECKING:
    from app import App


class Screen(ttk.Frame):
    title_key = ""
    show_back = True

    def __init__(self, app: "App", **options: object):
        super().__init__(app)
        self.app = app

        header = ttk.Frame(self)
        header.pack(fill="x", pady=(0, 10))
        ttk.Label(header, text=self.text(self.title_key), font=("Segoe UI", 14, "bold")).pack(side="left")
        if self.show_back:
            ttk.Button(header, text=self.text("back"), command=app.go_home).pack(side="right")

        self.body = ttk.Frame(self)
        self.body.pack(fill="both", expand=True)
        self.build(**options)

    def text(self, key: str, **values: object) -> str:
        return self.app.text(key, **values)

    def build(self, **options: object) -> None:
        """Create the widgets of the screen inside self.body."""
        raise NotImplementedError

    def make_table(self, columns: dict[str, int], headings: dict[str, str] | None = None) -> ttk.Treeview:
        """A Treeview with a vertical scrollbar.

        `columns` maps a column key to its width in pixels. The heading is
        `headings[key]` when given, otherwise the texts.py text for the key.
        """
        headings = headings or {}
        frame = ttk.Frame(self.body)
        frame.pack(fill="both", expand=True, pady=6)
        table = ttk.Treeview(frame, columns=list(columns), show="headings", selectmode="browse")
        for key, width in columns.items():
            table.heading(key, text=headings.get(key) or self.text(key))
            table.column(key, width=width, anchor="w")
        scrollbar = ttk.Scrollbar(frame, orient="vertical", command=table.yview)
        table.configure(yscrollcommand=scrollbar.set)
        table.pack(side="left", fill="both", expand=True)
        scrollbar.pack(side="right", fill="y")
        return table

    @staticmethod
    def clear(table: ttk.Treeview) -> None:
        table.delete(*table.get_children())

    @staticmethod
    def when(iso: str | None) -> str:
        """'2026-12-05T10:00:00+00:00' -> '2026-12-05 10:00'."""
        return (iso or "")[:16].replace("T", " ")


def label(value: dict | None) -> str:
    """The translated label of an enum object {"value", "label"} from the API."""
    return (value or {}).get("label", "")
