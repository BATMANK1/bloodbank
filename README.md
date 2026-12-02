# Blood Bank System

A web application for a regional blood bank in Saudi Arabia, built with Laravel 13 for the CS383 project. It manages donors and their eligibility, donation appointments and blood drives, donations and lab screening, the blood inventory, and hospital blood requests. It works in **English and Arabic (RTL)**.

Besides the website it has a **REST API**, a **SOAP web service** with a REST vs SOAP demo page, a **desktop client** (Python), an **MCP server** so Claude can use the system, and a **Telegram bot**.

> Status: all phases (1–14) are done. Version `v1.1`.

## Features by role

Access is controlled by **permissions**, not role names (see [docs/RBAC.md](docs/RBAC.md)). The three built-in roles:

| Role | What they can do |
|---|---|
| **Admin** | Everything a technician can do, plus: users and roles (Roles & permissions page), hospitals and blood drives, approving or rejecting hospital requests, deleting donors, CSV export of reports |
| **Technician** | Donors (register walk-ins, edit, deferrals), appointments (confirm, cancel, no-show), recording donations with vitals, lab screening (approve or reject, split into components), inventory (stock summary, discard, storage location), hospital requests (create, issue compatible units, print a slip), dashboard and reports, the Web Services Demo page (REST vs SOAP) |
| **Donor** | Self-registration, own eligibility with reasons and the next eligible date, booking and cancelling appointments (main centre or a blood drive), own donation history, own profile, API tokens and Telegram link |

Everyone gets notifications (the bell, and Telegram if linked), a dashboard with charts and "view as table", the language switch and an accessibility menu (larger text, high contrast).

Business rules (SPEC §5):
- **Eligibility**: age 18–65, weight ≥ 50 kg, days since the last donation by type, deferrals.
- **Donation**: hemoglobin checked at donation time.
- **Units**: created only from a passed screening, with a shelf life by component.
- **Fulfilment**: compatibility by blood type, exact type first, then earliest expiry.
- **Stock**: low-stock alerts, and units expire automatically.

## Setup on Laragon (Windows)

Requirements: **Laragon Full**, which includes PHP 8.3+, MySQL, Composer, Node.js and Python. Laragon must be running (**Start All**).

1. **Get the code** into Laragon's web folder:
   ```bash
   cd C:\laragon\www
   git clone https://github.com/BATMANK1/bloodbank bloodbank
   cd bloodbank
   ```
2. **Install the dependencies**:
   ```bash
   composer install
   npm install
   ```
3. **Create the environment file**:
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
   The defaults already match Laragon: database `bloodbank`, user `root`, empty password, `APP_URL=http://bloodbank.test`. Mail goes to `storage/logs/laravel.log`.
4. **Create the database** `bloodbank`: Laragon → **Database** (HeidiSQL) → right-click → Create new → Database, or run `mysql -u root -e "CREATE DATABASE bloodbank"`.
5. **Create the tables and demo data**:
   ```bash
   php artisan migrate:fresh --seed
   ```
6. **Build the front end** (Bootstrap, icons, Chart.js via Vite):
   ```bash
   npm run build
   ```
7. **Open the site**: http://bloodbank.test. Laragon creates this address automatically for the `bloodbank` folder; if it doesn't open, use Laragon → Menu → Apache → Reload.

Don't use `php artisan serve`; Laragon's Apache serves the app.

## Test accounts

All passwords are `password`.

| Role | Email | Good for |
|---|---|---|
| Admin | `admin@bloodbank.test` | Full access: users, roles, hospitals, drives, approvals, reports export |
| Technician | `tech@bloodbank.test` | Donors, appointments, donations, screening, inventory, issuing units |
| Donor | `donor@bloodbank.test` | Eligible donor with 3 approved donations and a confirmed upcoming appointment |
| Donor | `donor2@bloodbank.test` | Not eligible (donated recently): shows the eligibility reasons and next date |

