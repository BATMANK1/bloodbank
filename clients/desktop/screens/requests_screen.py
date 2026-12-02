"""Hospital requests: pending/approved list and fulfil (shows the issued unit numbers)."""

from __future__ import annotations

from tkinter import messagebox, ttk

from screens.base import Screen, label

STATUSES = ["pending", "approved", "partially_fulfilled"]


class RequestsScreen(Screen):
    title_key = "requests"

    def build(self) -> None:
        filters = ttk.Frame(self.body)
        filters.pack(fill="x")
        ttk.Label(filters, text=self.text("status_filter")).pack(side="left")
        self.status = ttk.Combobox(filters, values=[self.text("all"), *STATUSES], state="readonly", width=22)
        self.status.set("approved")
        self.status.pack(side="left", padx=6)
        self.status.bind("<<ComboboxSelected>>", lambda _event: self.load())
        ttk.Button(filters, text=self.text("refresh"), command=self.load).pack(side="left")

        self.table = self.make_table({
            "col_code": 130, "col_hospital": 200, "blood_type": 70, "col_component": 100,
            "col_units": 110, "col_urgency": 90, "col_status": 130, "col_needed_by": 100,
        })
        self.table.tag_configure("emergency", foreground="#9b1c1c")

        if self.app.client.session.can("requests.fulfil"):
            ttk.Button(self.body, text=self.text("fulfil_selected"), command=self.fulfil_selected).pack(anchor="w")
        self.load()

    def load(self) -> None:
        status = self.status.get()
        requests_list = self.app.call_api(lambda: self.app.client.blood_requests(None if status == self.text("all") else status))
        if requests_list is None:
            return

        self.rows = {}
        self.clear(self.table)
        for item in requests_list:
            row = self.table.insert("", "end", values=(
                item["request_code"],
                (item.get("hospital") or {}).get("name", ""),
                item.get("blood_type", ""),
                label(item["component"]),
                f"{item.get('units_issued', 0)} / {item['units_requested']}",
                label(item["urgency"]),
                label(item["status"]),
                item["needed_by"],
            ), tags=("emergency",) if item["urgency"]["value"] == "emergency" else ())
            self.rows[row] = item

    def fulfil_selected(self) -> None:
        selection = self.table.selection()
        if not selection:
            messagebox.showinfo(self.text("requests"), self.text("select_row"), parent=self.app)
            return

        item = self.rows[selection[0]]
        if not messagebox.askyesno(self.text("fulfil_selected"), self.text("fulfil_confirm", code=item["request_code"]), parent=self.app):
            return

        result = self.app.call_api(lambda: self.app.client.fulfil_request(item["id"]))
        if result is None:
            return

        units = "\n".join(f"• {u['unit_number']} ({u.get('blood_type', '')}, {label(u['component'])})" for u in result["issued_units"])
        messagebox.showinfo(self.text("done"), f"{result['message']}\n\n{self.text('issued_units')}\n{units}", parent=self.app)
        self.load()
