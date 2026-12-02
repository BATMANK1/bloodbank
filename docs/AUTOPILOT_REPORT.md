# Autopilot report

Runs on 2026-12-02: phases 1 to 4, then 5 to 8, then 9 to 14 of `docs/PHASES.md`, then Phase 10 once the `soap` extension was enabled.

Environment check: PHP 8.3.30, Composer 2.9.4, npm 11.6.1, MySQL 8.4.3 (database `bloodbank` as root) all OK. Extensions `intl` and `pdo_mysql` are loaded. `soap` was not loaded at first, which blocked Phase 10; it was enabled later and Phase 10 is now done.

## Status

| Phase | Status | Commit | Tests (total) |
|---|---|---|---|
| 1. Foundation, auth, RBAC | done | `8762f47` | 23 |
| 2. Database schema, models, seeders | done | `df532ab` | 59 |
| 3. Admin area | done | `08b3a7f` | 101 |
| 4. Donors and appointments | done | `721811c` | 160 |
| 5. Donations, screening, inventory | done | `0ba6321` | 192 |
| 6. Blood requests and notifications | done | `ad2b572` | 222 |
| 7. Dashboards and reports | done | `bf1342f` | 238 |
| 8. Arabic, RTL, accessibility | done | `cfd4872` | 253 |
| 9. REST API | done | `5e1853e` | 292 |
| 10. SOAP service and web services demo | done (after phases 11–14) | tag `v1.1` | 341 PHP + 6 Python |
| 11. Desktop client (Python) | done | `bb06f31` | 292 PHP + 6 Python |
| 12. MCP server | done | `37d794b` | 303 |
| 13. Telegram bot | done | `0ea9232` | 319 |
| 14. Automation, cleanup, final docs | done | `f19c4bd`, tag `v1.0` | 320 PHP + 6 Python |

## Decisions to review

**Phase 1**
- Two-factor authentication and passkeys (added by `fortify:install`) are turned off and their migrations deleted. The spec doesn't ask for them.
- Plain CSS, not Sass: `resources/css/app.css` imports Bootstrap's LTR CSS and `app-rtl.css` imports `bootstrap.rtl.min.css`. Both share `theme.css`, which overrides Bootstrap's CSS variables for the primary colour `#9b1c1c` (white text contrast above 7:1).
- `config/permissions.php` has `roles`, `default_role` (donor), `protected_roles` and `matrix` (permission → roles). The module of a permission is the part before the dot.
- Routes are protected with Laravel's own `can:<permission>` middleware. spatie registers permissions with the Gate, so we don't need its `permission:` middleware.
- The phone number is collected at registration and on the profile page (optional, max 20 characters).
- `users.locale` is added now (default `en`) because the profile and the later SetLocale middleware need it. `telegram_chat_id` comes in Phase 2.
- The "donor gets 403 on a staff-only route" test registers a temporary route protected by `can:donors.view`, because no staff page exists yet in Phase 1. Phase 3 and later add real 403 tests.
- Test accounts use the names "System Admin", "Main Technician", "Ahmed Alharbi" (donor@) and "Sara Alqahtani" (donor2@).

