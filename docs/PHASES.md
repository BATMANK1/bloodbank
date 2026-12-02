# Autopilot: build the Blood Bank System unattended

The student is away. Work through the phases below on your own and leave a clear report for when they come back.
Read CLAUDE.md and docs/SPEC.md first. The phases below are the same tasks as the student's interactive prompts, without the "wait for my OK" steps.

## Rules for this run

1. **Where to start.**
   - Run `git log --oneline`. Start at the first phase in the requested range that has no commit named `Phase N: ...` yet. That way a stopped run can simply be started again.
   - Before the first phase of a run, check the environment: `php -v` (8.3+), `php -m` (soap, intl, pdo_mysql), `composer -V`, `npm -v`, and a MySQL connection to database `bloodbank` as root.
   - If PHP or MySQL is not usable, write it under **Blocked** in the report and stop.
2. **Don't wait for approval.** Where the spec is unclear, choose the simplest option that fits docs/SPEC.md and CLAUDE.md, and record it under **Decisions to review** in the report.
3. **A phase is done only when all of these are true:**
   - `npm run build` succeeds (if front-end files changed).
   - `php artisan test` passes.
   - `vendor/bin/pint --test` passes.
   - `php artisan migrate:fresh --seed` works.
   - The docs/JOURNAL.md entry is written.
   - Everything is committed on `main` as `Phase N: <title>`.

   After each phase, print the last lines of the test output and `git log --oneline -3` in the conversation.
4. **Push** after each commit. If the push fails (for example because of credentials), keep committing locally and note it in the report.
5. **When stuck.** If the same problem survives 3 genuinely different attempts:
   - Write it under **Blocked** with the exact error and what you tried.
   - Undo the unfinished changes for that part only, leaving committed work alone.
   - Continue with the next phase only if it doesn't depend on the blocked part. Otherwise stop.
6. **Never do these:**
   - Touch files outside C:\laragon\www\bloodbank.
   - Drop or reset any database other than `bloodbank` (via migrate:fresh).
   - Rewrite git history (no force push, no reset of committed phases).
   - Change the stack decisions in CLAUDE.md.
   - Install global software.
7. **Things only a human can do**: a real Telegram bot token, clicking through the desktop app, connecting Claude Desktop, Lighthouse scores, screenshots. Build these parts, test them with fakes or automated tests, and list them under **Human checks** in the report.
8. **Keep docs/AUTOPILOT_REPORT.md up to date after every phase.** It has these sections:
   - **Status**: a table with phase, status (done / blocked / skipped), commit hash, number of tests.
   - **Decisions to review**: choices you made that the student should confirm.
   - **Blocked**: problems you couldn't solve, with errors.
   - **Human checks**: what the student must try by hand, per phase, taken from the "Check" lists in their playbook.
   - **How to try it**: which test account to log in with for each new feature.

---

## Phase 1: Foundation (packages, layout, login, roles)

Phase 1: Foundation. Read CLAUDE.md and docs/SPEC.md sections 2, 3, 8 (test accounts) and 9 first.

