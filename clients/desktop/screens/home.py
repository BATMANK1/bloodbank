"""Home menu: buttons for the screens this user's permissions allow."""

from __future__ import annotations

from tkinter import ttk

from screens.base import Screen


class HomeScreen(Screen):
    title_key = "app_title"
    show_back = False

    def build(self) -> None:
        from screens.appointments import AppointmentsScreen
        from screens.donations import DonationsScreen
        from screens.eligibility import EligibilityScreen
        from screens.requests_screen import RequestsScreen
        from screens.stock import StockScreen

        session = self.app.client.session
        ttk.Label(self.body, text=self.text("logged_in_as", name=session.name)).pack(anchor="w", pady=(0, 12))

        menu = [
            (session.is_donor, "my_eligibility", EligibilityScreen),
            (session.is_donor and session.can("appointments.book-own"), "my_appointments", AppointmentsScreen),
            (session.is_donor and session.can("donations.view-own"), "my_donations", DonationsScreen),
            (session.can("inventory.view"), "stock", StockScreen),
            (session.can("requests.view"), "requests", RequestsScreen),
        ]

        shown = 0
        for allowed, key, screen in menu:
            if allowed:
                ttk.Button(self.body, text=self.text(key), width=32, command=lambda s=screen: self.app.show(s)).pack(anchor="w", pady=4)
                shown += 1

        if shown == 0:
            ttk.Label(self.body, text=self.text("no_access")).pack(anchor="w")

        ttk.Button(self.body, text=self.text("logout"), command=self.logout).pack(anchor="w", pady=(24, 0))

    def logout(self) -> None:
        from screens.login import LoginScreen

        self.app.call_api(self.app.client.logout)
        self.app.client.session = None
        self.app.show(LoginScreen)
