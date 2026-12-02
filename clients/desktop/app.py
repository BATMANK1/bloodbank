"""Blood Bank desktop client: entry point.

A third-party style app that only talks to the REST API (api_client.py).
Run it with:  python app.py
"""

from __future__ import annotations

import tkinter as tk
from tkinter import messagebox, ttk
from typing import Callable, TypeVar

from api_client import ApiClient, ApiError, AuthenticationError, ForbiddenError, NetworkError, ValidationError
from screens.base import Screen
from screens.home import HomeScreen
from screens.login import LoginScreen
from settings import Settings
from texts import t

T = TypeVar("T")


class App(tk.Tk):
    """The main window. It shows one screen (a ttk.Frame) at a time."""

    def __init__(self, settings: Settings | None = None, client: ApiClient | None = None):
        super().__init__()
        self.settings = settings or Settings.load()
        self.client = client or ApiClient(self.settings.base_url, self.settings.language)
        self.screen: Screen | None = None

        self.title(t(self.settings.language, "app_title"))
        self.geometry("900x600")
        self.minsize(640, 420)
        ttk.Style(self).configure("Treeview", rowheight=24)

        self.protocol("WM_DELETE_WINDOW", self.quit_app)
        self.show(LoginScreen)

    # ---- helpers used by every screen --------------------------------------

    def text(self, key: str, **values: object) -> str:
        return t(self.settings.language, key, **values)

    def show(self, screen_class: type[Screen], **options: object) -> Screen:
        """Replace the current screen."""
        if self.screen is not None:
            self.screen.destroy()
            self.screen = None

        screen = screen_class(self, **options)
        if self.screen is not None:
            # The new screen already moved on while loading (e.g. a 401 sent us to login).
            screen.destroy()
            return self.screen

        self.screen = screen
        screen.pack(fill="both", expand=True, padx=12, pady=12)
        return screen

    def call_api(self, action: Callable[[], T]) -> T | None:
        """Run an API call and show a friendly message when it fails.

        A 401 at any time returns to the login screen. Returns None on error.
        """
        try:
            return action()
        except AuthenticationError as error:
            self.show(LoginScreen, message=f"{self.text('session_expired')}\n{error.message}")
        except NetworkError as error:
            messagebox.showerror(self.text("network_error"), error.message, parent=self)
        except ForbiddenError as error:
            messagebox.showwarning(self.text("forbidden"), error.message, parent=self)
        except ValidationError as error:
            messagebox.showwarning(self.text("invalid_input"), error.details(), parent=self)
        except ApiError as error:
            messagebox.showerror(self.text("error"), error.details(), parent=self)
        return None

    def apply_settings(self, settings: Settings) -> None:
        """Use a new base URL and language. Logs out, because the token belongs to the old server."""
        if self.client.session is not None:
            try:
                self.client.logout()
            except ApiError:
                pass
        settings.save()
        self.settings = settings
        self.client = ApiClient(settings.base_url, settings.language)
        self.title(self.text("app_title"))

    def go_home(self) -> None:
        self.show(HomeScreen)

    def quit_app(self) -> None:
        """Revoke the token when the window is closed."""
        if self.client.session is not None:
            try:
                self.client.logout()
            except ApiError:
                pass
        self.destroy()


if __name__ == "__main__":
    App().mainloop()
