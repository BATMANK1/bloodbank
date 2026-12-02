# Project Plan: Blood Bank System

| | |
|---|---|
| Course | CS383 Enterprise Web Application Development, Project 1 |
| Student | Basil Almehmadi (ID 441400237) |
| Team | Individual project |
| Final presentation | Thursday 3 December 2026 |
| Requirements | `docs/SPEC.md` (what to build), `CLAUDE.md` (stack and code rules) |

---

## 1. Phases

Each phase ends with passing tests, a journal entry and one commit (see section 3).

### Phase 1: Foundation
Set up the app shell that every later phase builds on.
- Replace the Tailwind scaffold with Bootstrap 5, Bootstrap Icons and Chart.js via Vite.
- Install Fortify, Sanctum and spatie/laravel-permission.
- Main layout: navbar, sidebar filtered by `@can` (offcanvas on small screens), content area, flash region.
- Fortify views (login, register, forgot/reset password) in Bootstrap.
- Base Blade components: form input/select/textarea, status badge, page header, empty state.
- `config/permissions.php` (SPEC §3) and a seeder that builds roles from it.
- `config/bloodbank.php` with the business-rule numbers (SPEC §5).

### Phase 2: Database
Create the full data model from SPEC §4.
- Migrations with real foreign keys, explicit on-delete rules, unique constraints and indexes.
- Models, relationships, casts and backed enums with a translated `label()`.
- Factories for every model.
- Seeders: blood types, the compatibility table, the four test accounts and the demo volume (SPEC §8).
- Check that `php artisan migrate:fresh --seed` runs cleanly.

### Phase 3: Admin area
Admin-only screens.
- User management: create staff accounts, edit, activate and deactivate.
- Roles & Permissions page: create roles and tick their permissions.
- Hospitals CRUD (soft delete) and blood drives CRUD.
- Policies and Form Requests for each screen; every list has search, filters, sorting and pagination.
- 403 tests for technicians and donors.

### Phase 4: Donors & appointments
Donor records and booking.
- `EligibilityService` (age, weight, deferral, days since the last donation).
- Staff: donor list with filters, walk-in registration, edit, set deferrals, soft delete.
- Self-registration that creates the user, the Donor role and the donor profile in one transaction.
- Donor portal: own profile, eligibility, booking and cancelling own appointments.
- Staff: appointment list; confirm, cancel or mark no-show.
- Ownership tests: a donor cannot open another donor's records.

### Phase 5: Donations, screening & inventory
The collection pipeline.
- Record a donation (from an appointment or as a walk-in), including the hemoglobin check.
- Enter screening results: a pass approves the donation and creates units; a fail rejects it and defers the donor.
- `InventoryService`: unit creation (whole blood or separation into components) and expiry dates.
- Inventory list with filters, discarding units, editing storage location.
- `bloodbank:expire-units` command.

### Phase 6: Blood requests & notifications
Hospital requests and the alerts around them.
- `BloodRequestService`: create, approve, reject, cancel, and the emergency fast path.
- Fulfilment using the compatibility table: exact type first, then earliest expiry, in a transaction with `lockForUpdate`.
- Request list and detail page showing the issued units.
- Database notifications (appointment status, screening done, emergency request, low stock) and the notifications bell.
- Concurrency and compatibility tests.

### Phase 7: Dashboards & reports
Statistics for each role.
- `DashboardService` and `ReportService` build every number; views never query.
- Admin, technician and donor dashboards with stat cards and Chart.js charts.
- Reports page with a date range, wastage %, fulfilment rate, top donors, CSV export and a print stylesheet.
- Charts have an `aria-label` and a "View as table" toggle.

### Phase 8: Arabic, RTL & accessibility
Make the app bilingual and accessible.
- `SetLocale` middleware and a language switcher that saves the choice to the user.
- `lang/ar` with every key, RTL Bootstrap CSS, `dir="rtl"`.
- A test that fails if a key exists in only one language.
- Accessibility pass (SPEC §9): skip link, landmarks, labels, `aria-describedby`, table captions, keyboard use.
- Accessibility menu with "Larger text" and "High contrast".

### Phase 9: REST API
`/api/v1` for the desktop client.
- Sanctum token login, logout and `me`; rate limits (60/min, 5/min for login).
- Every endpoint in SPEC §6, using API Resources, the same Form Requests and the same Policies.
- Consistent JSON errors (401, 403, 404, 422, 429) and `Accept-Language` support.
- `docs/API.md` and a Postman collection in `docs/postman/`.

