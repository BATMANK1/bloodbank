# Blood Bank System — Project Specification

CS383 Enterprise Web Application Development, Project 1 (individual project).
Domain: **Blood Bank System**. Roles: **Admin, Technician, Donor**.

This file says *what* to build. `CLAUDE.md` says *how* (stack and code rules).
Build it phase by phase; each phase prompt names the sections it needs.

---

## 1. Overview

A web application for a regional blood bank. It manages:

- **Donors**: registration, eligibility to donate, appointments, donation history.
- **Collection**: recording donations and the lab screening of each donation.
- **Inventory**: blood units made from approved donations, their expiry and status.
- **Hospital requests**: hospitals ask for units; staff approve and issue them.
- **Insight**: role-based dashboards with statistics and charts, plus reports.

It must also expose the same data through:

- a REST API (§6) used by a third-party desktop app,
- a SOAP service (§7),
- an MCP server for AI tools such as Claude (§11),
- a Telegram bot (bonus, §12).

The app is bilingual (English and Arabic with RTL) and accessible (§9).

---

## 2. Architecture and folders

Laravel MVC with thin controllers. Request flow for every feature:

`route → middleware (auth, locale, permission) → controller → Form Request (validation) → Policy (authorization) → Service (business rules) → Eloquent model → Blade view or API Resource`

| Folder | Holds |
|---|---|
| `app/Http/Controllers/Admin` | Admin-only screens (users, roles, hospitals) |
| `app/Http/Controllers/Staff` | Admin and technician screens (donors, donations, inventory, requests, reports) |
| `app/Http/Controllers/Donor` | Donor self-service portal |
| `app/Http/Controllers/Api/V1` | REST API |
| `app/Http/Requests` | Form Requests, reused by web and API |
| `app/Policies` | One policy per model |
| `app/Services` | `EligibilityService`, `InventoryService`, `BloodRequestService`, `DashboardService`, `ReportService`, `TelegramService` |
| `app/Enums` | Backed enums for every status and type column |
| `app/Soap` | SOAP handler class |
| `app/Mcp` | MCP server, tools, resources, prompts |
| `app/Console/Commands` | Scheduled and utility commands |
| `resources/views/components` | Reusable Blade components (cards, badges, form inputs, confirm modal) |
| `clients/desktop` | Third-party desktop app (Python) |

The web UI, API, SOAP, MCP and Telegram are only *interfaces*. They all call the same services, so a business rule exists in exactly one place.

---

## 3. Roles and permissions (RBAC)

Package: `spatie/laravel-permission`. The matrix below lives in `config/permissions.php` and a seeder builds roles from it.

- Authorize with **permissions**, not role names.
- Admin gets its permissions explicitly from the matrix. There is no "super admin bypass", so the matrix is the single truth.
- Admins can create new roles and tick permissions in the UI (Roles & Permissions page). Adding a role must not need code changes.

| Permission | Admin | Technician | Donor | Meaning |
|---|:-:|:-:|:-:|---|
| `dashboard.view` | ✓ | ✓ | ✓ | See own role's dashboard |
| `users.manage` | ✓ | | | Create, edit and deactivate staff and donor accounts |
| `roles.manage` | ✓ | | | Create roles and edit their permissions |
| `hospitals.view` | ✓ | ✓ | | List hospitals |
| `hospitals.manage` | ✓ | | | Create, edit and delete hospitals |
| `drives.view` | ✓ | ✓ | ✓ | See blood drives (campaigns) |
| `drives.manage` | ✓ | | | Create, edit and cancel blood drives |
| `donors.view` | ✓ | ✓ | | List and view any donor |
| `donors.create` | ✓ | ✓ | | Register a walk-in donor |
| `donors.update` | ✓ | ✓ | | Edit donor profile and set deferrals |
| `donors.delete` | ✓ | | | Soft-delete a donor |
| `appointments.view-all` | ✓ | ✓ | | See all appointments |
| `appointments.manage` | ✓ | ✓ | | Confirm, cancel and mark no-show |
| `appointments.book-own` | | | ✓ | Book and cancel own appointments |
| `donations.view-all` | ✓ | ✓ | | See all donations |
| `donations.record` | ✓ | ✓ | | Record a donation |
| `donations.view-own` | | | ✓ | See own donation history |
| `screenings.record` | ✓ | ✓ | | Enter lab screening results |
| `inventory.view` | ✓ | ✓ | | See blood units and stock |
| `inventory.manage` | ✓ | ✓ | | Discard units and edit storage location |
| `requests.view` | ✓ | ✓ | | See hospital blood requests |
| `requests.create` | ✓ | ✓ | | Create a hospital request |
| `requests.approve` | ✓ | | | Approve or reject a request |
| `requests.fulfil` | ✓ | ✓ | | Issue units to a request |
| `reports.view` | ✓ | ✓ | | Reports page |
| `reports.export` | ✓ | | | Export reports to CSV |
| `webservices.demo` | ✓ | ✓ | | REST vs SOAP demo page |
| `profile.manage-own` | ✓ | ✓ | ✓ | Edit own profile, password, API tokens, Telegram link |

