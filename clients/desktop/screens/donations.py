"""My donation history (GET /me/donations). The API never sends lab results to donors."""

from __future__ import annotations

from screens.base import Screen, label


class DonationsScreen(Screen):
    title_key = "my_donations"

    def build(self) -> None:
        self.table = self.make_table({"col_when": 150, "col_type": 140, "col_volume": 100, "col_status": 120, "col_note": 260})
        self.load()

    def load(self) -> None:
        donations = self.app.call_api(self.app.client.my_donations)
        if donations is None:
            return

        self.clear(self.table)
        for donation in donations:
            self.table.insert("", "end", values=(
                self.when(donation["donated_at"]),
                label(donation["donation_type"]),
                donation["volume_ml"],
                label(donation["status"]),
                donation.get("message", ""),
            ))