### Phase 10: SOAP & Web Services Demo page
The "SOAP and RESTful" rubric item.
- Hand-written document/literal WSDL in `resources/soap/bloodbank.wsdl`.
- `SoapServer` endpoint with an `AuthHeader` token and the four operations from SPEC §7.
- `SoapFault` codes for authentication, validation, not-found and forbidden errors.
- `php artisan soap:demo` client command.
- Demo page: REST and SOAP panels side by side, raw request and response, timing, comparison table.

### Phase 11: Desktop client
Third-party app that uses the REST API.
- Python app in `clients/desktop`: login, stock view, request list, create a request.
- README with setup and run steps.

### Phase 12: MCP server
AI tool access through `laravel/mcp`.
- `BloodBankServer` with web (`auth:sanctum`) and local registration.
- The tools from SPEC §11, each checking its permission and calling the services.
- `bloodbank://compatibility` and `bloodbank://rules` resources and the `weekly-stock-report` prompt.
- `docs/MCP.md` with Claude Code, Claude Desktop and MCP Inspector setup.

### Phase 13: Telegram bot (bonus)
- `TelegramService` using the Laravel HTTP client.
- `php artisan telegram:poll` long-polling loop.
- Account linking with a one-time code, `/unlink`, `/lang`.
- Donor and staff commands from SPEC §12, plus a Telegram notification channel.

### Phase 14: Automation & final docs
- Scheduled commands: expire units, low-stock alert, appointment reminders.
- GitHub Actions CI: install, build assets, `pint --test`, `php artisan test`.
- Final README, a complete `docs/JOURNAL.md`, and a presentation script.

---

## 2. Timeline to the final presentation

The final presentation is tomorrow, 3 December 2026, so the plan is a two-day sprint instead of weekly demos.
The most heavily graded parts come first: RBAC, CRUD, database, dashboards, REST and SOAP.
If time runs short, work stops at the end of a block, so the app is always in a state that can be demonstrated.

| Order | When | Phases | Graded area | Why at this point |
|---|---|---|---|---|
| 1 | Today, block 1 | 1 Foundation, 2 Database | Database | Everything else depends on the schema, the seed data and the layout. |
| 2 | Today, block 2 | 3 Admin area | RBAC, CRUD | Shows roles, permissions and the first full CRUD screens. |
| 3 | Today, block 3 | 4 Donors & appointments, 5 Donations/screening/inventory | CRUD, business rules | The core blood bank workflow. |
| 4 | Today, block 4 | 6 Blood requests & notifications | Business rules | Completes the domain; dashboards need its data. |
| 5 | Today, block 5 | 7 Dashboards & reports | Dashboard | Heavily graded, and it shows the seed data well. |
| 6 | Tomorrow, block 1 | 9 REST API, 10 SOAP + demo page | REST + SOAP | The demo page is the main evidence for this rubric item. |
| 7 | Tomorrow, block 2 | 8 Arabic/RTL/accessibility | Languages, accessibility | Translates the screens that already exist. |
| 8 | Tomorrow, block 3 | 14 Automation & final docs | Automation, documentation | CI, scheduler, README and journal ready for the defense. |
| 9 | Stretch | 12 MCP server, 11 Desktop client, 13 Telegram bot | Extras / bonus | Done only if the core is finished, in this order. |
| 10 | Before presenting | Rehearsal | All | `migrate:fresh --seed`, full test run, walk through the demo script. |

**Presentation checklist**
- Laragon running; `http://bloodbank.test` loads.
- `php artisan migrate:fresh --seed` done just before presenting.
- Test accounts ready: `admin@`, `tech@`, `donor@`, `donor2@bloodbank.test` (password `password`).
- Demo order: login per role → RBAC/roles page → donor + appointment → donation + screening → inventory → request fulfilment → dashboards → REST vs SOAP demo page → Arabic switch → extras.

---

## 3. Working rules

1. **One commit per phase, on `main`.** The message names the phase, for example `Phase 3: admin area`.
2. **Tests before each commit.** `npm run build`, `php artisan test` and `vendor/bin/pint` must all pass, and `php artisan migrate:fresh --seed` must still work. A phase with failing tests is not committed.
3. **A journal entry per phase.** Each phase appends an entry to `docs/JOURNAL.md` with the date, the phase, what was built, the problems and how they were solved, and the tests added.
4. **Every feature gets feature tests**, including the 403 cases for roles that must not access it.
5. **Follow `CLAUDE.md`**: thin controllers, Form Requests, Policies, services, permissions instead of role names, and translated text.
6. **Understand every file.** Each file must be explainable in the live defense.