Ownership rules (in Policies): a donor can only see or change *their own* donor record, appointments and donations, even if they guess another ID (→ 403).

---

## 4. Data model

MySQL, `utf8mb4`. All tables have `id` (big int) and `timestamps` unless noted. FK = foreign key with a constraint. Every FK column and every column used for filtering gets an index.

### users
`name`, `email` (unique), `phone` (nullable), `password`, `locale` (`en`/`ar`, default `en`), `is_active` (bool, default true), `telegram_chat_id` (nullable, unique), `remember_token`, `email_verified_at`.
Roles via spatie tables. Inactive users cannot log in (web, API, MCP or Telegram).

### blood_types
`code` (unique: `A+`, `A-`, `B+`, `B-`, `AB+`, `AB-`, `O+`, `O-`), `abo_group` (`A`/`B`/`AB`/`O`), `rh_factor` (`+`/`-`). No timestamps. Seeded, read-only in the UI.

### blood_type_compatibility (pivot)
`donor_blood_type_id` FK, `recipient_blood_type_id` FK, `component_group` enum (`red_cells`, `plasma`). Unique on all three columns.
Seed from these rules:
- `red_cells` (also used for whole blood): O- → everyone; O+ → all Rh+; A- → A±, AB±; A+ → A+, AB+; B- → B±, AB±; B+ → B+, AB+; AB- → AB±; AB+ → AB+.
- `plasma` (also used for platelets in this project): AB → all; A → A, O; B → B, O; O → O. Rh ignored for plasma.

### donors
One donor profile per user (1:1).
`user_id` FK unique (cascade delete), `donor_code` unique (`DN-00001`), `national_id` unique (10 digits), `blood_type_id` FK nullable (unknown until first screening), `gender` enum (`male`, `female`), `date_of_birth` (date), `weight_kg` decimal(5,2), `city`, `address` nullable, `deferred_until` date nullable, `deferral_reason` nullable, `softDeletes`.
Name, email and phone live on `users` only. Don't copy them into `donors`. "Last donation date" is derived from `donations`, not stored.

### hospitals
`code` unique (`HSP-001`), `name`, `city`, `phone`, `email` nullable, `address` nullable, `is_active` bool, `softDeletes`.

### blood_drives (campaigns)
`title`, `location`, `city`, `starts_at`, `ends_at`, `capacity` (int), `description` nullable, `status` enum (`planned`, `active`, `completed`, `cancelled`), `created_by` FK users.

### appointments
`donor_id` FK, `blood_drive_id` FK nullable (null = at the main centre), `scheduled_at` datetime, `status` enum (`pending`, `confirmed`, `completed`, `cancelled`, `no_show`), `notes` nullable, `handled_by` FK users nullable.
A donor cannot have two appointments that are still pending or confirmed.

### donations
`donor_id` FK, `appointment_id` FK nullable unique, `technician_id` FK users, `donated_at` datetime, `donation_type` enum (`whole_blood`, `plasma`, `platelets`), `volume_ml` int, vitals: `hemoglobin` decimal(4,1), `systolic` int, `diastolic` int, `pulse` int, `temperature` decimal(3,1), `weight_kg` decimal(5,2), `status` enum (`collected`, `approved`, `rejected`), `notes` nullable.

### screenings
One per donation (1:1).
`donation_id` FK unique, `tested_by` FK users, `tested_at` datetime, `blood_type_id` FK (confirmed type), reactive flags (bool): `hiv`, `hbv`, `hcv`, `syphilis`, `malaria`, `result` enum (`passed`, `failed`, set by the service), `notes` nullable.

