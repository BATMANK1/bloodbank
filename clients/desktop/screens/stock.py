"""Stock summary: available units per blood type × component, low rows marked (GET /inventory/summary)."""

from __future__ import annotations

from tkinter import ttk

from screens.base import Screen


class StockScreen(Screen):
    title_key = "stock"

    def build(self) -> None:
        self.legend = ttk.Label(self.body, text="")
        self.legend.pack(anchor="w")
        self.table = None
        ttk.Button(self.body, text=self.text("refresh"), command=self.load).pack(anchor="w", side="bottom", pady=6)
        self.load()

    def load(self) -> None:
        result = self.app.call_api(self.app.client.stock_summary)
        if result is None:
            return
        rows, threshold = result

        if self.table is None:
            # Columns come from the server's component list (with translated labels).
            components = rows[0]["components"] if rows else []
            self.component_keys = [c["component"]["value"] for c in components]
            self.table = self.make_table(
                {"blood_type": 90, **{key: 120 for key in self.component_keys}},
                headings={c["component"]["value"]: c["component"]["label"] for c in components},
            )
            self.table.tag_configure("low", background="#fde2e1")

        self.legend.configure(text=self.text("low_legend", threshold=threshold))
        self.clear(self.table)
        for row in rows:
            cells = {c["component"]["value"]: c for c in row["components"]}
            values = [row["blood_type"]]
            for key in self.component_keys:
                cell = cells[key]
                # The word LOW, not only the colour, marks a low cell.
                values.append(f"{cell['available']}  ⚠ {self.text('low_marker')}" if cell["low"] else str(cell["available"]))
            is_low = any(cells[key]["low"] for key in self.component_keys)
            self.table.insert("", "end", values=values, tags=("low",) if is_low else ())