1. .env: switch to MySQL (database bloodbank, user root, empty password), APP_NAME="Blood Bank System", APP_URL=http://bloodbank.test, MAIL_MAILER=log. Run the migrations.
2. Install and configure laravel/fortify, spatie/laravel-permission, and Sanctum (php artisan install:api).
3. Front end: remove Tailwind. Add Bootstrap 5, Bootstrap Icons and Chart.js through npm and Vite. Prepare both the normal and the RTL Bootstrap CSS so the layout can switch direction by locale later.
4. Layouts: layouts/app.blade.php (navbar with app name, a language switcher placeholder, user dropdown; sidebar whose links are wrapped in @can; flash messages in an aria-live region; skip-to-content link; <html lang dir>) and layouts/guest.blade.php for auth pages. The sidebar becomes an offcanvas menu on small screens.
5. Fortify with our own Bootstrap Blade views: login, register, forgot password, reset password, and a profile page (update name/email/phone, change password). Registration creates a user with the donor role. Inactive users (is_active = false) cannot log in: add the column now.
6. RBAC: config/permissions.php holds the full matrix from SPEC §3. RolesAndPermissionsSeeder reads it and creates roles and permissions. Seed the 4 test accounts from SPEC §8 (donor profiles come in Phase 2; users and roles only for now).
7. After login everyone lands on /dashboard, which shows a simple placeholder card for their role for now. Protect routes with auth + permission middleware.
8. All text through __(), with keys in lang/en. Create lang/ar files with the same keys (English values are fine for now; we translate in Phase 8).
9. Feature tests: each test account can log in; an inactive user can't; a guest is redirected to login; a donor gets 403 on a staff-only route; registration gives the donor role.

When done: npm run build, php artisan test, vendor/bin/pint, add a docs/JOURNAL.md entry, commit "Phase 1: foundation, auth, RBAC" and push.

## Phase 2: Database design

Phase 2: Database. Read docs/SPEC.md sections 4, 5 and 8 first.

1. First list every table from SPEC §4 with its columns, types, foreign keys (and on-delete rule), unique constraints and indexes, plus anything you think is missing or wrong. Write this table list into docs/ERD.md first, then build the migrations from it.
2. Migrations for all tables. Add the users columns from §4 that don't exist yet.
3. Backed enums in app/Enums for every status/type column, each with a label() that returns a translated label (add the keys to lang/en and lang/ar).
4. Models: fillable, casts (enums, dates, decimals), relationships in both directions, and useful scopes such as BloodUnit::available(), BloodUnit::expiringWithin($days), Donor::eligibleOn($date) if practical.
5. config/bloodbank.php with every number from SPEC §5 (eligibility, intervals, shelf life, low-stock threshold, deferral days).
6. Factories for every model, and seeders that create the demo data in SPEC §8. The data must be consistent: units only from passed screenings, issued units linked to fulfilled requests, donations spread over 12 months, the two test donors exactly as described.
7. docs/ERD.md: a Mermaid erDiagram of all tables and relationships, then one short paragraph per table explaining why it exists and its key constraints.
8. A test that runs the seeders and checks the key counts and the special demo cases (donor@ eligible, donor2@ not eligible, a low-stock blood type exists).

When done: php artisan migrate:fresh --seed must work. Print row counts per table. Then tests, pint, journal entry, commit "Phase 2: database schema, models, seeders" and push.

## Phase 3: Admin area (users, roles, hospitals, blood drives)

Phase 3: Admin area. Read docs/SPEC.md sections 3 and 4 (users, hospitals, blood_drives, blood_types) first.