### blood_units
`unit_number` unique (`BU-2026-000001`), `donation_id` FK, `blood_type_id` FK, `component` enum (`whole_blood`, `red_cells`, `plasma`, `platelets`), `volume_ml`, `collected_at`, `expires_at` (indexed), `status` enum (`available`, `reserved`, `issued`, `expired`, `discarded`), `storage_location` nullable, `blood_request_id` FK nullable (set when issued), `issued_at` nullable, `discard_reason` nullable.

### blood_requests
`request_code` unique (`RQ-2026-00001`), `hospital_id` FK, `blood_type_id` FK (recipient type), `component` enum (same as units), `units_requested` int, `urgency` enum (`normal`, `urgent`, `emergency`), `status` enum (`pending`, `approved`, `partially_fulfilled`, `fulfilled`, `rejected`, `cancelled`), `patient_reference` nullable, `needed_by` date, `requested_by` FK users, `approved_by` FK users nullable, `approved_at` nullable, `fulfilled_at` nullable, `notes` nullable.
"Units issued" is counted from `blood_units`, not stored.

### Also used
`notifications` (Laravel database notifications), `personal_access_tokens` (Sanctum), and the spatie permission tables.

### Relationships summary
User 1–1 Donor · Donor 1–N Appointment · Donor 1–N Donation · Appointment 1–0..1 Donation · Donation 1–0..1 Screening · Donation 1–N BloodUnit · BloodType 1–N Donor/BloodUnit/BloodRequest · BloodType N–N BloodType (compatibility) · Hospital 1–N BloodRequest · BloodRequest 1–N BloodUnit (issued) · BloodDrive 1–N Appointment · User 1–N Donation (as technician), Screening (as tester), BloodRequest (requested/approved by).

---

## 5. Business rules

All numbers live in `config/bloodbank.php`. They are demo defaults for a student project, not medical guidance.

**Eligibility** (`EligibilityService::check(Donor $donor, ?Carbon $onDate)` returns `eligible` (bool), `reasons` (translated strings) and `next_eligible_date`):
- Age 18–65 on the date.
- Weight ≥ 50 kg.
- Not deferred (`deferred_until` is empty or in the past).
- Minimum days since the last *approved or collected* donation, by that donation's type: whole blood 90, plasma 28, platelets 7.
- At donation time only: hemoglobin ≥ 12.5 g/dL (female) or ≥ 13.0 (male). Otherwise the donation is refused and the donor is deferred 30 days.

**Appointments**
- Donors book a future date/time, optionally at an active blood drive that is not full.
- Booking fails if the donor won't be eligible on that date, or already has a pending or confirmed appointment.
- Donors can cancel their own pending or confirmed future appointments.
- Staff can confirm, cancel or mark no-show.
- Recording a donation from an appointment sets the appointment to `completed`.

**Donation → screening → units**
- A recorded donation starts as `collected`.
- **Screening passed** (no reactive flags):
  - The donation becomes `approved`.
  - The donor's `blood_type_id` is set or confirmed.
  - `InventoryService` creates units.
    - Whole blood: the technician chooses either one `whole_blood` unit, or separation into `red_cells` + `plasma` + `platelets`.
    - Plasma or platelet donations: one unit of that component.
  - `expires_at` = `collected_at` + shelf life (whole blood 35 days, red cells 42, platelets 5, plasma 365).
- **Screening failed**: the donation becomes `rejected`, no units are created, and the donor is deferred (default 365 days, reason "screening"). Staff see the reason; the donor sees only "please contact the blood bank".

**Inventory**
- Units move `available → reserved → issued`, or `available → expired`/`discarded`.
- Issued, expired and discarded units are final.
- A scheduled command marks units with `expires_at` in the past as `expired`.
- Low stock: a blood type + component with fewer than `low_stock_threshold` (default 5) available units shows a warning on dashboards.

**Hospital requests** (`BloodRequestService`)
- Created as `pending`. Admin approves or rejects.
- `emergency` requests can be fulfilled straight away by a technician; the approval is recorded automatically with that technician and a note.
- Fulfilment:
  - Pick `available` units of the same component whose type is compatible with the request's blood type (compatibility table, matching `component_group`).
  - Order: exact type first, then earliest `expires_at` (FIFO).
  - Run inside a DB transaction with row locks (`lockForUpdate`) so two technicians can't issue the same unit.
  - Mark units `issued`, set `blood_request_id` and `issued_at`.
  - The request becomes `fulfilled` if all units were issued, otherwise `partially_fulfilled`.
- Only `pending`/`approved` requests can be cancelled.

