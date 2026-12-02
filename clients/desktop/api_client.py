"""All HTTP calls to the Blood Bank REST API (docs/API.md) and their error handling.

The screens never use `requests` directly: they call ApiClient methods and catch
the exceptions below to show friendly messages.
"""

from __future__ import annotations

from dataclasses import dataclass, field
from typing import Any

import requests

DEFAULT_BASE_URL = "http://bloodbank.test/api/v1"
TIMEOUT_SECONDS = 15


class ApiError(Exception):
    """Any error answer from the API. `message` is already translated by the server."""

    def __init__(self, message: str, status: int | None = None, errors: dict[str, list[str]] | None = None):
        super().__init__(message)
        self.message = message
        self.status = status
        self.errors = errors or {}

    def details(self) -> str:
        """The message plus every field error on its own line (for 422)."""
        lines = [self.message]
        for field_name, messages in self.errors.items():
            for text in messages:
                if text != self.message:
                    lines.append(f"• {field_name}: {text}")
        return "\n".join(lines)


class NetworkError(ApiError):
    """The server could not be reached (wrong URL, Laragon stopped, timeout)."""


class AuthenticationError(ApiError):
    """401: no token, or the token was revoked. The app goes back to the login screen."""


class ForbiddenError(ApiError):
    """403: the user lacks the permission."""


class ValidationError(ApiError):
    """422: invalid input or a business rule; `errors` holds the field messages."""


@dataclass
class Session:
    """The logged-in user, as returned by POST /auth/login."""

    token: str
    user: dict[str, Any]
    permissions: set[str] = field(default_factory=set)

    @property
    def name(self) -> str:
        return self.user.get("name", "")

    @property
    def is_donor(self) -> bool:
        return self.user.get("donor") is not None and "appointments.book-own" in self.permissions

    @property
    def is_staff(self) -> bool:
        return "inventory.view" in self.permissions or "requests.view" in self.permissions

    def can(self, permission: str) -> bool:
        return permission in self.permissions


class ApiClient:
    """A small wrapper around requests.Session for /api/v1."""

    def __init__(self, base_url: str = DEFAULT_BASE_URL, language: str = "en", http: requests.Session | None = None):
        self.base_url = base_url.rstrip("/")
        self.language = language
        self.http = http or requests.Session()
        self.session: Session | None = None

    # ---- low level -------------------------------------------------------

    def _request(self, method: str, path: str, *, params: dict | None = None, json: dict | None = None) -> Any:
        headers = {"Accept": "application/json", "Accept-Language": self.language}
        if self.session is not None:
            headers["Authorization"] = f"Bearer {self.session.token}"

        try:
            response = self.http.request(
                method, f"{self.base_url}/{path.lstrip('/')}",
                params=params, json=json, headers=headers, timeout=TIMEOUT_SECONDS,
            )
        except requests.RequestException as error:
            raise NetworkError(f"Cannot reach the server at {self.base_url} ({error.__class__.__name__}).") from error

        try:
            body = response.json() if response.content else {}
        except ValueError:
            body = {}

        if response.ok:
            return body

        message = body.get("message") or f"HTTP {response.status_code}"
        errors = body.get("errors") or {}
        error_class = {
            401: AuthenticationError,
            403: ForbiddenError,
            422: ValidationError,
        }.get(response.status_code, ApiError)

        if error_class is AuthenticationError:
            self.session = None  # the token is no longer valid

        raise error_class(message, response.status_code, errors)

    # ---- auth --------------------------------------------------------------

    def login(self, email: str, password: str, device_name: str = "Blood Bank desktop app") -> Session:
        body = self._request("POST", "auth/login", json={"email": email, "password": password, "device_name": device_name})
        user = body["user"]
        self.session = Session(token=body["token"], user=user, permissions=set(user.get("permissions", [])))
        return self.session

    def logout(self) -> None:
        """Revoke the token on the server. The local session is cleared even if that fails."""
        try:
            if self.session is not None:
                self._request("POST", "auth/logout")
        finally:
            self.session = None

    # ---- donor -------------------------------------------------------------

    def my_eligibility(self) -> dict:
        return self._request("GET", "me/eligibility")["data"]

    def my_appointments(self) -> list[dict]:
        return self._request("GET", "me/appointments")["data"]

    def book_appointment(self, scheduled_at: str, blood_drive_id: int | None = None, notes: str | None = None) -> dict:
        payload = {"scheduled_at": scheduled_at, "blood_drive_id": blood_drive_id, "notes": notes}
        return self._request("POST", "me/appointments", json=payload)["data"]

    def cancel_appointment(self, appointment_id: int) -> dict:
        return self._request("DELETE", f"me/appointments/{appointment_id}")["data"]

    def my_donations(self) -> list[dict]:
        return self._request("GET", "me/donations")["data"]

    def blood_drives(self) -> list[dict]:
        return self._request("GET", "blood-drives")["data"]

    # ---- staff -------------------------------------------------------------

    def stock_summary(self) -> tuple[list[dict], int]:
        """Rows per blood type, and the low-stock threshold."""
        body = self._request("GET", "inventory/summary")
        return body["data"], body.get("meta", {}).get("low_stock_threshold", 5)

    def blood_requests(self, status: str | None = None) -> list[dict]:
        params = {"status": status} if status else None
        return self._request("GET", "blood-requests", params=params)["data"]

    def fulfil_request(self, request_id: int) -> dict:
        """Returns {"message", "issued_units": [...], "data": request}."""
        return self._request("POST", f"blood-requests/{request_id}/fulfil")