Build these screens with resource controllers, Form Requests, Policies, pagination, search and filters, and reusable Blade components (create them in resources/views/components if they don't exist: stat card, status badge, form input/select/textarea with label + error, confirm-delete modal, empty state, page header with breadcrumbs):
1. Users (users.manage): list with search and a role filter; create staff accounts (admin or technician); edit; activate/deactivate; reset password. An admin can't deactivate themselves or remove their own admin role.
2. Roles & Permissions (roles.manage): list roles with user counts; create a role; edit a role's permissions with a checkbox grid grouped by module (donors, inventory, requests...). The admin role can't be deleted. Changing permissions takes effect immediately (clear the permission cache).
3. Hospitals: list/show (hospitals.view); create/edit/delete (hospitals.manage, soft delete).
4. Blood drives: list/show (drives.view); create/edit/cancel (drives.manage). Show booked appointments vs capacity.
5. Blood types: a read-only page showing the 8 types and the compatibility matrix for red cells and plasma as two tables.
6. Feature tests for every route: allowed for the right permission, 403 for the others, and validation errors.

When done: build, tests, pint, journal entry, commit "Phase 3: admin area" and push.

## Phase 4: Donors and appointments

Phase 4: Donors and appointments. Read docs/SPEC.md sections 4 (donors, appointments) and 5 (eligibility, appointments, accounts) first.

1. EligibilityService::check(Donor $donor, ?Carbon $onDate = null) returning an object with eligible (bool), reasons (translated strings) and next_eligible_date, using config/bloodbank.php. Unit tests for every rule: age, weight, deferral, interval per donation type, and the next eligible date.
2. Registration: extend the register form to also collect the donor profile fields (national ID, gender, date of birth, weight, city, phone). Create the user, role and donor profile in one transaction with a generated donor_code.
3. Staff donor management (donors.*): list with filters (blood type, city, eligible now yes/no) and search by name, national ID or donor code; register a walk-in donor (creates user + donor); edit; a donor page with profile, eligibility box, donation history and appointments; set or clear a deferral with a reason; soft delete (donors.delete).
4. Donor portal (donor's own data only):
   - My profile: edit allowed fields.
   - My eligibility: status, reasons, next date.
   - My appointments: book (choose a date/time, optionally an active blood drive that isn't full); see the list; cancel pending or confirmed future ones. Enforce the booking rules from §5 in the service and show clear validation messages.
5. Staff appointments (appointments.*): today's and upcoming list with date/status filters; confirm, cancel, mark no-show; a "Record donation" button on confirmed appointments (it can link to a placeholder page until Phase 5).
6. Policies so a donor gets 403 on other donors' records and appointments. Feature tests for this, plus booking rules (not eligible, double booking, full drive, past date).

When done: build, tests, pint, journal entry, commit "Phase 4: donors and appointments" and push.

## Phase 5: Donations, screening and inventory

Phase 5: Donations, screening and inventory. Read docs/SPEC.md sections 4 (donations, screenings, blood_units) and 5 (donation → screening → units, inventory) first.

1. Record a donation (donations.record): from a confirmed appointment or as a walk-in (search donor). The form takes vitals and donation type. Check eligibility (including the hemoglobin rule) through EligibilityService. If refused, show the reasons and, for low hemoglobin, defer the donor as configured. On success the appointment becomes completed.
2. Screening (screenings.record): list donations waiting for screening; a form with confirmed blood type and the reactive flags. For a whole-blood donation the technician chooses "keep as whole blood" or "separate into red cells + plasma + platelets".
3. InventoryService: handle screening results exactly as in §5 (passed → approve donation, set donor blood type, create units with unit_number and expires_at from config; failed → reject and defer donor). All in one transaction.
4. Inventory (inventory.view/manage): units list with filters (blood type, component, status, expiring within N days) and search by unit number; unit page showing donation, donor code (not donor personal data), status history; discard with a reason; edit storage location. A stock summary table: blood type × component with available counts, low-stock rows highlighted (with icon + text).
5. Command bloodbank:expire-units that marks past-expiry available/reserved units as expired and prints how many. Schedule it daily at 00:10 in routes/console.php.
6. Donation pages: staff list of all donations (donations.view-all) with filters; donor's own history page (donations.view-own) showing date, type, status and a thank-you note, never the screening details.
7. Tests: screening passed creates the right units with correct expiry; failed creates none and defers; hemoglobin refusal; expire command; donor can't see screening details; permission 403s.

When done: build, tests, pint, journal entry, commit "Phase 5: donations, screening, inventory" and push.

## Phase 6: Hospital blood requests and notifications

Phase 6: Blood requests. Read docs/SPEC.md sections 4 (blood_requests) and 5 (hospital requests, notifications) first.

1. BloodRequestService with create, approve, reject, cancel and fulfil, following §5 exactly. Fulfilment uses the compatibility table (matching component_group), exact type first, then earliest expiry, inside a DB transaction with lockForUpdate. Emergency requests can be fulfilled without a prior approval (record the auto-approval).
2. Screens: request list with filters (status, urgency, hospital, blood type) and urgency badges; create form (requests.create) with request_code generated; request page showing progress (units issued / requested) and the issued units; buttons for approve/reject (requests.approve), fulfil (requests.fulfil), cancel. Before fulfilling, show a preview of which units will be issued and ask to confirm.
3. A printable issue slip for a fulfilled request (print stylesheet).
4. Database notifications from §5 (appointment confirmed/cancelled, donation approved, new emergency request, low-stock summary) with a bell icon and an unread count in the navbar, a notifications page and "mark all as read". Create the bloodbank:low-stock-alert command and schedule it daily at 08:00.
5. Tests: fulfilment picks the right units in the right order; partial fulfilment; incompatible units never issued; can't fulfil a pending non-emergency request; can't cancel a fulfilled one; two fulfilments can't issue the same unit; notifications sent to the right users; permission 403s.

When done: build, tests, pint, journal entry, commit "Phase 6: blood requests and notifications" and push.

## Phase 7: Dashboards and reports

Phase 7: Dashboards and reports. Read docs/SPEC.md section 10 (and 9 for chart accessibility) first.

1. DashboardService with one method per role returning plain arrays: the cards, chart datasets and tables listed in §10. Controllers only call the service; views only display. Cache the heavy queries for 60 seconds.
2. Admin, technician and donor dashboards as in §10, with Chart.js. Charts get their data as JSON from the controller, use translated labels, have an aria-label summary, and a "View as table" toggle showing the same numbers in a table. Low-stock alert banner on staff dashboards.
3. Reports page (reports.view): date-range filter (default last 30 days) and the tables from §10. CSV export per table (reports.export) and a clean print layout.
4. A GET /dashboard JSON version will come in the API phase. Make sure the service is easy to reuse there.
5. Tests: each role's dashboard loads and shows the right sections; a donor's dashboard only contains their own data; report numbers are correct for a small known dataset built in the test; CSV export permission.

When done: build, tests, pint, journal entry, commit "Phase 7: dashboards and reports" and push.

## Phase 8: Arabic, RTL, accessibility and mobile

Phase 8: Languages and accessibility. Read docs/SPEC.md section 9 first.

1. SetLocale middleware (session → user's locale → default en). The language switcher (English / العربية) saves to the user and reloads the page. Arabic sets <html lang="ar" dir="rtl"> and loads the RTL Bootstrap CSS. Fix any spacing/icons that look wrong in RTL (use ms-/me- utilities). Charts and dates follow the locale.
2. Translate every key in lang/ar properly, including validation.php, enum labels, notifications and email/flash messages. Write a test that fails if lang/en and lang/ar don't have exactly the same keys, and a quick scan for hard-coded English strings left in Blade views.
3. Accessibility audit of every page against §9. Fix what's missing (labels, aria-describedby and aria-invalid on errors, table captions and th scope, focus states, keyboard use of modals/dropdowns/offcanvas, alt text, colour-only status). Add the Accessibility menu with "Larger text" and "High contrast" toggles saved in localStorage.
4. Mobile: check every page at 375px width. Tables scroll horizontally, forms stack, the sidebar is an offcanvas, buttons are big enough to tap.
5. Write a short checklist of what you fixed, page by page, into docs/A11Y_CHECKLIST.md for my report.

When done: build, tests, pint, journal entry, commit "Phase 8: Arabic, RTL, accessibility" and push.

## Phase 9: REST API

Phase 9: REST API. Read docs/SPEC.md section 6 first.

1. Routes under /api/v1 exactly as in the §6 table, in Api/V1 controllers, reusing our Form Requests, Policies and services. No business logic in API controllers.
2. API Resources for every model returned, with enum values plus translated labels, dates in ISO 8601, and no sensitive fields (password, tokens, screening details for donors).
3. Login/logout/me with Sanctum tokens. Inactive users can't log in. Rate limits as in §6.
4. Consistent JSON errors for api/* in bootstrap/app.php: 401, 403, 404, 422 and 429 all as {message, errors}. Accept-Language: ar returns Arabic messages.
5. API tokens page on the profile (profile.manage-own): create a named token (show it once), list tokens with last-used time, revoke. We'll use these tokens for the desktop app, SOAP and MCP.
6. docs/API.md: the auth flow and, for each endpoint, method, URL, permission, parameters, one example request (curl) and response. Plus docs/postman/BloodBank.postman_collection.json with a base_url variable and a Login request whose test script saves the token.
7. Feature tests for every endpoint group: success, 401 without a token, 403 with the wrong role, 422 validation, and that a donor only gets their own data.

When done: tests, pint, journal entry, commit "Phase 9: REST API" and push.

## Phase 10: SOAP service and the REST vs SOAP demo page

Phase 10: SOAP web service. Read docs/SPEC.md section 7 first.

1. Check that the soap extension is loaded (php -m). If not, mark Phase 10 as blocked in the report ("enable soap in Laragon: Menu → PHP → Extensions") and continue with Phase 11.
2. A hand-written document/literal WSDL at resources/soap/bloodbank.wsdl with the 4 operations, their request/response types and the AuthHeader, served at GET /soap/bloodbank?wsdl with the service address from APP_URL. Validate that it parses (DOMDocument) in a test.
3. POST /soap/bloodbank handled by a controller that runs PHP SoapServer with a handler class in app/Soap. The handler reads the AuthHeader token (Sanctum), checks permissions, calls our services, and throws SoapFault with the fault codes from §7. Exclude the route from CSRF.
4. php artisan soap:demo: calls every operation with SoapClient (trace on) against APP_URL using a token for tech@bloodbank.test, and prints the request and response XML.
5. Web Services Demo page (webservices.demo), Bootstrap, as described in §7: REST panel and SOAP panel side by side, choose operation and parameters, send (server-side over real HTTP), show the raw request, raw response (pretty-printed JSON or XML with syntax highlighting), status and time; plus the REST vs SOAP comparison table. Translated and accessible like the rest of the app.
6. Tests for the handler class (each operation, bad token, missing permission, not found) and the WSDL.
7. Add a "SOAP" section to docs/API.md with the WSDL URL and one sample envelope per operation.

When done: tests, pint, journal entry, commit "Phase 10: SOAP service and web services demo" and push.

## Phase 11: Third-party desktop app (uses the REST API)

Phase 11: Third-party desktop client. Read docs/SPEC.md section 6 and docs/API.md first.

Build a separate Python 3 desktop app in clients/desktop/ with Tkinter (ttk) and the requests library. It only talks to our REST API, like a real third-party app:
1. Settings: API base URL (default http://bloodbank.test/api/v1) and language (en/ar, sent as Accept-Language).
2. Login screen → token kept in memory; Logout revokes it. A 401 at any time returns to the login screen with a message.
3. Donor screens: my eligibility, my appointments (book with date/time picker and drive list, cancel), my donation history.
4. Staff screens (technician/admin): stock summary table by blood type × component with low-stock rows marked, pending/approved requests list, and fulfil a request (shows the issued unit numbers).
5. Clean structure: api_client.py (all HTTP calls and error handling), one module per screen, app.py as entry point. Friendly error messages for network errors, 403 and 422 (show field errors).
6. clients/desktop/README.md: how to install (pip install -r requirements.txt), run (python app.py), and optionally build an .exe with PyInstaller.

When done: journal entry, commit "Phase 11: desktop client" and push.

## Phase 12: MCP server (use the app from Claude)

Phase 12: MCP server. Read docs/SPEC.md section 11 first. Use the Laravel Boost docs search for the laravel/mcp API, since it's newer than your training data.

1. composer require laravel/mcp and publish its routes file.
2. BloodBankServer with clear instructions, the tools, resources and prompt from §11. Each tool: input schema with descriptions, permission check, shouldRegister based on the user's permissions, calls our services (no direct business logic), returns readable text plus structured data. Mark read-only tools as read-only.
3. Register Mcp::web('/mcp/bloodbank') with auth:sanctum, and Mcp::local('bloodbank') that resolves the user from the BLOODBANK_MCP_TOKEN environment variable (refuse to start if it's missing or invalid).
4. Tests with laravel/mcp's testing helpers: a donor sees only donor tools; a technician can get stock and fulfil a request; permission errors; invalid input.
5. docs/MCP.md: what MCP is in 3 sentences, the tool list, and step-by-step connection guides for (a) Claude Code: claude mcp add --transport http bloodbank-app http://bloodbank.test/mcp/bloodbank --header "Authorization: Bearer <token>"; (b) Claude Desktop with the local server (JSON config using php, the full path to artisan, mcp:start bloodbank, and the env token); (c) testing with php artisan mcp:inspector mcp/bloodbank. Include 5 example questions to ask Claude in the demo.

When done: tests, pint, journal entry, commit "Phase 12: MCP server" and push.

## Phase 13: Telegram bot (bonus)

Phase 13: Telegram bot. Read docs/SPEC.md sections 5 (notifications) and 12 first.

1. TELEGRAM_BOT_TOKEN in .env and config/services.php. TelegramService using Laravel's HTTP client (sendMessage, getUpdates), no bot package.
2. php artisan telegram:poll: long-polling loop that handles updates and keeps track of the last update id; Ctrl+C stops it cleanly.
3. Account linking as in §12 (one-time code on the profile page, /link CODE, /unlink). Unlinked users only get /start, /help and /link.
4. All commands from §12. Each one checks permissions like the web, calls our services, and replies in the user's locale with simple formatting. Unknown commands get help.
5. A Telegram notification channel so the §5 notifications also go to linked users, plus bloodbank:appointment-reminders (tomorrow's appointments) scheduled daily at 18:00.
6. Tests with Http::fake for linking, a donor command, a staff command, permission refusal and notification sending.
7. Add a Telegram section to the README: create the bot with @BotFather, set the token, run telegram:poll.

When done: tests, pint, journal entry, commit "Phase 13: Telegram bot" and push.

## Phase 14: Automation, cleanup and final docs

Phase 14: Final polish. Read CLAUDE.md, docs/SPEC.md sections 8 and 13, and docs/JOURNAL.md first.

1. Code review pass over the whole app: no debug statements or dead code, consistent naming, controllers thin, no queries in views, N+1 problems fixed, policies on every route. List what you changed in the journal entry.
2. php artisan rbac:matrix: prints the role × permission table from the database as Markdown. Use it to write docs/RBAC.md with the matrix and a short explanation of how authorization works (middleware, policies, @can, ownership rules), with file paths.
3. Seeder final check: migrate:fresh --seed works and the demo cases in §8 are true.
4. GitHub Actions: .github/workflows/ci.yml on push and pull request: PHP 8.3, composer install, npm ci and build, pint --test, php artisan test (use SQLite in-memory for tests if that's simpler, and make sure the tests pass with it).
5. docs/AUTOMATION.md: the scheduled commands, CI pipeline and our Claude Code workflow (CLAUDE.md, spec, one phase per session, tests and journal per phase), for the report section "automation process and workflow".
6. README.md: what the project is, features per role, setup on Laragon step by step, test accounts table, how to run the scheduler, desktop app, MCP and Telegram, and links to the docs folder.
7. Run everything once more and write a final checklist into docs/REQUIREMENTS_CHECKLIST.md of the project brief's requirements with where each one is implemented.

When done: tests, pint, journal entry, commit "Phase 14: automation, cleanup, docs" and push. Then tag v1.0.