**Accounts**
- Self-registration always creates a Donor. Only admins create staff accounts.
- Registering creates the user, the role and the donor profile in one transaction.

**Notifications** (database channel; Telegram added in §12)
- Donor: appointment confirmed or cancelled; screening done ("thank you, your donation was approved").
- Technicians: new emergency request.
- Admins: daily low-stock summary.

---

## 6. REST API

Base path `/api/v1`. Auth with Laravel Sanctum personal access tokens (`Authorization: Bearer <token>`).

- JSON only. Output through API Resources. Input validated with the same Form Requests as the web.
- Authorized with the same Policies and permissions as the web.
- Paginated lists return `data`, `links` and `meta`.
- Errors return a consistent JSON shape `{ "message": "...", "errors": { ... } }` with the right status: 401, 403, 404, 422 or 429.
- `Accept-Language: ar` returns Arabic messages and enum labels.
- Rate limit: 60 requests per minute per token; 5 per minute for login.

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| POST | `/auth/login` | public | `email`, `password`, `device_name` → token, user, roles, permissions |
| POST | `/auth/logout` | auth | Revokes the current token |
| GET | `/auth/me` | auth | User, roles, permissions, donor profile if any |
| GET | `/blood-types` | auth | With compatibility |
| GET | `/blood-drives` | drives.view | Upcoming and active |
| GET | `/me/eligibility` | donor | EligibilityService result |
| GET | `/me/donations` | donations.view-own | Own history |
| GET, POST | `/me/appointments` | appointments.book-own | List and book |
| DELETE | `/me/appointments/{id}` | appointments.book-own | Cancel own |
| GET, POST | `/donors` | donors.view / donors.create | Filters: blood_type, city, eligible |
| GET, PUT | `/donors/{id}` | donors.view / donors.update | |
| GET | `/appointments` | appointments.view-all | Filter by date and status |
| PATCH | `/appointments/{id}/status` | appointments.manage | confirm / cancel / no_show |
| GET, POST | `/donations` | donations.* | Record a donation |
| POST | `/donations/{id}/screening` | screenings.record | Creates units when passed |
| GET | `/inventory/summary` | inventory.view | Available units per blood type × component |
| GET | `/blood-units` | inventory.view | Filters: status, blood_type, component, expiring_within |
| GET, POST | `/blood-requests` | requests.view / create | |
| GET | `/blood-requests/{id}` | requests.view | With issued units |
| POST | `/blood-requests/{id}/approve`, `/reject` | requests.approve | |
| POST | `/blood-requests/{id}/fulfil` | requests.fulfil | Returns the issued units |
| GET | `/dashboard` | dashboard.view | The same numbers as the role's web dashboard |

Docs:
- `docs/API.md` covers the auth flow and every endpoint, with one sample request and response each.
- A Postman collection lives in `docs/postman/`. Its login request saves the token into a collection variable.

---

## 7. SOAP web service

PHP's built-in `SoapServer` (ext-soap, enable it in Laragon: Menu → PHP → Extensions → soap).

- **Endpoint**: `POST /soap/bloodbank`. The WSDL is at `GET /soap/bloodbank?wsdl`.
  - It is a hand-written `document/literal` WSDL in `resources/soap/bloodbank.wsdl`, with the service address filled from `APP_URL`.
  - Exclude the route from CSRF.
- **Authentication**: a SOAP header `AuthHeader { token }` holding a Sanctum token. The handler resolves the user and checks permissions. A bad token returns a `SoapFault` (`Client.Authentication`).
- **Operations** (they call the same services as the web):
  - `GetBloodStock(bloodType?, component?)` → list of `{ bloodType, component, availableUnits, expiringIn7Days }` (inventory.view)
  - `CheckDonorEligibility(donorCode)` → `{ eligible, reasons[], nextEligibleDate }` (donors.view)
  - `GetRequestStatus(requestCode)` → `{ status, unitsRequested, unitsIssued, urgency, neededBy }` (requests.view)
  - `CreateBloodRequest(hospitalCode, bloodType, component, units, urgency, neededBy)` → `{ requestCode, status }` (requests.create)