**Phase 2** (details in `docs/ERD.md`, section "Changes and additions")
- Status/type columns are `varchar` + PHP backed enums, not MySQL `ENUM`.
- Added `blood_requests.rejection_reason` and `blood_units.discarded_at` (for the unit status history in Phase 5).
- Added composite indexes: `appointments (donor_id, status)`, `donations (donor_id, status, donated_at)`, `blood_units (status, component, blood_type_id)`.
- On-delete rules: medical history (donations, screenings, units, requests) uses `restrict`; donor → user and appointment → donor `cascade`; optional links (`blood_drive_id`, `handled_by`, `approved_by`, `blood_request_id`) `set null`.
- "One open appointment per donor" is a service rule (Phase 4), not a DB constraint.
- Deferral semantics: a donor is deferred while `deferred_until >= date`; eligible again the day after `deferred_until` (SPEC says "empty or in the past").
- Interval semantics: eligible when at least N whole days have passed since the date of the last collected or approved donation (rejected donations don't count).
- Donor names come from Faker `ar_SA` (Arabic script). `APP_FAKER_LOCALE=ar_SA` is set in `.env` and `.env.example`.
- 42 donors in total (40 generated + the 2 test donors), 50 donations (46 + 4 for the test donors). Generated donors' emails are `donor03@example.com` … `donor42@example.com`; extra technicians are `technician1..3@bloodbank.test` (password `password`).
- donor@ is O+, male, born 1990, with approved whole-blood donations 300, 210 and 120 days ago and a confirmed appointment in 3 days. donor2@ is A+, female, with an approved donation 20 days ago.
- The "Industrial city blood drive" has capacity 3 and is fully booked, to demo the "drive is full" rule in Phase 4. AB- and O- have no available units (low stock).
- Seeders use `fake()->seed(2026)`, so the data is mostly the same on every run (dates move with today).

**Phase 3**
- **Blood types page permission**: SPEC names no permission for it, so it uses `inventory.view` (admin and technician). Donors get 403.
- **Reset password** sends Laravel's password reset link (written to `storage/logs/laravel.log`), instead of the admin typing a new password for the user.
- **Creating users**: the form offers every role except `donor` (donors come from self-registration). Editing a user offers every role, including donor.
- **"Can't remove own admin role"** is written as "you can't give yourself a role without `users.manage`", so it also works for custom admin-like roles without a role-name check.
- **Roles**: all three built-in roles (not only admin) are protected from deletion and renaming (`config/permissions.php` → `protected_roles`). A role that still has users can't be deleted. An admin can't untick `roles.manage` on their own role (lock-out protection).
- **Deactivating** a user also deletes their API tokens. A user deactivated while logged in is logged out on the next request (`EnsureUserIsActive`).
- **Cancelling a blood drive** also cancels its pending/confirmed appointments with the note "The blood drive was cancelled."
- **Booked places** at a drive = appointments that are pending, confirmed or completed (cancelled and no-show free the place). Phase 4's booking rule uses the same definition (`AppointmentStatus::occupyingSlot()`).
- Plain CRUD with no business rules (hospital and drive create/update) goes straight to the model from the controller. Actions with rules use services (`UserService`, `RoleService`, `BloodDriveService`).
- The drive detail page shows the list of booked donors only to users with `appointments.view-all`.
- The 403 page is Laravel's default error page. A styled one can come with the Phase 8 polish.

**Phase 4**
- **Interval rule**: every collected or approved donation blocks the donor for its own interval, and the latest end date counts (not only the last donation). Example: whole blood on 1 May, then platelets on 12 June, gives eligibility from 30 July, not 19 June. Rejected donations don't count.
- **Next eligible date**: `null` ("no date can be given, contact the blood bank") when a problem doesn't go away by waiting (over 65, under 50 kg). Under 18 gives the 18th birthday. A deferral `deferred_until` is inclusive: eligible from the day after.
- **Booking is checked against the booked date**, not today. A donor who can't donate today can still book a date after their interval ends. The booking page shows a warning when the donor is not eligible today.
- **Drive bookings**: the booked time must be inside the drive's start–end window and the drive must be `active` (not just planned). The booking form only lists active, not-full drives.
- **Main-centre opening hours** are not enforced (SPEC gives none). Any future time is accepted.
- **No-show** can only be set after the appointment time has passed. Cancel works on pending and confirmed appointments.
- **Registration** requires phone, national ID, gender, date of birth, weight and city; address is optional. Phone moved from optional to required, because SPEC's donor contact needs it.
- **Donors edit only** phone, city and address in "My donor profile". Name/email stay on the general "My profile" page. National ID, gender, date of birth and weight are kept by staff because eligibility depends on them.
- **Walk-in donors** get a random password; they use "Forgot your password?" to log in. No email is sent automatically (notifications are Phase 6).
- **Deleting a donor** (soft delete, admin only) also deactivates their login and revokes API tokens. Their appointments and donations stay, and history pages show them via `withTrashed()`.
- **Setting a deferral** uses `donors.update` (SPEC has no separate permission). The "eligible now" list filter uses the SQL scope `Donor::eligibleOn()`. A unit test checks it gives the same answer as the service.
- "Record donation" opens a placeholder page at `/donations/create?appointment=ID` (`donations.record`). Phase 5 replaces it.
- The Arabic language files are still copies of the English ones (translations come with the Arabic/RTL phase).

**Phase 5**
- **Refused donations are not stored.** Low hemoglobin (or any other eligibility problem on the day) shows the reasons on the form. Only low hemoglobin defers the donor (30 days, reason "Low hemoglobin at donation"). The appointment stays as it was, so staff can cancel it or try again.
- **The weight measured at donation** is used for the weight rule and saved on the donor profile.
- **Recording from an appointment** needs a *confirmed* appointment of the same donor without a donation. Pending appointments must be confirmed first (or the donation recorded as a walk-in).
- **Walk-in search** finds existing donors only. A new walk-in donor is registered under Donors first.
- **Unit "status history"** is built from the unit's own dates (collected, added to stock, issued, discarded, expired). No extra history table was added.
- **Component volumes**: separated whole blood uses `component_volume_ml` from config (red cells 280, plasma 220, platelets 50 ml). Plasma/platelet donations give one unit with the donation's own volume.
- **Expiry** counts from the collection time (`donated_at`), not from the screening time.
- **Screening shows a blood-type dropdown preset** to the donor's known type (empty for first-time donors). A different confirmed type overwrites the donor's type.
- **Low stock** in the stock summary is any blood type + component with fewer than 5 available, unexpired units, including 0. With 8 types × 4 components, many cells are "low" on the demo data. That is expected; dashboards (Phase 7) will summarise it.
- `inventory.manage` can discard available or reserved units only (issued/expired/discarded are final → 403).
- The unit page shows only the donor code, never the donor's name or national ID. The staff donation page (`donations.view-all`) does show the donor's name.

**Phase 6**
- **Cancel permission**: SPEC names no permission for cancelling a request. Whoever has `requests.create` (admin, technician) can cancel a pending or approved one.
- **Rejecting** records who rejected and when in `approved_by` / `approved_at` (the "decided by" columns), plus `rejection_reason`.
- **Fulfilment never issues reserved units**: only `available`, unexpired units are picked. Nothing in the app reserves units yet (the status exists for the future).
- **Partial fulfilment** can be repeated: a `partially_fulfilled` request can receive more units later until it is complete. `fulfilled_at` is set only when it is complete.
- **Fulfil with no matching units** shows an error and changes nothing, so an emergency request is not auto-approved when nothing can be issued.
- **Emergency notification** goes to every active user who has `requests.fulfil` (admins and technicians), chosen by permission, not by role.
- **Low-stock summary** goes to users with the role in `config/bloodbank.php` → `low_stock_notify_role` (default `admin`), because SPEC says "admins". It counts pairs with fewer than 5 available units, 0 included, so the demo data shows about 30 low pairs.
- **Donor self-cancelling** an appointment sends no notification (the donor did it). Cancellation by staff or because a drive was cancelled does.
- **Notification texts** are stored as a translation key + parameters and translated when displayed (ready for Arabic in Phase 8). Staff/system names inside them (hospital name, blood type) are stored as they were.
- Opening a notification is a small POST form (it changes "read" state), not a plain link.
- The issue slip uses a separate print layout with a Print button. There is no PDF export (not in the spec).

**Phase 7**
- **Which dashboard** is chosen by permission, not role name: `users.manage` → admin, `donations.record` → technician, `appointments.book-own` with a donor profile → donor, otherwise a short welcome page.
- **Caching**: the chart datasets (the GROUP BY queries) are cached for 60 seconds per language. Cards, tables and the low-stock list are not cached, so a fulfilled request or a new donation shows straight away.
- **"Units expiring in 7 days"** uses `config('bloodbank.expiring_soon_days')` (7), the same rule as the inventory filter.
- **Technician "requests to fulfil"** = approved, partially fulfilled, and *pending emergency* requests (they can be issued without approval).
- **Donors by blood type** has an extra "Unknown" slice for donors not yet typed.
- **Donor chart** covers the last 5 years and counts collected + approved donations (the same ones that count for the donation interval). The "total donations" card counts the same ones.
- **Reports**:
  - Donations are grouped by the donor's blood type; donors with an unknown type get their own row.
  - Units are counted by component, each event by its own date: `collected_at`, `issued_at`, `discarded_at`, and `expires_at` for expired units.
  - Wastage = (expired + discarded) ÷ collected in the same period.
  - Fulfilment rate = fulfilled ÷ (all − rejected − cancelled), by urgency. Average hours only counts fully fulfilled requests.
  - Top donors = the 10 donors with the most *approved* donations; ties are broken by volume, then donor code.
- **Date range**: the default is the last 30 days including today. "From" after "To" is a validation error.
- **CSV**:
  - UTF-8 with a BOM, so Excel opens Arabic correctly in Phase 8.
  - Numbers are not formatted; a percentage with nothing to divide by shows "—".
  - Technicians can view reports but not export them (`reports.export` is admin-only in the matrix).
- **Chart colours**: a fixed 9-colour categorical order from a colour-blind-checked palette. Every chart also has a legend (multi-series), an `aria-label` summary and a "View as table" toggle, so colour is never the only cue. No dark mode (the app has none).
- **Print**: the reports page hides the navbar, sidebar, filter form and buttons when printed; each table avoids page breaks inside.

**Phase 8**
- **Language order**: the session choice wins, then the language saved on the user, then `APP_LOCALE` (en).
  - Switching while logged in saves to `users.locale`.
  - Switching on the login page only sets the session; the user's saved language is not changed on login.
- **Supported languages** live in `config/bloodbank.php` → `locales` (`en`, `ar`). The switch is a POST to `/locale`, open to guests too, so the login page has it.
- **Framework texts** (pagination "Showing … results", the password-reset email) are translated in `lang/en.json` / `lang/ar.json`.
- **Data is not translated**: city names, hospital names, drive titles and people's names are shown as stored. Codes (A+, RQ-…, DN-…) stay in Latin letters.
- **Numbers and dates**:
  - Numbers keep Western digits (0-9) in Arabic, as is common in Saudi systems.
  - Dates stay `Y-m-d`; chart month names are translated by Carbon.
- **RTL text direction**:
  - Blood type codes are wrapped in `<bdi>` (and `&lrm;` in `<option>`). Without this, "A+" is displayed as "+A" in RTL.
  - The chart canvas keeps `dir="ltr"` for the same reason; its axes are mirrored instead.
- **Accessibility menu**:
  - "Larger text" sets the root font size to 118.75%.
  - "High contrast" uses black text on white, underlined links, black borders and a thick yellow/black focus ring.
  - Both are saved in `localStorage` per browser, not on the account (SPEC says localStorage).
- **On phones** only the logo icon is shown in the navbar (the app name stays for screen readers), so the four menus fit at 375px.
- **Static accessibility tests** (`AccessibilityTest`) scan all Blade files: a caption on every table, `scope` on every `th`, a `<label for>` for every field, `aria-hidden` on every icon, alt text on images. A test also scans for hard-coded English.

**Phase 9**
- **One extra endpoint**: `GET /api/v1/hospitals` (`hospitals.view`) is not in the SPEC §6 table. Without it an API client can't find the `hospital_id` for a new request.
- **Filters by code**: `blood_type` filters take the code (`A+`, URL-encoded `A%2B`), not the database id. `eligible` takes `1/0/true/false`.
- **Status changes**: `PATCH /appointments/{id}/status` takes `confirmed`, `cancelled` or `no_show` (the stored values), not "confirm / cancel".
- **Business rules come back as 422** with the rule's message under a field (`scheduled_at`, `appointment`, `request`, `donation`). A refused donation (low hemoglobin) is 422 with the reasons under `donor` and `"deferred": true/false`.
- **Approving a request that is not pending is 403**, not 422, because the existing `BloodRequestPolicy::approve` checks the status (same as the web).
- **Donor data**: `/me/...` never takes a donor id. Donors see their donations without vitals or lab results, with the same short status text as the web ("Please contact the blood bank" for rejected).
- **Sensitive fields**: no password, remember token or Telegram chat id. Staff do see the donor's national id (as on the web donor page). Blood units never show donor details.
- **Language**: only the `Accept-Language` header counts in the API; the user's saved language is not used, so the same token gives English or Arabic per request.
- **Rate limits**: 60/min per token (by IP for requests without a token); login 5/min per e-mail + IP.
- **Deactivated users**: their tokens are refused everywhere through `Sanctum::authenticateAccessTokensUsing` (deactivating already deletes tokens; this also covers a user set inactive directly in the database).
- **`BloodRequestService::fulfil()` now returns the issued units** (a collection) instead of a count, so the API, MCP and the desktop app can show the unit numbers. The web controller counts them.
- **Dashboard choice moved into `DashboardService::forUser()`**, used by both the web dashboard and `GET /api/v1/dashboard`.
- **API tokens page**: a token's plain text is shown once (flashed into the session after creating it). A user can only revoke their own tokens (someone else's id gives 404). Tokens never expire (`sanctum.expiration` is null).
- Times in API responses are in the app timezone, e.g. `2026-12-02T09:30:00+03:00` (changed from UTC to `Asia/Riyadh` on 2026-12-02, see JOURNAL).

