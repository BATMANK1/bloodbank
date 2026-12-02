# Requirements checklist

Every requirement of the project, taken from `docs/SPEC.md` (written from the project brief), with its status and where it is implemented and tested. Checked at the end of Phase 14 (2026-12-02).

Legend: ✅ done · ❌ not done (see the note) · ➖ out of scope by SPEC §14.

## Summary

| Area | Status |
|---|---|
| Web application: donors, appointments, donations, screening, inventory, hospital requests | ✅ |
| Roles and permissions (RBAC) | ✅ |
| Dashboards with charts, reports with CSV export | ✅ |
| English + Arabic (RTL), accessibility | ✅ |
| RESTful API + documentation + Postman | ✅ |
| Third-party desktop client using the API | ✅ |
| **SOAP web service, `soap:demo`, Web Services Demo page** | ❌ **blocked**: PHP `soap` extension not enabled in Laragon (`docs/AUTOPILOT_REPORT.md` → Blocked) |
| MCP server for AI tools | ✅ |
| Telegram bot (bonus) | ✅ |
| Automation: scheduler, CI, documented workflow | ✅ |

## §1–2 Overview and architecture

| Requirement | Status | Where |
|---|:-:|---|
| Laravel MVC, thin controllers | ✅ | `app/Http/Controllers/{Admin,Staff,Donor,Api/V1}` |
| Validation in Form Requests, reused by web and API | ✅ | `app/Http/Requests` (also reused by MCP and Telegram, e.g. `BookAppointmentRequest`) |
| Authorization in Policies | ✅ | `app/Policies` (one per model) |
| Business rules in services, shared by every interface | ✅ | `app/Services` (Eligibility, Appointment, Donation, Inventory, BloodRequest, Dashboard, Report, Telegram...) |
| Backed enums with translated labels | ✅ | `app/Enums`, labels in `lang/{en,ar}/enums.php` |
| Reusable Blade components | ✅ | `resources/views/components` |
| `app/Soap` SOAP handler | ❌ | blocked with Phase 10 |

## §3 Roles and permissions

| Requirement | Status | Where |
|---|:-:|---|
| Admin, Technician, Donor roles with the permission matrix | ✅ | `config/permissions.php`, `database/seeders/RolesAndPermissionsSeeder.php` |
| Checks by permission, never by role name | ✅ | `can:` middleware in `routes/web.php` and `routes/api.php`, policies, `@can` in views |
| Admin manages roles and permissions at runtime | ✅ | `Admin/RoleController`, `RoleService`; tests in `tests/Feature/Admin/RoleManagementTest.php` |
| Registration gives the donor role | ✅ | `DonorService` (`config/permissions.php` → `default_role`); `tests/Feature/Donors/DonorRegistrationTest.php` |
| Matrix as documentation | ✅ | `php artisan rbac:matrix`, `docs/RBAC.md` |
| 403 tests for roles without access | ✅ | in every feature test class |

## §4 Data model

| Requirement | Status | Where |
|---|:-:|---|
| All tables with foreign keys, on-delete rules, unique constraints and indexes | ✅ | `database/migrations`, `docs/ERD.md` (with ER diagram) |
| Blood type compatibility pivot (red cells / plasma groups) | ✅ | `blood_type_compatibility`, `BloodTypeSeeder`; `tests/Feature/BloodTypeCompatibilityTest.php` |
| Soft-deleted donors and hospitals | ✅ | models + `withTrashed()` where history needs them |

## §5 Business rules