- Errors are returned as `SoapFault` with clear fault codes (`Client.Validation`, `Client.NotFound`, `Client.Forbidden`).
- **Client demo**: `php artisan soap:demo` calls each operation with `SoapClient` (`trace => true`) and prints the request and response XML.
- **Web Services Demo page** (`webservices.demo`, Bootstrap):
  - Two panels side by side: REST and SOAP.
  - Pick an operation, fill parameters and send it (server-side, over real HTTP to `APP_URL`).
  - Show the raw request (method, URL, headers, body or SOAP envelope), the raw response (status, headers, pretty-printed JSON or XML) and the time taken.
  - A small table compares REST and SOAP (contract, format, transport, error model, tooling).
  - This page is what I present for the "SOAP and RESTful" rubric item.

---

## 8. Seed data and test accounts

`php artisan migrate:fresh --seed` must always work. Use Faker (`ar_SA` names) and Saudi cities (Yanbu, Jeddah, Riyadh, Madinah, Makkah, Dammam, Taif, Tabuk, Abha).

Test accounts (all with password `password`):

| Role | Email | Purpose |
|---|---|---|
| Admin | `admin@bloodbank.test` | Full access |
| Technician | `tech@bloodbank.test` | Main technician for demos |
| Donor | `donor@bloodbank.test` | Eligible donor with 3 past approved donations and a confirmed upcoming appointment |
| Donor | `donor2@bloodbank.test` | NOT eligible (donated 20 days ago), to demo eligibility reasons |

Minimum demo volume:
- 8 blood types plus compatibility
- 3 extra technicians, 40 donors, 10 hospitals, 8 blood drives
- 60 appointments, 50 donations (with screenings for non-`collected` ones), 90+ blood units, 30 requests

The data must be consistent and demo-friendly:
- Units only come from passed screenings, and issued units belong to fulfilled or partially fulfilled requests.
- Some units expire within 7 days; some are already expired.
- At least one blood type is under the low-stock threshold (for example AB-).
- There are pending, approved and emergency requests.
- Donations are spread over the last 12 months so charts look real.

---

## 9. UI, languages and accessibility

**UI**
- Bootstrap 5 + Bootstrap Icons, built with Vite. Layout:
  - top navbar (app name, language switcher, accessibility menu, notifications bell, user menu)
  - sidebar with links filtered by `@can`; it becomes an offcanvas menu on small screens
  - content area
- Reusable Blade components: stat card, status badge, form input/select/textarea with label and error, confirm-delete modal, data table wrapper, empty state, page header with breadcrumbs.
- Status badges use colour, icon **and** text (never colour only).
- Every list has search, filters, sorting on key columns and pagination. Every create/edit uses validation with messages under the field.
- Primary colour: a deep blood red with AA contrast for text on buttons.

**Languages**
- English and Arabic. `SetLocale` middleware takes the locale in this order: session → user's `locale` → default `en`.
- The language switcher saves the choice to the user.
- Arabic switches `<html dir="rtl" lang="ar">` and loads the RTL Bootstrap CSS. Use logical spacing utilities (`ms-*`, `me-*`) so both directions look right.
- All text comes from `lang/en/*.php` and `lang/ar/*.php` with the same keys. That includes enum labels, validation messages, notifications, chart labels and API messages.
- A test fails if a key exists in one language but not the other.

**Accessibility**
- Skip-to-content link, semantic landmarks (`header`, `nav`, `main`), and one `h1` per page.
- Every input has a `<label>`. Errors are linked with `aria-describedby` and fields get `aria-invalid`.
- Flash messages sit in an `aria-live="polite"` region. Visible focus outline. Full keyboard use (modals, dropdowns, offcanvas).
- Tables use `<th scope>` and captions. Images and icons have alt text or `aria-hidden`.
- Charts have an `aria-label` summary and a "View as table" toggle.
- An **Accessibility menu** offers "Larger text" and "High contrast" toggles. They are saved in localStorage and applied as classes on `<html>`.
- Responsive from 360 px phones to desktop.

---

## 10. Dashboards and reports

`DashboardService` builds all numbers. Controllers pass them to views as arrays or JSON. Views never run queries.

**Admin dashboard**
- Cards: total donors, donations this month, available units, pending requests, units expiring in 7 days.
- Charts (Chart.js):
  - available units by blood type (bar, stacked by component)
  - donations per month for the last 12 months (line)
  - requests by status (doughnut)
  - donors by blood type (pie)
- Tables: latest 5 requests, low-stock alerts.

**Technician dashboard**
- Today's appointments, donations waiting for screening, units expiring in 7 days, approved and emergency requests waiting to be fulfilled.
- Stock-by-type chart.

