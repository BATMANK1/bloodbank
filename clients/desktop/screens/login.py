"""Login screen. The token is kept in memory only (ApiClient.session)."""

from __future__ import annotations

from tkinter import messagebox, ttk

from screens.base import Screen


class LoginScreen(Screen):
    title_key = "login_title"
    show_back = False

    def build(self, message: str | None = None) -> None:
        form = ttk.Frame(self.body)
        form.pack(anchor="n", pady=20)

        if message:
            ttk.Label(form, text=message, foreground="#9b1c1c", wraplength=420).grid(row=0, column=0, columnspan=2, pady=(0, 12), sticky="w")

        ttk.Label(form, text=self.text("email")).grid(row=1, column=0, sticky="w", pady=4)
        self.email = ttk.Entry(form, width=36)
        self.email.grid(row=1, column=1, pady=4)

        ttk.Label(form, text=self.text("password")).grid(row=2, column=0, sticky="w", pady=4)
        self.password = ttk.Entry(form, width=36, show="•")
        self.password.grid(row=2, column=1, pady=4)

        buttons = ttk.Frame(form)
        buttons.grid(row=3, column=1, sticky="e", pady=10)
        ttk.Button(buttons, text=self.text("settings"), command=self.open_settings).pack(side="left", padx=4)
        ttk.Button(buttons, text=self.text("login"), command=self.submit).pack(side="left")

        ttk.Label(form, text=self.app.settings.base_url, foreground="#666").grid(row=4, column=0, columnspan=2, sticky="w")

        self.email.focus_set()
        self.password.bind("<Return>", lambda _event: self.submit())

    def submit(self) -> None:
        email, password = self.email.get().strip(), self.password.get()
        if not email or not password:
            messagebox.showinfo(self.text("login_title"), self.text("fill_login"), parent=self.app)
            return

        if self.app.call_api(lambda: self.app.client.login(email, password)) is not None:
            self.app.go_home()

    def open_settings(self) -> None:
        from screens.settings_screen import SettingsScreen

        self.app.show(SettingsScreen)