**Phase 11**
- **Synchronous calls**: the desktop app calls the API on the Tk main thread (15 s timeout), so the window may pause briefly on a slow network. This is simpler to explain than threads.
- **Date/time picker**: Tkinter has no calendar widget, so booking uses two dropdowns: the next 120 days and times every 30 minutes from 08:00 to 17:30. The server still checks every rule.
- **Drive list**: the place dropdown shows "Main centre" plus *active* drives with free places, from `GET /blood-drives` (the server checks again when booking).
- **Language**: the app's own texts are in `texts.py` (English and Arabic), and server texts come in the chosen language through `Accept-Language`. The window layout stays left-to-right, because Tk has no RTL layout mode.
- **Settings** are saved in `clients/desktop/settings.json` (gitignored). The token is kept only in memory. Closing the window or Log out revokes it.
- **Staff screens** are shown when the login answer contains `inventory.view` / `requests.view`, and the Fulfil button only with `requests.fulfil`. Donor screens need a donor profile. The server checks everything again.
- **Requests screen** filters by `pending`, `approved` or `partially_fulfilled` (default `approved`), or all. The status names in the filter are the API values, not translated. Emergency rows are shown in red text, and the Urgency column says "Emergency" too.
- **Low stock**: the whole row gets a light red background, and each low cell says "⚠ LOW", so the warning doesn't rely on colour.
- **Testing**: the API client has 6 Python unit tests with a fake HTTP session (`python -m unittest discover -s tests`). The screens were driven by a script against the live API in both languages (not committed): login, every screen, a refused booking (422), a fulfilment showing the unit numbers, and a revoked token returning to login.
- `requests` was installed only into `clients/desktop/.venv` (gitignored), never globally.