**Donor dashboard**
- Eligibility card: eligible yes/no, reasons, next eligible date.
- Total donations, next appointment, upcoming blood drives.
- Own donations per year (bar).

**Reports page** (`reports.view`)
- Date-range filter.
- Donations by blood type and type of donation.
- Units collected vs issued vs expired vs discarded (wastage %).
- Request fulfilment rate and average hours from request to fulfilment.
- Top donors.
- CSV export of each table (`reports.export`) and a print stylesheet.

---

## 11. MCP server (AI tools)

Package `laravel/mcp`. One server class `BloodBankServer`, with instructions explaining the blood bank and the tools.

**Registration**
- `Mcp::web('/mcp/bloodbank', ...)` with `auth:sanctum` middleware. The user is the token owner.
- `Mcp::local('bloodbank', ...)` for Claude Desktop. It acts as the user whose token is in the `BLOODBANK_MCP_TOKEN` environment variable.

**Tools**
- Each tool checks the user's permission and only appears for users who have it (`shouldRegister`).
- Tools call the services. They never query or change data directly in a way that skips the business rules.
- Mark read-only tools with the read-only annotation.

| Tool | Permission | Purpose |
|---|---|---|
| `get-dashboard-summary` | dashboard.view | The role's dashboard numbers |
| `get-blood-stock` | inventory.view | Available units, optional blood type and component filters |
| `find-compatible-units` | inventory.view | For a recipient type, component and quantity, which units would be issued |
| `list-blood-requests` | requests.view | Filter by status and urgency |
| `create-blood-request` | requests.create | Same validation as the web |
| `fulfil-blood-request` | requests.fulfil | Issues units, returns unit numbers |
| `check-donor-eligibility` | donors.view (any donor) or donor (self) | Eligibility with reasons |
| `my-donation-history` | donations.view-own | |
| `my-appointments` / `book-appointment` / `cancel-appointment` | appointments.book-own | |
| `list-blood-drives` | drives.view | Upcoming drives |

**Resources and prompts**
- Resources: `bloodbank://compatibility` (compatibility table) and `bloodbank://rules` (eligibility rules from config).
- Prompt: `weekly-stock-report` (asks the AI to summarise stock, expiries and pending requests).

**Docs**: `docs/MCP.md` explains how to connect:
- Claude Code: `claude mcp add --transport http bloodbank-app http://bloodbank.test/mcp/bloodbank --header "Authorization: Bearer <token>"`
- Claude Desktop: a JSON config for the local server
- MCP Inspector: `php artisan mcp:inspector mcp/bloodbank`

Users create their token on the profile page (API tokens).

---

## 12. Telegram bot (bonus)

- The bot token goes in `.env` (`TELEGRAM_BOT_TOKEN`, created with @BotFather). `TelegramService` uses Laravel's HTTP client; no extra package.
- **Receiving messages**: `php artisan telegram:poll` runs a long-polling loop (`getUpdates`), so no public URL is needed on Laragon. An optional webhook route can be used with ngrok.
- **Linking**:
  1. On the profile page the user clicks "Connect Telegram" and gets a one-time code (cached for 10 minutes).
  2. In the bot they send `/link CODE`.
  3. We save `telegram_chat_id`. `/unlink` removes it.
- Commands respect the same permissions and reply in the user's locale:
  - Everyone: `/start`, `/help`, `/link`, `/unlink`, `/lang en|ar`
  - Donor: `/eligibility`, `/appointments`, `/drives`, `/book <drive_id> <YYYY-MM-DD HH:MM>`, `/cancel <appointment_id>`
  - Staff: `/stock [type]`, `/requests [status]`, `/expiring`
- The §5 notifications also go to Telegram for linked users (custom notification channel).

---

## 13. Automation

**Scheduled tasks** (`routes/console.php`; run locally with `php artisan schedule:work`):
- `bloodbank:expire-units` daily 00:10
- `bloodbank:low-stock-alert` daily 08:00
- `bloodbank:appointment-reminders` daily 18:00 (tomorrow's appointments)

**Other automation**
- Model events or service calls keep statuses in sync (appointment → completed, request → fulfilled).
- GitHub Actions CI on every push: install, build assets, `pint --test`, `php artisan test`.
- Development workflow: Claude Code with `CLAUDE.md` and this spec, one phase per session, tests and a journal entry per phase.

---

## 14. Out of scope

Payments, SMS, real hospital system integrations, real medical device data, multi-branch blood banks, email delivery (use the `log` mail driver).
