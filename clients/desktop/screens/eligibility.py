"""My eligibility: can I donate today, why not, and from when (GET /me/eligibility)."""

from __future__ import annotations

from tkinter import ttk

from screens.base import Screen


class EligibilityScreen(Screen):
    title_key = "my_eligibility"

    def build(self) -> None:
        self.content = ttk.Frame(self.body)
        self.content.pack(fill="both", expand=True)
        ttk.Button(self.body, text=self.text("refresh"), command=self.load).pack(anchor="w", pady=8)
        self.load()

    def load(self) -> None:
        result = self.app.call_api(self.app.client.my_eligibility)
        if result is None:
            return

        for widget in self.content.winfo_children():
            widget.destroy()

        eligible = result["eligible"]
        # Text and a symbol, not colour alone (SPEC §9).
        headline = ("✔ " + self.text("eligible_yes")) if eligible else ("✖ " + self.text("eligible_no"))
        ttk.Label(self.content, text=headline, font=("Segoe UI", 13, "bold"),
                  foreground="#146c43" if eligible else "#9b1c1c").pack(anchor="w", pady=4)

        if not eligible:
            if result["reasons"]:
                ttk.Label(self.content, text=self.text("reasons")).pack(anchor="w", pady=(8, 2))
                for reason in result["reasons"]:
                    ttk.Label(self.content, text="• " + reason, wraplength=760).pack(anchor="w")

            next_date = result.get("next_eligible_date")
            text = self.text("next_date", date=next_date) if next_date else self.text("no_next_date")
            ttk.Label(self.content, text=text).pack(anchor="w", pady=(10, 0))