**Phase 12**
- **Package**: `laravel/mcp` ^1.3 was added with Composer (it is the MCP choice named in CLAUDE.md). Routes are in `routes/ai.php`.
- **Two servers, one class**: `BloodBankServer` is the web server (`POST /mcp/bloodbank`, `auth:sanctum` + `throttle:api`). `LocalBloodBankServer` extends it for Claude Desktop (`php artisan mcp:start bloodbank`) and logs in from `BLOODBANK_MCP_TOKEN` in `boot()`; it throws and does not start without a valid token of an active user. The token is read from the process environment first, then from `.env` via `config('bloodbank.mcp_token')`.
- **Permissions**: each tool names one permission in a base class `BloodBankTool` (`shouldRegister` hides it, and `handle` checks again). `check-donor-eligibility` allows `donors.view` (any donor) or a donor (self only). The donor self-service tools also require the donor portal policy, so admins and technicians don't see them.
- **Codes, not ids**: tools take `hospital_code`, blood type codes and `request_code`, which are easier for an AI than database ids. `create-blood-request` turns them into ids and then runs the web form's rules (`BloodRequestRequest::rules()`); `book-appointment` uses `BookAppointmentRequest::rules()`.
- **find-compatible-units**: a new `BloodRequestService::compatibleUnits()` shares the query with `fulfil()` (the private `unitsFor()`), so the preview and the real fulfilment always pick the same units.
- **fulfil-blood-request** uses the same policy as the web button (`can('fulfil', $request)`), so a normal pending request is refused, as on the web.
- **Errors**: rule violations (`ValidationException`) and permission errors become MCP tool errors with the message, so the AI can explain them. The tool texts are English (an AI reads them); messages from the services stay translated by the user's locale.
- **Dashboard tool** leaves out the chart datasets and sends their one-sentence summaries instead.