| Requirement | Status | Where |
|---|:-:|---|
| Eligibility: age, weight, deferral, interval by donation type; reasons + next date | ✅ | `EligibilityService::check()`; `tests/Unit/EligibilityServiceTest.php` |
| Appointments: future, eligible on the date, one open appointment, drive capacity, cancel rules | ✅ | `AppointmentService`; `tests/Feature/Donors/DonorPortalTest.php`, `StaffAppointmentTest.php` |
| Donation with vitals; low hemoglobin refuses and defers 30 days | ✅ | `DonationService`; `tests/Feature/Donations/RecordDonationTest.php` |
| Screening: reactive → rejected, deferred 365 days, no units; passed → units with shelf life, optional separation | ✅ | `InventoryService::recordScreening()`; `ScreeningTest.php` |
| Inventory: available/expired/discarded/issued, low-stock threshold, expiring soon | ✅ | `InventoryService`, `BloodUnit` scopes; `InventoryTest.php` |
| Hospital requests: pending → approved/rejected, emergency fulfil, compatible units with exact type first then earliest expiry, partial fulfilment | ✅ | `BloodRequestService`; `tests/Feature/Requests/BloodRequestFulfilmentTest.php` |
| Deactivated accounts can't log in or use tokens | ✅ | `EnsureUserIsActive`, Sanctum check in `AppServiceProvider`; `AuthenticationTest.php`, `AuthApiTest.php` |
| Notifications: appointment confirmed/cancelled, donation approved, emergency request, daily low stock | ✅ | `app/Notifications`; `tests/Feature/Requests/NotificationsTest.php` |
| All rule numbers configurable | ✅ | `config/bloodbank.php` |

## §6 REST API

| Requirement | Status | Where |
|---|:-:|---|
| `/api/v1`, Sanctum bearer tokens, every endpoint of the table | ✅ | `routes/api.php`, `app/Http/Controllers/Api/V1` |
| API Resources, pagination with data/links/meta | ✅ | `app/Http/Resources` |
| Same Form Requests and Policies as the web | ✅ | e.g. `BloodRequestRequest`, `BookAppointmentRequest` |
| JSON errors 401/403/404/422/429 in one shape | ✅ | `bootstrap/app.php` |
| `Accept-Language: ar` | ✅ | `SetApiLocale` middleware |
| Rate limits 60/min per token, 5/min login | ✅ | `AppServiceProvider` (`api`, `api-login`) |
| Token management in the UI | ✅ | Profile → API tokens (`ApiTokenController`) |
| `docs/API.md` and the Postman collection | ✅ | `docs/API.md`, `docs/postman/BloodBank.postman_collection.json` |
| Tests | ✅ | `tests/Feature/Api/*` |

## Third-party desktop application

| Requirement | Status | Where |
|---|:-:|---|
| Desktop client that only uses the REST API | ✅ | `clients/desktop` (Python + Tkinter) |
| Login, donor screens (eligibility, appointments, donations), staff screens (stock, requests, fulfil) | ✅ | `clients/desktop/screens` |
| English/Arabic, errors (401/403/422/network) handled | ✅ | `texts.py`, `api_client.py` |
| Tests | ✅ | `clients/desktop/tests/test_api_client.py` (also in CI) |

## §7 SOAP web service

| Requirement | Status | Where |
|---|:-:|---|
| `SoapServer` endpoint with hand-written WSDL | ❌ | blocked (Phase 10) |
| `AuthHeader` token, four operations, SoapFaults | ❌ | blocked |
| `php artisan soap:demo` | ❌ | blocked |
| Web Services Demo page (REST vs SOAP side by side) | ❌ | blocked. The `webservices.demo` permission already exists in the matrix |

**Why**: `php -m` does not list `soap`, and `new SoapServer(...)` gives `Class "SoapServer" not found`. The extension file is in Laragon but not enabled in `php.ini`, which is outside the project. **To finish**: Laragon → Menu → PHP → Extensions → tick `soap`, then run Phase 10 from `docs/PHASES.md`. The services it needs (`ApiTokenService::userForToken()`, `InventoryService`, `EligibilityService`, `BloodRequestService`) are ready.

## §8 Seed data and test accounts

| Requirement | Status | Where |
|---|:-:|---|
| `migrate:fresh --seed` always works | ✅ | `database/seeders/DatabaseSeeder.php` |
| 4 test accounts with the right demo state | ✅ | `TestAccountsSeeder`; `tests/Feature/DemoDataSeederTest.php` |
| Minimum volume, consistent data (units only from passed screenings, issued units on fulfilled requests, expiring and expired units, low stock, pending/approved/emergency requests, donations over 12 months) | ✅ | the seeders; `DemoDataSeederTest` (14 tests), checked again on MySQL in Phase 14 |

