"""My appointments: list, book (date/time picker and drive list) and cancel."""

from __future__ import annotations

from datetime import date, timedelta
from tkinter import messagebox, ttk

from screens.base import Screen, label

BOOKING_DAYS_AHEAD = 120
OPENING_TIMES = [f"{hour:02d}:{minute:02d}" for hour in range(8, 18) for minute in (0, 30)]


class AppointmentsScreen(Screen):
    title_key = "my_appointments"

    def build(self) -> None:
        self.table = self.make_table({"col_when": 160, "col_place": 300, "col_status": 140})
        ttk.Button(self.body, text=self.text("cancel_selected"), command=self.cancel_selected).pack(anchor="w")

        self.build_booking_form()
        self.load()

    def build_booking_form(self) -> None:
        form = ttk.LabelFrame(self.body, text=self.text("book"), padding=8)
        form.pack(fill="x", pady=(12, 0))

        tomorrow = date.today() + timedelta(days=1)
        days = [(tomorrow + timedelta(days=offset)).isoformat() for offset in range(BOOKING_DAYS_AHEAD)]

        ttk.Label(form, text=self.text("date")).grid(row=0, column=0, sticky="w")
        self.day = ttk.Combobox(form, values=days, state="readonly", width=12)
        self.day.set(days[0])
        self.day.grid(row=0, column=1, padx=6, pady=3, sticky="w")

        ttk.Label(form, text=self.text("time")).grid(row=0, column=2, sticky="w")
        self.time = ttk.Combobox(form, values=OPENING_TIMES, state="readonly", width=7)
        self.time.set("10:00")
        self.time.grid(row=0, column=3, padx=6, pady=3, sticky="w")

        ttk.Label(form, text=self.text("place")).grid(row=1, column=0, sticky="w")
        self.place = ttk.Combobox(form, state="readonly", width=60)
        self.place.grid(row=1, column=1, columnspan=3, padx=6, pady=3, sticky="w")

        ttk.Label(form, text=self.text("notes")).grid(row=2, column=0, sticky="w")
        self.notes = ttk.Entry(form, width=62)
        self.notes.grid(row=2, column=1, columnspan=3, padx=6, pady=3, sticky="w")

        ttk.Button(form, text=self.text("book"), command=self.book).grid(row=3, column=3, sticky="e", pady=(6, 0))

    def load(self) -> None:
        appointments = self.app.call_api(self.app.client.my_appointments)
        if appointments is None:
            return

        self.rows = {}
        self.clear(self.table)
        for appointment in appointments:
            row = self.table.insert("", "end", values=(
                self.when(appointment["scheduled_at"]),
                appointment.get("place") or self.text("main_centre"),
                label(appointment["status"]),
            ))
            self.rows[row] = appointment

        drives = self.app.call_api(self.app.client.blood_drives) or []
        # Only active drives with free places can take bookings (the server checks it too).
        self.drives = [d for d in drives if d["status"]["value"] == "active" and d.get("places_left", 1) > 0]
        self.place["values"] = [self.text("main_centre")] + [
            f"{d['title']} – {d['city']} ({self.when(d['starts_at'])} → {self.when(d['ends_at'])})" for d in self.drives
        ]
        self.place.current(0)

    def book(self) -> None:
        index = self.place.current()
        drive_id = self.drives[index - 1]["id"] if index > 0 else None
        scheduled_at = f"{self.day.get()} {self.time.get()}"

        result = self.app.call_api(lambda: self.app.client.book_appointment(scheduled_at, drive_id, self.notes.get().strip() or None))
        if result is not None:
            messagebox.showinfo(self.text("done"), self.text("booked"), parent=self.app)
            self.load()

    def cancel_selected(self) -> None:
        selection = self.table.selection()
        if not selection:
            messagebox.showinfo(self.text("my_appointments"), self.text("select_row"), parent=self.app)
            return

        appointment = self.rows[selection[0]]
        if not messagebox.askyesno(self.text("cancel_selected"), self.text("cancel_confirm", when=self.when(appointment["scheduled_at"])), parent=self.app):
            return

        if self.app.call_api(lambda: self.app.client.cancel_appointment(appointment["id"])) is not None:
            messagebox.showinfo(self.text("done"), self.text("cancelled"), parent=self.app)
            self.load()