**Phase 13**
- **Three classes**: `TelegramService` (HTTP calls only: sendMessage, getUpdates), `TelegramLinkService` (one-time codes, link, unlink) and `TelegramBotService` (one method per command). `telegram:poll` only fetches updates and passes them on.
- **Offset**: the next update id is stored in the cache (`telegram:poll-offset`) *before* a message is handled, so a message that crashes the bot is not retried forever. Errors from one message are reported and the loop continues.
- **Ctrl+C**: `trap(SIGINT)` lets the loop finish its batch where signals exist (Linux/macOS). PHP on Windows has no pcntl, so Ctrl+C simply ends the process, which is safe because the offset is saved per message.
- **Link codes**: 8 random letters/digits, 10 minutes, single use; creating a new code cancels the old one. Linking a chat that was linked to another account moves it. Deactivated users count as unlinked.
- **Language**: linked users get their account locale (`/lang` changes it, also for the website). Unlinked chats get the Telegram app language when it is en/ar, else English.
- **Booking**: `/book 0 ...` means the main centre (the SPEC syntax always needs a drive id). The web form's rules (`BookAppointmentRequest`) and `AppointmentService` apply, so errors are the same as on the website.
- **`/requests`** without a status shows the open ones (pending, approved, partially fulfilled), newest first, max 15. `/expiring` uses the "expiring soon" window (7 days), max 20.
- **Notifications**: `BloodBankNotification::via()` adds the Telegram channel only for users with a linked chat and only when a bot token is set; the in-app notification is always stored. Telegram failures are logged and never break the web request. Messages use Telegram's HTML mode; user data is escaped.
- **Reminders**: `bloodbank:appointment-reminders` (daily 18:00) sends a new in-app + Telegram notification `AppointmentReminder` for tomorrow's pending and confirmed appointments of active donors.
- **Profile page**: the Telegram section shows "not set up" when `TELEGRAM_BOT_TOKEN` is empty, so the demo without a bot still looks right.
- The README got its Telegram section now; Phase 14 rewrites the rest of the (still default) README.

**Phase 10** (done after Phase 14, once `soap` was enabled)
- **WSDL address**: `resources/soap/bloodbank.wsdl` has a `__SOAP_ADDRESS__` placeholder. `App\Soap\Wsdl` fills in `APP_URL/soap/bloodbank` and writes a copy to `storage/framework/cache/soap/`, because `SoapServer`/`SoapClient` read a WSDL from a file, not a string. Namespace `urn:bloodbank`, so it doesn't change with the URL. WSDL caching is off (`WSDL_CACHE_NONE`) so edits are seen at once.
- **Handler method names** are PascalCase (`GetBloodStock`, `AuthHeader`), the same as the WSDL, because SoapServer calls the method named after the SOAP element. The rest of the code keeps camelCase.
- **Faults**: codes are sent namespaced (`SOAP-ENV:Client.NotFound`), as SOAP 1.1 expects. `run()` turns `AuthorizationException`, `ValidationException` and any other exception into a SoapFault: a test showed that a normal PHP exception escapes `SoapServer::handle()` as a PHP error. The permission is checked before the record lookup, so codes can't be probed. A missing hospital is `Client.NotFound`; an *inactive* hospital is `Client.Validation` (the web form's rule). The controller sends faults with HTTP 500 and answers with 200.
- **Stock**: "expiring in 7 days" was not computed anywhere yet, so `InventoryService::stockWithExpiry()` was added (one grouped query, every blood type × component). Status and urgency are sent as their stored values (`partially_fulfilled`), not translated labels, because SOAP clients are programs.
- **Route**: in `routes/soap.php`, loaded in `bootstrap/app.php` without the `web` middleware group, so there is no session, cookie or CSRF check (stateless, like the API), plus `SetApiLocale` (Accept-Language) and `throttle:api` (60/min per IP, as there is no Sanctum user on the request). (Until 2026-12-02 it was a web route that also set session cookies, see JOURNAL.)
- **Demo page**: no JavaScript needed. Each "Send" is a form post; the result is kept in the session (`webservices.{panel}.{operation}`) and shown after the redirect, so each panel keeps its own last result. Each call creates a temporary Sanctum token named `web-services-demo` and deletes it in a `finally`, also when the call fails; the token is masked (`1|abcd••••••••••`) everywhere it is shown. REST uses database ids (like the API), SOAP uses codes (like the WSDL); the forms start with real sample values and keep what was last sent.
- **Syntax highlighting**: our own ~50-line `resources/js/code-highlight.js` (no new npm dependency). It escapes the text first and only wraps tokens in spans; colours use Bootstrap's `*-text-emphasis` variables (AA contrast, dark mode). Status is shown as text + icon, not colour alone.
- **`soap:demo`** reuses `WebServicesDemoService::callSoap()`, the same code as the page. It finishes with a call without a token to show a SoapFault. It creates a real pending blood request each run.
- **Tests**: SOAP tests post real envelopes to `/soap/bloodbank`, so the real SoapServer and handler run. The demo page and `soap:demo` tests bind `InProcessSoapClient` (tests only), which hands the envelope to SoapServer in the same process instead of HTTP, so they don't need Apache.