## §9 UI, languages and accessibility

| Requirement | Status | Where |
|---|:-:|---|
| Bootstrap 5 + Icons via Vite, navbar, sidebar with `@can`, offcanvas on small screens | ✅ | `resources/views/layouts`, `resources/css`, `resources/js` |
| Components: stat card, status badge, form fields, confirm modal, data table, empty state, page header | ✅ | `resources/views/components` |
| Badges with colour, icon and text | ✅ | `x-status-badge`, `app/Enums/HasBadge.php` |
| Lists with search, filters, sorting, pagination | ✅ | index pages, `x-sortable-th` |
| English + Arabic, RTL Bootstrap, language switch saved on the user | ✅ | `SetLocale`, `LocaleController`, `lang/{en,ar}` |
| Same keys in both languages (test) | ✅ | `tests/Feature/LocalizationTest.php::test_english_and_arabic_have_exactly_the_same_keys` |
| Skip link, landmarks, labels, `aria-describedby`/`aria-invalid`, live region, captions and `scope`, chart summaries + "View as table", accessibility menu | ✅ | layouts and components; `tests/Feature/AccessibilityTest.php`, `docs/A11Y_CHECKLIST.md` |

## §10 Dashboards and reports

| Requirement | Status | Where |
|---|:-:|---|
| Admin, technician and donor dashboards (cards, Chart.js charts, tables) | ✅ | `DashboardService`, `resources/views/dashboard`; `tests/Feature/Dashboards/DashboardTest.php` |
| Reports: date range, donations by type, wastage, fulfilment rate and time, top donors, CSV export, print style | ✅ | `ReportService`, `ReportController`; `ReportTest.php` |

## §11 MCP server

| Requirement | Status | Where |
|---|:-:|---|
| Web (Sanctum) and local (token from env) servers | ✅ | `routes/ai.php`, `app/Mcp/Servers` |
| Tools with permission checks, read-only annotations, services only | ✅ | `app/Mcp/Tools` (12 tools) |
| Resources `bloodbank://compatibility`, `bloodbank://rules`; prompt `weekly-stock-report` | ✅ | `app/Mcp/Resources`, `app/Mcp/Prompts` |
| `docs/MCP.md` with Claude Code, Claude Desktop and Inspector setup | ✅ | `docs/MCP.md` |
| Tests | ✅ | `tests/Feature/McpServerTest.php` |

## §12 Telegram bot (bonus)

| Requirement | Status | Where |
|---|:-:|---|
| `TelegramService` with the HTTP client, token in `.env` | ✅ | `app/Services/TelegramService.php`, `config/services.php` |
| `telegram:poll` long polling | ✅ | `app/Console/Commands/TelegramPoll.php` |
| Linking with a one-time code, `/link`, `/unlink` | ✅ | `TelegramLinkService`, profile page section |
| All commands by role, same permissions, user's language | ✅ | `TelegramBotService` |
| §5 notifications also sent to Telegram | ✅ | `app/Notifications/Channels/TelegramChannel.php` |
| Tests | ✅ | `tests/Feature/TelegramBotTest.php` |

## §13 Automation

| Requirement | Status | Where |
|---|:-:|---|
| `bloodbank:expire-units` 00:10, `bloodbank:low-stock-alert` 08:00, `bloodbank:appointment-reminders` 18:00 | ✅ | `routes/console.php`, `app/Console/Commands` |
| Automatic status changes through the services | ✅ | `docs/AUTOMATION.md` §1 |
| GitHub Actions CI: install, build, `pint --test`, tests | ✅ | `.github/workflows/ci.yml` |
| Documented Claude Code workflow | ✅ | `docs/AUTOMATION.md` §3, `CLAUDE.md`, `docs/JOURNAL.md` |

## §14 Out of scope

| Item | Status |
|---|:-:|
| Payments, SMS, real hospital integrations, medical devices, multiple branches, real e-mail delivery (the `log` mailer is used) | ➖ |
