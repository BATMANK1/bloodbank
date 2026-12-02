"""Settings: API base URL and language (sent as Accept-Language)."""

from __future__ import annotations

from tkinter import messagebox, ttk

from screens.base import Screen
from settings import Settings
from texts import LANGUAGES


class SettingsScreen(Screen):
    title_key = "settings"
    show_back = False

    def build(self) -> None:
        form = ttk.Frame(self.body)
        form.pack(anchor="n", pady=20)

        ttk.Label(form, text=self.text("base_url")).grid(row=0, column=0, sticky="w", pady=4)
        self.base_url = ttk.Entry(form, width=44)
        self.base_url.insert(0, self.app.settings.base_url)
        self.base_url.grid(row=0, column=1, pady=4)

        ttk.Label(form, text=self.text("language")).grid(row=1, column=0, sticky="w", pady=4)
        self.language = ttk.Combobox(form, values=list(LANGUAGES.values()), state="readonly", width=20)
        self.language.set(LANGUAGES[self.app.settings.language])
        self.language.grid(row=1, column=1, sticky="w", pady=4)

        buttons = ttk.Frame(form)
        buttons.grid(row=2, column=1, sticky="e", pady=10)
        ttk.Button(buttons, text=self.text("back"), command=self.back).pack(side="left", padx=4)
        ttk.Button(buttons, text=self.text("save"), command=self.save).pack(side="left")

    def save(self) -> None:
        code = next(code for code, name in LANGUAGES.items() if name == self.language.get())
        self.app.apply_settings(Settings(base_url=self.base_url.get().strip() or Settings().base_url, language=code))
        messagebox.showinfo(self.text("settings"), self.text("settings_saved"), parent=self.app)
        self.back()

    def back(self) -> None:
        from screens.login import LoginScreen

        self.app.show(LoginScreen)