**Phase 14**
- **Code review**: one duplication fixed (the "places left" formula appeared in 5 files; it is now `BloodDrive::placesLeft()`). Nothing else needed changing: no debug calls or commented-out code, every route is authorized (`can:` middleware, or a policy in the controller or Form Request), and lazy loading is off in tests, so any N+1 would fail them.
- **`rbac:matrix`** reads the database (not the config), so roles added in the UI appear too. `--lang=ar` gives Arabic descriptions.
- **CI** runs two jobs: Laravel (PHP 8.3, Node 22, SQLite in memory, no MySQL service) and the desktop client's Python tests. `phpunit.xml` now blanks `TELEGRAM_BOT_TOKEN` and `BLOODBANK_MCP_TOKEN`, so a developer's real `.env` token can never send messages during tests. The Laravel job then failed on GitHub at `npm ci` ("Missing: react from lock file"): the Laravel skeleton's optional `@laravel/multiplex` (a macOS/Linux-only terminal UI that depends on React) was left out of the lock made on Windows. It was removed after Phase 10 (the project never uses it), see the journal.
- **README** was rewritten from the Laravel default. It uses `<repository-url>` instead of the real address in the clone step.
- **Requirements checklist** follows the SPEC sections (the SPEC was written from the brief). SOAP and the Web Services Demo page were marked ❌ (blocked) at first; Phase 10 marked them ✅.
- **Tag `v1.0`** was created on the Phase 14 commit even though Phase 10 was blocked, as `docs/PHASES.md` asks. Tag `v1.1` marks the complete version with Phase 10.

## Blocked

Nothing is blocked.

Phase 10 was blocked during the first runs because PHP's `soap` extension was not enabled in Laragon (`Class "SoapServer" not found`). After it was enabled (Laragon → Menu → PHP → Extensions → soap), Phase 10 was done. Note that Apache must be restarted after enabling an extension (Laragon → Stop, then Start All): the command line PHP sees it at once, but Apache's PHP only reads `php.ini` when Apache starts.

## Human checks

**Phase 1**
- Open http://bloodbank.test, log in with each test account (password `password`) and check you land on the dashboard with the right role text.
- Register a new account: it should be a donor.
- Set `is_active = 0` for a user in the database and check the login shows "This account has been deactivated".
- Narrow the browser below 992 px: the sidebar should become an offcanvas opened with the ☰ button. Tab through the page: the "Skip to main content" link appears first.
- Profile page: change name/phone and the password.
- Forgot password: the reset link is written to `storage/logs/laravel.log` (mail driver `log`).

**Phase 2**
- Run `php artisan migrate:fresh --seed` and open the tables in HeidiSQL (Laragon → Database) to look at the data.
- Paste the Mermaid block of `docs/ERD.md` into https://mermaid.live (or view it on GitHub) and check the diagram renders.
- Read `docs/ERD.md` section 1 and confirm the added columns and on-delete rules.

**Phase 3**
- As admin: Users → search, filter by role, sort by name. Create a technician, log in as them in a private window, then deactivate them from the admin window and reload the private window (you should be logged out).
- As admin: open your own user and try to change your role to Technician (error) and look for the Deactivate button (not shown).
- Roles & permissions: create a role `lab_supervisor` with a few permissions, give it to a user, check their sidebar. Untick "See blood units and stock" on the technician role, log in as tech@ and check that Blood types disappears and the page gives 403. Tick it back.
- Hospitals: add, edit, deactivate and delete one. Log in as tech@ and check there are no Add/Edit/Delete buttons.
- Blood drives: "Industrial city blood drive" shows "3 of 3 places booked" and "Full". Cancel a drive and see its appointments become cancelled. Log in as donor@ and check the drive page doesn't list other donors.
- Blood types: check both matrices against the rules in SPEC §4. Use a screen reader (NVDA) on a matrix cell: it should say "Compatible" or "Not compatible".
- Keyboard: open and close a confirm dialog with the keyboard only (Tab, Enter, Esc).

**Phase 4**
- Register a new donor account: check the form layout on a phone-width window and that a used national ID gives a clear error.
- As tech@: Donors → filter "Eligible now: No", open a donor, check the eligibility box reasons and next date against their donation history. Set a deferral and see the box change; clear it.
- As tech@: register a walk-in donor, then on the login page use "Forgot your password?" for that email and find the link in `storage/logs/laravel.log`.
- As donor2@ (last whole-blood donation about 3 weeks ago): My eligibility shows "Not eligible" and a date about 90 days after that donation. Book a date before it (error under the date field) and one after it (booked).
- As donor@: book at an active blood drive, then try to book again (error: already have an open appointment). Cancel the booking from My appointments.
- As tech@: Appointments → Today/Upcoming/Past tabs, confirm a pending one, check "Record donation" appears and opens the placeholder page.
- Try `/my/appointments/{id}/cancel` with another donor's appointment id (e.g. from the staff list) while logged in as donor@: expect 403. (Covered by tests too.)

