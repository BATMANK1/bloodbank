"""Unit tests for api_client.py with a fake HTTP session (no server needed).

Run from clients/desktop:  python -m unittest discover -s tests
"""

from __future__ import annotations

import json
import sys
import unittest
from pathlib import Path

import requests

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from api_client import (  # noqa: E402
    ApiClient,
    AuthenticationError,
    ForbiddenError,
    NetworkError,
    ValidationError,
)


class FakeResponse:
    def __init__(self, status: int, body: dict | None = None):
        self.status_code = status
        self.ok = 200 <= status < 300
        self.content = json.dumps(body).encode() if body is not None else b""
        self._body = body

    def json(self) -> dict:
        return self._body


class FakeHttp:
    """Records each request and answers with the next queued response (or raises it)."""

    def __init__(self, *responses):
        self.responses = list(responses)
        self.calls = []

    def request(self, method, url, **kwargs):
        self.calls.append({"method": method, "url": url, **kwargs})
        response = self.responses.pop(0)
        if isinstance(response, Exception):
            raise response
        return response


LOGIN_BODY = {
    "token": "1|secret",
    "token_type": "Bearer",
    "user": {"id": 3, "name": "Ahmed", "donor": {"donor_code": "DN-00001"},
             "permissions": ["appointments.book-own", "donations.view-own", "profile.manage-own"]},
}


class ApiClientTest(unittest.TestCase):
    def test_login_keeps_the_token_and_sends_it_with_the_language(self):
        http = FakeHttp(FakeResponse(200, LOGIN_BODY), FakeResponse(200, {"data": {"eligible": True}}))
        client = ApiClient("http://example.test/api/v1/", "ar", http=http)

        session = client.login("donor@bloodbank.test", "password")
        self.assertTrue(session.is_donor)
        self.assertFalse(session.is_staff)

        self.assertEqual({"eligible": True}, client.my_eligibility())
        last = http.calls[-1]
        self.assertEqual("http://example.test/api/v1/me/eligibility", last["url"])
        self.assertEqual("Bearer 1|secret", last["headers"]["Authorization"])
        self.assertEqual("ar", last["headers"]["Accept-Language"])
        self.assertNotIn("Authorization", http.calls[0]["headers"])

    def test_a_401_clears_the_session(self):
        http = FakeHttp(FakeResponse(200, LOGIN_BODY), FakeResponse(401, {"message": "Token revoked", "errors": {}}))
        client = ApiClient(http=http)
        client.login("a@b.c", "x")

        with self.assertRaises(AuthenticationError) as raised:
            client.my_appointments()
        self.assertEqual("Token revoked", raised.exception.message)
        self.assertIsNone(client.session)

    def test_403_and_422_raise_their_own_errors_with_field_messages(self):
        http = FakeHttp(
            FakeResponse(403, {"message": "No permission", "errors": {}}),
            FakeResponse(422, {"message": "The date is invalid.", "errors": {"scheduled_at": ["The date is invalid."], "notes": ["Too long."]}}),
        )
        client = ApiClient(http=http)

        with self.assertRaises(ForbiddenError):
            client.stock_summary()

        with self.assertRaises(ValidationError) as raised:
            client.book_appointment("2020-01-01 10:00")
        self.assertEqual("The date is invalid.\n• notes: Too long.", raised.exception.details())

    def test_network_problems_become_a_network_error(self):
        client = ApiClient("http://nowhere.test/api/v1", http=FakeHttp(requests.ConnectionError("refused")))

        with self.assertRaises(NetworkError) as raised:
            client.login("a@b.c", "x")
        self.assertIn("http://nowhere.test/api/v1", raised.exception.message)

    def test_logout_revokes_the_token_and_forgets_it(self):
        http = FakeHttp(FakeResponse(200, LOGIN_BODY), FakeResponse(200, {"message": "Logged out"}))
        client = ApiClient(http=http)
        client.login("a@b.c", "x")

        client.logout()
        self.assertEqual(("POST", "http://bloodbank.test/api/v1/auth/logout"), (http.calls[-1]["method"], http.calls[-1]["url"]))
        self.assertIsNone(client.session)

    def test_fulfil_and_filters_use_the_right_urls(self):
        http = FakeHttp(
            FakeResponse(200, {"data": []}),
            FakeResponse(200, {"message": "2 units have been issued.", "issued_units": [{"unit_number": "BU-1"}], "data": {}}),
        )
        client = ApiClient(http=http)

        client.blood_requests("approved")
        self.assertEqual({"status": "approved"}, http.calls[0]["params"])

        result = client.fulfil_request(7)
        self.assertEqual("http://bloodbank.test/api/v1/blood-requests/7/fulfil", http.calls[1]["url"])
        self.assertEqual("BU-1", result["issued_units"][0]["unit_number"])


if __name__ == "__main__":
    unittest.main()