The seeders also create 3 more technicians, 40 donors, 10 hospitals, 8 blood drives, 60 appointments, 50 donations, 90+ blood units and 30 hospital requests. Their names are Arabic and their cities Saudi. Some blood types are low on stock and some units expire soon.

## Everyday commands

| Task | Command |
|---|---|
| Run all tests | `php artisan test` |
| Check / fix code style | `vendor/bin/pint --test` / `vendor/bin/pint` |
| Reset the database with demo data | `php artisan migrate:fresh --seed` |
| Rebuild CSS/JS | `npm run build` (or keep `npm run dev` running) |
| Print the role × permission matrix | `php artisan rbac:matrix` |
| Call every SOAP operation and print the XML | `php artisan soap:demo` |

## Scheduler

Three tasks run automatically (`routes/console.php`):

| Command | When |
|---|---|
| `bloodbank:expire-units` (mark expired units) | 00:10 |
| `bloodbank:low-stock-alert` (notify admins) | 08:00 |
| `bloodbank:appointment-reminders` (tomorrow's appointments) | 18:00 |

Locally, keep `php artisan schedule:work` running in a terminal. `php artisan schedule:list` shows the next run times, and each command can be run by hand.

## REST API

Versioned JSON API under `/api/v1` with Sanctum bearer tokens, rate limiting and `Accept-Language` (en/ar).

- Log in with `POST /api/v1/auth/login`, or create a token on **My profile → API tokens**.
- Reference: [docs/API.md](docs/API.md). Postman collection: `docs/postman/BloodBank.postman_collection.json`.

## SOAP web service

A SOAP 1.1 service (PHP `SoapServer`, hand-written document/literal WSDL) with four operations: `GetBloodStock`, `CheckDonorEligibility`, `GetRequestStatus` and `CreateBloodRequest`. They call the same services as the website and the REST API.

- WSDL: `http://bloodbank.test/soap/bloodbank?wsdl`. Calls: `POST http://bloodbank.test/soap/bloodbank`.
- Authentication: a Sanctum token in the SOAP header `<AuthHeader><token>…</token></AuthHeader>`. Errors are SoapFaults (`Client.Authentication`, `Client.Forbidden`, `Client.NotFound`, `Client.Validation`).
- Needs PHP's `soap` extension: Laragon → Menu → PHP → Extensions → `soap`, then restart Apache (Stop / Start All).
- `php artisan soap:demo` calls every operation with `SoapClient` as `tech@bloodbank.test` and prints the request and response XML. Note: it creates one pending blood request each time.
- **Web Services Demo** page (menu *Blood bank → Web services demo*, admins and technicians): send the same question as REST and as SOAP side by side and see the raw requests, responses, status and time, plus a comparison table.
- Envelopes for every operation and SOAP explained in simple words: [docs/API.md → SOAP](docs/API.md#soap-web-service).

## Desktop client

A Python + Tkinter app in `clients/desktop` that uses only the REST API. Donors can check eligibility and book or cancel appointments. Staff can see the stock and fulfil hospital requests.

```bash
cd clients\desktop
python -m venv .venv
.venv\Scripts\activate
pip install -r requirements.txt
python app.py
```

See [clients/desktop/README.md](clients/desktop/README.md).

## MCP server (use the system from Claude)

An MCP server (`laravel/mcp`) offers 12 tools, 2 resources and a prompt. Each user only sees the tools their permissions allow, and the tools act as that user. A few example questions to Claude:

- "Which blood types are low?"
- "Find 3 red cell units for an O+ patient."
- "Fulfil request RQ-…"
- "Book me an appointment at the next drive."

- **Claude Code** (web server): `claude mcp add --transport http bloodbank-app http://bloodbank.test/mcp/bloodbank --header "Authorization: Bearer <token>"`
- **Claude Desktop** (local server): `php artisan mcp:start bloodbank` with `BLOODBANK_MCP_TOKEN` set.

Full guide, tool list and demo questions: [docs/MCP.md](docs/MCP.md).

## Telegram bot

The bot answers commands and also delivers the app's notifications (SPEC §12). It uses Laravel's HTTP client and long polling, so no public URL is needed on Laragon.

1. **Create the bot**: in Telegram, open a chat with **@BotFather**, send `/newbot`, choose a name and a username ending in `bot`. BotFather replies with a token like `123456789:AA...`.
2. **Set the token**: put it in `.env` as `TELEGRAM_BOT_TOKEN=123456789:AA...`, then run `php artisan config:clear`.
3. **Run the bot**: `php artisan telegram:poll` (keep the window open; Ctrl+C stops it). The last handled message is remembered, so restarting never answers twice.
4. **Link your account**: on the website open **My profile → Telegram → Connect Telegram**, then send the shown `/link CODE` to your bot within 10 minutes. `/unlink` (or "Disconnect Telegram" on the profile page) removes the link.

| Who | Commands |
|---|---|
| Everyone | `/start`, `/help`, `/link CODE`, `/unlink`, `/lang en` or `/lang ar` |
| Donors | `/eligibility`, `/appointments`, `/drives`, `/book DRIVE_ID YYYY-MM-DD HH:MM` (DRIVE_ID `0` = main centre), `/cancel ID` |
| Staff | `/stock [A+]`, `/requests [status]`, `/expiring` |

Commands check the same permissions as the website and reply in the user's language. Chats that are not linked can only use `/start`, `/help` and `/link`. Linked users also get their notifications in Telegram, including the daily 18:00 appointment reminder.

## Project structure

| Folder | Contents |
|---|---|
| `app/Services` | Business rules, shared by the web, REST, SOAP, MCP and Telegram |
| `app/Http/Controllers` | Thin controllers: `Admin`, `Staff`, `Donor`, `Api/V1` |
| `app/Http/Requests` | Validation (Form Requests) |
| `app/Policies` | Authorization per model |
| `app/Enums` | Status and type enums with translated labels |
| `app/Soap` | SOAP handler, client and WSDL helper (`resources/soap/bloodbank.wsdl`) |
| `app/Mcp` | MCP server, tools, resources, prompt |
| `app/Notifications` | Notifications and the Telegram channel |
| `config/permissions.php`, `config/bloodbank.php` | Role → permission matrix, business rule numbers |
| `lang/en`, `lang/ar` | All interface texts |
| `clients/desktop` | Python desktop client |
| `tests/Feature` | Feature tests (340+), including the 403 cases |

## Documentation

| Document | About |
|---|---|
| [docs/SPEC.md](docs/SPEC.md) | Full requirements |
| [docs/PROJECT_PLAN.md](docs/PROJECT_PLAN.md), [docs/PHASES.md](docs/PHASES.md) | Plan and phase prompts |
| [docs/ERD.md](docs/ERD.md) | Database design and ER diagram |
| [docs/RBAC.md](docs/RBAC.md) | Roles, permissions and how authorization works |
| [docs/API.md](docs/API.md) | REST API reference and the SOAP service |
| [docs/MCP.md](docs/MCP.md) | MCP server for Claude |
| [docs/A11Y_CHECKLIST.md](docs/A11Y_CHECKLIST.md) | Accessibility checklist |
| [docs/AUTOMATION.md](docs/AUTOMATION.md) | Scheduler, CI and the Claude Code workflow |
| [docs/REQUIREMENTS_CHECKLIST.md](docs/REQUIREMENTS_CHECKLIST.md) | Each requirement and where it is implemented |
| [docs/JOURNAL.md](docs/JOURNAL.md) | Development journal, one entry per phase |
| [docs/AUTOPILOT_REPORT.md](docs/AUTOPILOT_REPORT.md) | Status, decisions to review, blocked items, human checks |

## Continuous integration

`.github/workflows/ci.yml` runs on every push and pull request:

1. Composer install;
2. `npm ci` and the build;
3. `pint --test`;
4. `php artisan test` on SQLite in memory;
5. the desktop client's Python tests.