**Phase 5**
- As tech@: Appointments → confirm a pending appointment → "Record donation". Enter hemoglobin 12.0 for a female donor (refused, donor deferred 30 days) and check the donor page.
- Record a walk-in donation with normal vitals (hemoglobin 14), then Screening → enter results with "Separate" and check the three new units in Inventory (expiry dates +42 / +365 / +5 days).
- Screen another donation with one reactive marker: the donation is rejected, the donor is deferred for a year, and no units appear.
- Inventory: filter "Expiring within 7 days", open a unit, change its storage location, discard it with a reason. Check the stock summary marks low cells with the icon and "(low)", not only with colour.
- Run `php artisan bloodbank:expire-units` and `php artisan schedule:list` (00:10 daily).
- As donor@: My donations shows the history with a thank-you note and no lab details.

**Phase 6**
- As tech@: create an *emergency* request for O+ red cells. Log in as admin@ and check the bell shows a new notification. As tech@, open the request → "Issue units": the preview lists O+ units first, then O-, earliest expiry first. Confirm, then print the slip (browser print preview should show no menus).
- As tech@: try a *normal* pending request: there is no "Issue units" button. As admin@: approve one, reject one (reason required), cancel one.
- Request a type with no stock (e.g. AB- plasma) and check the "no compatible units" message.
- As admin@: confirm a donor appointment (Appointments), then log in as that donor and check the bell and the notifications page. Click "Mark all as read".
- Run `php artisan bloodbank:low-stock-alert` and check admin@'s notifications. `php artisan schedule:list` shows 00:10 and 08:00.
- Screen reader: the bell reads "Notifications: 2 unread".

**Phase 7**
- Look at the three dashboards (admin@, tech@, donor@) in a browser: four charts for admin, the stock chart for tech, "My donations per year" for donor. Check legends and tooltips, and that nothing overlaps at 375px wide.
- Click "View as table" on each chart: the same numbers appear in a table, and the button changes to "View as chart". With a keyboard, Tab to the button and press Enter.
- Screen reader on a chart: it reads the title and a one-sentence summary.
- Reports (admin@): change the dates, open each "Export CSV" in Excel, and use Print (print preview should show only the title, period and tables). As tech@ the export buttons are gone.

**Phase 8**
- Switch to العربية on the login page and after logging in. Check that menus, forms, validation errors, flash messages, notifications and enum badges are in Arabic, that the sidebar sits on the right, and that "A+" is not shown as "+A".
- Ask an Arabic speaker to proofread `lang/ar/*.php`. The translations were written by Claude, not by a native-speaker reviewer.
- Accessibility menu: turn on "Larger text" and "High contrast", reload, and check they are kept. Tab through the page: the focus ring must be easy to see.
- Phone (or browser dev tools at 375px): open the ☰ menu, a table that scrolls sideways, a form, and a confirm dialog.
- NVDA (Windows): the language options are read in their own language, and the charts read their summary. See `docs/A11Y_CHECKLIST.md` → "Still to check by a person".

**Phase 9**
- Import `docs/postman/BloodBank.postman_collection.json` into Postman, run "Auth / Login" (the token is saved automatically) and try the other requests. Change the login e-mail to try each role; a donor gets 403 on the staff folders.
- Set the collection variable `locale` to `ar` and check that messages and enum labels come back in Arabic.
- Send "Login" 6 times within a minute with a wrong password: the 6th answer is 429.
- Profile page → "API tokens": create a token, copy it (it is only shown once), use it in Postman, then revoke it and check Postman gets 401.
- Read `docs/API.md` and check the examples match what you see.

**Phase 11**
- Install and start the desktop app as in `clients/desktop/README.md` (`pip install -r requirements.txt`, `python app.py`). Click through it: this was only tested by a script, never by hand.
- As `donor@`: My eligibility, book an appointment at a drive with the date/time dropdowns, see it in the list, cancel it. As `donor2@`: booking shows the "not eligible" message from the server.
- As `tech@`: Stock summary (LOW rows), Hospital requests → select an approved one → Fulfil → the dialog lists the issued unit numbers. Check in the web app that the request changed.
- Settings → العربية: texts and server messages are Arabic. Settings → a wrong URL: "Network error" is shown instead of a crash.
- While logged in to the desktop app, revoke its token on the web profile page ("API tokens", named "Blood Bank desktop app"), then click Refresh: the app goes back to the login screen.
- Optional: build the .exe with PyInstaller and run it.

