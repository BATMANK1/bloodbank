# Blood Bank desktop client

A small Windows/macOS/Linux desktop app written in Python 3 with Tkinter (ttk) and `requests`.
It plays the role of a **third-party application**: it has no access to the database and only uses the Blood Bank REST API (`/api/v1`, see [`docs/API.md`](../../docs/API.md)).

| Who | Screens |
|---|---|
| Donor (`donor@`, `donor2@bloodbank.test`) | My eligibility · My appointments (book with a date/time picker and the list of blood drives, cancel) · My donation history |
| Technician / admin (`tech@`, `admin@bloodbank.test`) | Stock summary (blood type × component, low rows marked "LOW") · Hospital requests (filter by status, fulfil a request and see the issued unit numbers) |

The password of every test account is `password`. The menu only shows the screens allowed by the user's permissions (from the login answer).

## Install

You need Python 3.10 or newer (Laragon ships Python 3.13 under `C:\laragon\bin\python`). The Blood Bank web app must be running in Laragon (http://bloodbank.test).

```bash
cd clients/desktop
python -m venv .venv
.venv\Scripts\activate          # macOS/Linux: source .venv/bin/activate
pip install -r requirements.txt
```

## Run

```bash
python app.py
```

1. Optional: **Settings** on the login screen. Set the API base URL (default `http://bloodbank.test/api/v1`) and the language (English or العربية). The language is sent as `Accept-Language`, so the server's messages and status labels also come back in that language. The settings are saved in `settings.json` next to `app.py`.
2. Log in with a test account. The token is kept in memory only. **Log out** (or closing the window) revokes it on the server.
3. If the token stops working at any time (revoked on the web profile page, user deactivated), the app returns to the login screen with a message.

> If Tkinter says `Can't find a usable init.tcl` inside a virtual environment made from Laragon's Python, set these two variables before `python app.py` (Command Prompt):
> `set TCL_LIBRARY=C:\laragon\bin\python\python-3.13\tcl\tcl8.6` and `set TK_LIBRARY=C:\laragon\bin\python\python-3.13\tcl\tk8.6`.

## Errors

All HTTP calls are in `api_client.py`; the screens catch its exceptions and show a dialog:

| Problem | What the user sees |
|---|---|
| Server not reachable / timeout | "Network error" with the URL that was tried |
| 401 | Back to the login screen: "Your session has ended" |
| 403 | "Not allowed" with the server's message |
| 422 | "Please check the input" with the message and every field error (e.g. "not eligible on that date") |
| Other (429, 500…) | "Error" with the server's message |

## Structure

```
clients/desktop/
├── app.py                 entry point: main window, screen switching, error handling (call_api)
├── api_client.py          every HTTP call, the Session (token + permissions) and the error classes
├── settings.py            base URL + language, saved in settings.json
├── texts.py               the app's own texts in English and Arabic
├── screens/
│   ├── base.py            Screen base class (title, Back button, table helper)
│   ├── login.py           login form
│   ├── settings_screen.py settings form
│   ├── home.py            menu built from the user's permissions
│   ├── eligibility.py     GET /me/eligibility
│   ├── appointments.py    GET/POST /me/appointments, DELETE /me/appointments/{id}, GET /blood-drives
│   ├── donations.py       GET /me/donations
│   ├── stock.py           GET /inventory/summary
│   └── requests_screen.py GET /blood-requests, POST /blood-requests/{id}/fulfil
└── tests/test_api_client.py
```

## Tests

The API client is tested with a fake HTTP session (no server needed):

```bash
python -m unittest discover -s tests
```

## Optional: build a Windows .exe

```bash
pip install pyinstaller
pyinstaller --onefile --windowed --name BloodBankClient app.py
```

The program is created in `dist\BloodBankClient.exe`. Copy it to another PC that can reach the API and run it. Its `settings.json` is saved next to the .exe.