**Phase 12**
- Claude Code: create a token on the profile page (as `tech@`), run the `claude mcp add` command from `docs/MCP.md`, then ask the five demo questions. Check that Claude asks before fulfilling.
- Claude Desktop: add the JSON config from `docs/MCP.md` with the token, restart it, and check the tools appear. Try a wrong token: the server must not start (see the MCP log).
- With a donor token: only the donor tools are listed; book and cancel an appointment through Claude, then check My appointments on the web.
- `php artisan mcp:inspector mcp/bloodbank`: connect with the bearer header, read both resources and get the `weekly-stock-report` prompt.
- Checked by the autopilot only through tests and raw JSON-RPC calls (curl to the web server, and stdin to `mcp:start`); not yet from a real Claude client.

**Phase 13**
- **No real bot was used** (there is no token in this environment); everything was tested with `Http::fake`. Create a bot with @BotFather, set `TELEGRAM_BOT_TOKEN`, run `php artisan config:clear` and `php artisan telegram:poll` (README → "Telegram bot").
- As `donor@`: My profile → Telegram → Connect, send `/link CODE`, then `/help`, `/eligibility`, `/drives`, `/book <id> <date time>`, `/appointments`, `/cancel <id>`, `/lang ar`.
- As `tech@` (another Telegram account, or `/unlink` first): `/stock`, `/stock O-`, `/requests`, `/requests approved`, `/expiring`; check `/eligibility` is refused.
- Confirm a donor's appointment on the website while the donor is linked: the message arrives in Telegram. Run `php artisan bloodbank:appointment-reminders` with an appointment tomorrow.
- Check the Arabic bot texts with a native speaker, and how Telegram shows mixed Arabic/English lines (commands, dates).

**Phase 14**
- Open the repository's **Actions** tab on GitHub and check that the CI run for the Phase 14 push is green (both jobs). If the Laravel job fails only on GitHub, the log names the step.
- Read `README.md` and follow the setup steps on a clean machine (or a fresh clone in another folder) to check nothing is missing.
- Read `docs/RBAC.md`, `docs/AUTOMATION.md` and `docs/REQUIREMENTS_CHECKLIST.md` for the report.

**Phase 10**
- Run `php artisan soap:demo` and read the envelopes it prints (all four operations return 200, the last call a `Client.Authentication` fault).
- As `tech@`: Blood bank → **Web services demo**. For each of the four tabs, send the REST and the SOAP request and compare. Try a wrong donor code (SOAP `Client.NotFound`, REST 404), "Send without a token" (401 / `Client.Authentication`) and 99 units in "Create a request" (422 / `Client.Validation`). Switch to Arabic: the faults and eligibility reasons are Arabic, the code blocks stay left-to-right.
- As `donor@`: the menu has no "Web services demo" and `/webservices-demo` gives 403.
- Open http://bloodbank.test/soap/bloodbank?wsdl in the browser, or import it in SoapUI, and call an operation with a token from My profile → API tokens.
- Check the Arabic texts of `lang/ar/webservices.php` with a native speaker.

## How to try it

| Feature | Account |
|---|---|
| Login, profile | any of `admin@bloodbank.test`, `tech@bloodbank.test`, `donor@bloodbank.test`, `donor2@bloodbank.test` (password `password`) |
| Registration | log out, then "Register" on the login page |
| Users, Roles & permissions | `admin@bloodbank.test` |
| Hospitals (view only), blood drives (view), blood types | `tech@bloodbank.test` |
| Hospitals and blood drives (manage) | `admin@bloodbank.test` |
| Blood drives as a donor (no booking list) | `donor@bloodbank.test` |
| Donors list, walk-in registration, donor page, deferrals, appointments list | `tech@bloodbank.test` (delete donor: `admin@bloodbank.test`) |
| My eligibility, My appointments (book/cancel), My donor profile | `donor@bloodbank.test` or `donor2@bloodbank.test` |
| Record donation, screening, donations list, inventory, stock summary | `tech@bloodbank.test` |
| My donations | `donor@bloodbank.test` |
| Hospital requests: create, issue units, slip | `tech@bloodbank.test` |
| Hospital requests: approve / reject | `admin@bloodbank.test` |
| Notifications (bell in the navbar) | any account |
| Dashboards with charts | `admin@`, `tech@`, `donor@` (each sees their own) |
| Reports and CSV export | `admin@bloodbank.test` (view only: `tech@bloodbank.test`) |
| Arabic / RTL, accessibility menu | any page, including the login page (navbar: "Language" and "Accessibility") |
| REST API (Postman, curl) | log in through `POST /api/v1/auth/login` with any test account; staff endpoints: `tech@` / `admin@`, `/me` endpoints: `donor@` / `donor2@` |
| API tokens page | any account → My profile → "API tokens" |
| Desktop client (`clients/desktop`) | donor screens: `donor@` / `donor2@`; stock and requests: `tech@` (or `admin@`) |
| MCP server (Claude Code / Desktop, `docs/MCP.md`) | a token of `tech@` or `admin@` for staff tools, of `donor@` for donor tools |
| SOAP service (`php artisan soap:demo`, WSDL at `/soap/bloodbank?wsdl`) and the Web services demo page | `tech@bloodbank.test` or `admin@bloodbank.test` (a donor gets 403 / `Client.Forbidden`) |
| Telegram bot (needs `TELEGRAM_BOT_TOKEN`, README) | link from My profile → Telegram: `donor@` for donor commands, `tech@` for staff commands |
