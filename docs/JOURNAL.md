# Development Journal: Blood Bank System

**Student:** Basil Almehmadi, ID 441400237, working individually
**Repository:** https://github.com/BATMANK1/bloodbank

Each entry records the date, the phase, what was built, the problems and how they were solved, the tests added, and how AI was used. Newest entries go at the bottom.

---

## 2026-12-02: Phase 0, project setup
**Done**
- Created the Laravel project in Laragon, the MySQL database `bloodbank` and the GitHub repository.
- Installed Claude Code and Laravel Boost. Added `CLAUDE.md` and `docs/SPEC.md`.

**Problems and solutions**
- Laragon's PHP, Composer and Node, and Claude Code's .local\bin folder, were not on the Windows PATH. Added Laragon to PATH and added %USERPROFILE%\.local\bin to the user PATH.
- The project was in a course subfolder (www\cs383), so http://bloodbank.test did not open. Moved it to C:\laragon\www\bloodbank (Move-Item failed at first because the folder was open in another program) and reloaded Apache.
- git push said "Repository not found", then 403. The access token had no write access to the repository; a new token with Contents read and write fixed it.

**Tests**
- None yet (only Laravel's example tests)

**AI use**
- Used Claude to turn the project brief into a spec and a phase plan.

---

## 2026-12-02: Phase 1, foundation (packages, layout, login, roles)
**Done**
- Switched `.env` to MySQL (`bloodbank`, root), set the app name, `APP_URL=http://bloodbank.test` and the log mail driver.
- Installed Laravel Fortify, spatie/laravel-permission 8 and Sanctum (`php artisan install:api`).
- Removed Tailwind. Bootstrap 5, Bootstrap Icons and Chart.js come from npm through Vite. There are two CSS entry points, `app.css` (LTR) and `app-rtl.css` (Bootstrap's RTL build), both sharing `theme.css` with the blood-red primary colour. The layout picks one from the locale.
- Layouts: `layouts/app.blade.php` (navbar, language switcher placeholder, user menu, sidebar that becomes an offcanvas below `lg`, aria-live flash region, skip link, `<html lang dir>`) and `layouts/guest.blade.php`.
- Fortify views in Bootstrap: login, register, forgot and reset password, plus a profile page (name, email, phone and password). A reusable `<x-form.input>` component shows the label, help text and error with `aria-describedby` / `aria-invalid`.
- Users got `phone`, `locale` and `is_active`. Inactive users are refused at login with a clear message (`Fortify::authenticateUsing`).
- RBAC: `config/permissions.php` holds the SPEC §3 matrix. `RolesAndPermissionsSeeder` builds it. `TestAccountsSeeder` creates the four test accounts. Registration always gives the `donor` role.
- `/dashboard` shows a placeholder card for the user's role. Routes use `auth` plus `can:` permission middleware.
- All text goes through `__()`: `lang/en/{app,auth,roles,...}.php`, copied to `lang/ar` (English values until Phase 8).

**Problems and solutions**
- `fortify:install` added two-factor and passkey migrations. We don't need them, so I turned those features off in `config/fortify.php` and deleted the migrations.
- The permission seeder failed with "There is no permission named `dashboard.view`". `DatabaseSeeder` uses `WithoutModelEvents`, so spatie's cache was never reset after creating permissions. Fixed by calling `forgetCachedPermissions()` between creating permissions and roles.
- A PHPUnit data provider named `testAccounts()` was picked up as a test (risky warning). Renamed it to `demoAccounts()`.
- The SOAP extension is not loaded in Laragon's PHP yet. Nothing needs it before Phase 10.

**Tests** (23)
- `AuthenticationTest`: each test account logs in, wrong password, inactive user refused, guest redirected, donor 403 on a staff-only route, registration gives the donor role, registration validation, logout.
- `ProfileTest`: profile page for every role, update profile, validation, change password, wrong current password.
- `RolesAndPermissionsTest`: seeder matches the matrix, runs twice safely, admin has no bypass, sidebar follows permissions.

**AI use**
- Claude Code built this phase from `docs/PHASES.md` in autopilot mode.

---

## 2026-12-02: Phase 2, database design
**Done**
- Wrote the table list in `docs/ERD.md` first (columns, types, foreign keys with their on-delete rule, unique constraints, indexes), then built the migrations from it. The file also has a Mermaid ER diagram and a paragraph per table.
- Migrations for `blood_types`, `blood_type_compatibility`, `donors`, `hospitals`, `blood_drives`, `appointments`, `donations`, `screenings`, `blood_requests`, `blood_units`, plus `users.telegram_chat_id`.
- 11 backed enums in `app/Enums` with a translated `label()` (`lang/*/enums.php`). Status enums also have `color()` and `icon()` (interface `HasBadge`) for the status badges, so a status is never shown by colour alone. The `HasOptions` trait gives `options()` for select boxes.
- Models with fillable, casts (enums, dates, decimals) and relationships in both directions. Scopes: `BloodUnit::available()`, `BloodUnit::expiringWithin($days)`, `Donor::eligibleOn($date)` / `notEligibleOn($date)`, `Appointment::open()`, `BloodRequest::open()`, `BloodDrive::upcoming()`. Code generators: `Donor::nextDonorCode()`, `BloodUnit::nextUnitNumber()`, `BloodRequest::nextRequestCode()`, `Hospital::nextCode()`.
- `config/bloodbank.php` with every number from SPEC §5 (age, weight, hemoglobin, intervals, shelf life, deferral days, low-stock threshold), plus default volumes and the city list.
- Factories for every model, with useful states (`approved()`, `rejected()`, `ofType()`, `daysAgo()`, `deferred()`, `expiresInDays()`, `of(component, type)`, `emergency()` ...).
- Seeders, in order: roles, blood types and compatibility, test accounts with the two donor profiles, 3 extra technicians, 10 hospitals, 8 drives, 40 donors, donation history (donations, completed appointments, screenings and units), other appointments, 30 hospital requests, and finally expiring old units.

**Row counts after `migrate:fresh --seed`**: users 47, blood_types 8, blood_type_compatibility 63, donors 42, hospitals 10, blood_drives 8, appointments 60, donations 50, screenings 47, blood_units 101, blood_requests 30, roles 3, permissions 28.

**Problems and solutions**
- Keeping the demo data consistent was the hard part. The seeders follow the business rules instead of inserting random rows: donations are created oldest first and only for a donor whose last donation is far enough back, units are only created for passed screenings, a failed screening defers the donor, and past requests really "issue" units that were in stock at that moment (compatible type, exact type first, earliest expiry). Old units are only expired at the end, after the requests took theirs.
- The first run left July and September without any donation (random dates), so the monthly chart would have gaps. Older donations are now spread at about two per month.
- `protected bool $seed = true` did not seed in the in-memory test database, so `DemoDataSeederTest` calls `$this->seed()` in `setUp()`.
- Python's text mode wrote some files with CRLF line endings on Windows. Pint fixed them, and the generator scripts now write `\n`.

**Tests** (59 in total, 36 new)
- `DemoDataSeederTest`: minimum volumes, test account roles, donor@ eligible with 3 donations and a confirmed appointment, donor2@ not eligible (20 days), units only from passed screenings, issued units belong to fulfilled/partial requests, expiring and expired units, a low-stock type, pending/approved/emergency requests, 12-month spread, no donor with two open appointments, no drive over capacity.
- `BloodTypeCompatibilityTest`: red cell and plasma rules for each donor type, compatible donor types for a recipient, seeder runs twice.
- `ModelScopesTest`: `available`, `expiringWithin`, `eligibleOn` (age, weight, deferral, interval per type, rejected donations ignored), `lastDonation`, `open`, code generators, enum labels.

**AI use**
- Claude Code designed the schema from SPEC §4, wrote `docs/ERD.md` and the seeders in autopilot mode.

---

## 2026-12-02: Phase 3, admin area
**Done**
- Reusable Blade components in `resources/views/components`: `page-header` (h1 + breadcrumbs + actions slot), `status-badge` (colour, icon and text from any enum that implements `HasBadge`), `stat-card`, `empty-state`, `confirm-modal`, `data-table` (responsive table with caption), `sortable-th` (sort links with `aria-sort`), and `form.input` / `form.select` / `form.textarea` (label, help text, error with `aria-describedby` and `aria-invalid`).
- **Users** (`users.manage`): list with search (name, email, phone), role and status filters, sorting and pagination; create staff accounts (any role except donor); edit name, email, phone and role; activate/deactivate (deactivating also revokes the user's API tokens); send a password reset link. An admin cannot deactivate themselves (`UserPolicy::toggleActive`) or give themselves a role without `users.manage` (`UpdateUserRequest::after`).
- **Roles & permissions** (`roles.manage`): roles with user and permission counts; create a role; edit its permissions in a checkbox grid grouped by module, with the SPEC §3 meaning of each permission. Built-in roles can't be deleted or renamed, a role still in use can't be deleted, and an admin can't remove `roles.manage` from their own role. `RoleService` clears spatie's permission cache after every change, so changes apply at once.
- **Hospitals**: list (search, city and status filters, sorting) and detail page with the latest requests for `hospitals.view`; create/edit/soft delete for `hospitals.manage`. The hospital code (`HSP-011`) is generated in the model's `creating` event.
- **Blood drives**: list (search, city and status filters, sorting) with booked places vs capacity as text plus a progress bar, and a detail page, for `drives.view` (donors too). Plan/edit/cancel for `drives.manage`. The capacity can't go below the places already booked. Cancelling a drive (`BloodDriveService::cancel`) also cancels its open appointments. Donors don't see who booked at a drive.
- **Blood types**: read-only page with the 8 types and two compatibility matrices (red cells, plasma), each cell with an icon and a hidden text "Compatible / Not compatible".
- `EnsureUserIsActive` middleware logs out a user whose account is deactivated while logged in.
- Sidebar grouped into "Blood bank" and "Administration", each link wrapped in `@can`.

**Problems and solutions**
- A test that checked the validation messages on the page after a failed POST found no errors. Debugging showed the app was fine: Laravel 13 stores the session as JSON, and calling `assertSessionHasErrors()` in the test before the next request emptied the error bag. I split it into two tests: one checks the session errors, the other loads the form and checks `aria-invalid` and `aria-describedby`.
- Checking that a list "does not show" the admin failed because the admin's own name is in the navbar. These tests now look at the paginated data the controller passed to the view.
- spatie's `Role` model is outside `App\Models`, so Laravel can't find `RolePolicy` by itself. It is registered with `Gate::policy()` in `AppServiceProvider`.

**Tests** (101 in total, 42 new, in `tests/Feature/Admin`)
- `UserManagementTest`: 403 for technician and donor on every route, guest redirect, list with search/role/status/sort, create plus validation, errors linked with `aria-describedby`, update plus validation, can't remove own admin access, deactivate/reactivate revokes tokens, can't deactivate self, deactivated user logged out, reset link sent.
- `RoleManagementTest`: 403s, user counts, module grouping, create a role and its permissions work at once, removing a permission takes effect immediately, validation, built-in names locked, can't lock yourself out, built-in roles can't be deleted, role in use can't be deleted.
- `HospitalManagementTest`: donor 403, technician view-only, search/filters/sort, generated code, validation, update and deactivate, soft delete.
- `BloodDriveManagementTest`: all roles can view, technician and donor can't manage, donor doesn't see bookings, booked vs capacity and filters, create, validation, capacity not below bookings, cancel cascades to open appointments.
- `BloodTypePageTest`: both matrices with 63 text alternatives, donor 403.

**AI use**
- Claude Code built the admin area from `docs/PHASES.md` in autopilot mode and smoke-tested every page over HTTP with each test account.

---

## 2026-12-02: Phase 4, donors and appointments
**Done**
- `EligibilityService::check($donor, $onDate)` returns an `EligibilityResult` (`eligible`, translated `reasons`, `nextEligibleDate`). Rules from `config/bloodbank.php`: age 18–65, weight ≥ 50 kg, deferral, and the interval after every collected/approved donation by type (whole blood 90, plasma 28, platelets 7 days). The next date is the latest date at which all problems are solved; it is `null` when a problem won't go away by waiting (over 65, under 50 kg). `hemoglobinProblem()` is ready for Phase 5.
- **Registration** now asks for the donor profile (national ID, gender, date of birth, weight, city, phone, address). `DonorService::register()` creates the user, the donor role and the donor profile with the next `DN-00000` code in one transaction. Staff walk-in registration uses the same method (with a random password; the donor uses "Forgot your password?").
- **Staff donor management** (`donors.*`): list with search (name, national ID, donor code), filters (blood type incl. "unknown", city, eligible now yes/no) and sorting; walk-in registration; edit; donor page with profile, eligibility box, deferral, donation history and appointments; set/clear a deferral with a reason; soft delete for `donors.delete` (admin), which also deactivates the donor's login.
- **Donor portal** (`/my/...`, always the logged-in donor): my donor profile (phone, city, address only), my eligibility (status, reasons, next date, last donation) and my appointments (list, book at the main centre or an active drive with free places, cancel pending/confirmed future ones).
- **Booking rules** in `AppointmentService::book()`: future time, no other pending/confirmed appointment, drive active, time inside the drive's hours, drive not full, donor eligible on the booked date. Rows are locked (`lockForUpdate`) so two quick requests can't double-book or overfill a drive. Errors come back as validation errors under the right field.
- **Staff appointments** (`appointments.*`): tabs Today / Upcoming / Past / All, filters (exact date, status, donor search); confirm, cancel, mark no-show (only after the time has passed); "Record donation" button on confirmed appointments, linking to a placeholder page until Phase 5.
- `DonorPolicy` and `AppointmentPolicy`. The portal never takes a donor id, and cancelling checks that the appointment belongs to the logged-in donor.
- New `x-eligibility-box` component (icon + text, not colour only) and a shared `_profile_fields` partial used by registration and both staff forms.

**Problems and solutions**
- Appointments and donations must stay readable after a donor is soft-deleted, so their `donor()` relations use `withTrashed()`.
- The "not eligible" error first had one line per reason, but the form component shows only the first message of a field. The reasons are now joined into one message.
- A donor may already be blocked by a long whole-blood interval when they give platelets. Looking only at the last donation would allow a date that is too early, so the service checks every donation that still blocks and takes the latest date.
- A test compares `Donor::scopeEligibleOn()` (SQL, used by the list filter) with the service, so the two can't drift apart.
- Booking tested live on MySQL: a date inside the 90-day interval is refused with the reason under the field, and a later date is booked.

**Tests** (160 in total, 59 new)
- `tests/Unit/EligibilityServiceTest` (17): healthy donor, under 18 with the 18th birthday as next date, turning 18 today, 65 vs 66, 50 kg limit, deferral (eligible the day after), past deferral, interval per type (data provider), approved vs rejected donations, platelets after whole blood, several reasons with the latest date, permanent problem gives no date, hemoglobin by gender, SQL scope agrees with the service, `toArray()`.
- `tests/Feature/Donors/DonorRegistrationTest` (4), `DonorManagementTest` (13: every route 403 for donors, search, filters, walk-in, validation, page content, edit, deferral, only admin deletes), `DonorPortalTest` (18: staff and profile-less users get 403, allowed profile fields only, eligibility page, booking at centre and drive, past date, double booking, not eligible, full drive, inactive drive and outside hours, own list only, cancel own, 403 on another donor's appointment, no cancel of past/completed), `StaffAppointmentTest` (7). `AuthenticationTest` updated for the new registration fields.

**AI use**
- Claude Code built this phase from `docs/PHASES.md` in autopilot mode and smoke-tested every new page over HTTP with each test account.

---

## 2026-12-02: Phase 5, donations, screening and inventory
**Done**
- **Record a donation** (`donations.record`): from a confirmed appointment ("Record donation" button) or as a walk-in after a donor search (name, national ID, donor code). The form takes the donation type, an optional volume (default from config) and the vitals. `DonationService::record()` checks eligibility today with the weight measured today, then the hemoglobin rule. A refusal stores no donation and shows the reasons; for low hemoglobin the donor is deferred for 30 days. On success the donation is `collected` and the appointment becomes `completed`.
- **Screening** (`screenings.record`): a list of collected donations waiting for results, and a form with the confirmed blood type, the five reactive markers and, for whole blood, "keep whole" or "separate into red cells + plasma + platelets".
- **InventoryService::recordScreening()** does everything in one transaction with the donation row locked. If the screening passes, the donation is approved, the donor's blood type is set and units are created (unit number `BU-2026-000123`, expiry = collection time + shelf life from config). If it fails, the donation is rejected, no units are created and the donor is deferred for 365 days with reason "Screening".
- **Inventory** (`inventory.view` / `inventory.manage`): a units list with filters (blood type, component, status, expiring within N days), unit number search and an "Expires soon" badge. The unit page shows the donation, the donor code only, a status history and the storage location (editable), and has a discard dialog that needs a reason. The stock summary shows blood type × component available counts, with low-stock cells marked by an icon, the text "(low)" and a background colour.
- `php artisan bloodbank:expire-units` marks available/reserved units past expiry as expired and prints the count. It is scheduled daily at 00:10.
- **Donation pages**: a staff list (`donations.view-all`) with status, type, date-range and donor filters, plus a detail page with vitals, screening and units. "My donations" for donors (`donations.view-own`) shows date, type, volume, a donor-friendly status ("Being tested", "Approved, thank you!", "Please contact the blood bank") and a thank-you note. It never loads the screening.

**Problems and solutions**
- A refused donation must not be saved, but the low-hemoglobin deferral must be. The deferral is saved first, and then `DonationRefusedException` is thrown outside any transaction. The controller catches it and shows the reasons.
- SPEC asks for a unit "status history", but there is no history table. The history is built from the unit's own dates (collected, added to stock, issued, discarded, expired). This was enough without a new table.
- A shell heredoc with apostrophes failed again. The controllers were written with the editor instead.
- Live check on MySQL: screening a whole-blood donation with "separate" created three units with expiry dates of +42, +365 and +5 days.

**Tests** (192 in total, 32 new, in `tests/Feature/Donations`)
- `RecordDonationTest` (10): 403 for donors, donor search, walk-in recorded with default volume and today's weight, appointment completed, pending/other donor's appointment refused, low hemoglobin refused and deferred 30 days, reasons shown, not-eligible refusal without deferral, vitals validation, list filters.
- `ScreeningTest` (9): waiting list, whole blood kept whole gives 1 unit expiring in 35 days, separation gives 3 units with 42/365/5 days, plasma/platelets give one unit, failed gives no units with a rejected donation and a 365-day deferral, no double screening, validation, 403s, separation only offered for whole blood.
- `InventoryTest` (9): 403s, filters and search, unit page without donor personal data, discard, discard validation and final units, storage location, stock summary counts and low flags, expire command, schedule.
- `MyDonationsTest` (4): own donations only, no screening details, 403 on the staff page, staff can't open "My donations".

**AI use**
- Claude Code built this phase from `docs/PHASES.md` in autopilot mode, smoke-tested every page over HTTP and screened one donation live on MySQL.

---

## 2026-12-02: Phase 6, hospital blood requests and notifications
**Done**
- `BloodRequestService` with `create`, `approve`, `reject` (with a reason), `cancel`, `preview` and `fulfil`, following SPEC §5:
  - **Fulfilment**: available, unexpired units of the same component whose type is compatible with the patient's type (compatibility table, matching component group). Exact type first, then earliest expiry. It runs in a transaction that locks the request and the chosen units (`lockForUpdate`). Units become `issued` with `blood_request_id` and `issued_at`. The request becomes `fulfilled` or `partially_fulfilled`, and a partial request can be fulfilled again later.
  - **Emergency**: a pending emergency request can be fulfilled straight away. The approval is recorded with the technician, the time and a note.
  - **Cancel**: only pending or approved requests.
- **Screens**: request list with status, urgency, hospital and blood type filters (open and most urgent first), urgency and status badges, and "x of y units issued"; create form with a generated `RQ-2026-00031` code; request page with a progress bar, details and issued units; approve/reject (reject asks for a reason in a dialog), "Issue units" opens a preview of the exact units and asks to confirm, and cancel. `BloodRequestPolicy` combines the permission with the status, so buttons only show when they can work.
- **Printable issue slip** using a new `layouts/print` (no navbar or sidebar, a Print button hidden when printing) and `@media print` rules, with signature lines.
- **Database notifications** (notifications table): appointment confirmed/cancelled by staff (also when a blood drive is cancelled), donation approved after screening, new emergency request (to every active user with `requests.fulfil`), and the daily low-stock summary (to admins). Only a translation key and parameters are stored, so the message is translated when shown. Bell icon with an unread badge and screen-reader text in the navbar (a view composer gives the count, so the layout has no query), notifications page, "open" marks one as read, and "mark all as read".
- `php artisan bloodbank:low-stock-alert`, scheduled daily at 08:00. It sends nothing when no stock is low.

**Problems and solutions**
- The notifications page itself needed the unread count, but the view composer was only registered for the layout. It is now registered for both views.
- Checking the schedule through `schedule:list` output was fragile. A new `assertScheduled()` helper in `tests/TestCase.php` reads the scheduled events directly.
- A test looked for the word "Approve" to check the button was hidden, but "Approved by" also contains it. The test now looks for the approve URL instead.
- Live check on MySQL: an approved O+ request for 3 red-cell units got the only compatible unit and became partially fulfilled. The low-stock command notified the admin.

**Tests** (222 in total, 30 new, in `tests/Feature/Requests`)
- `BloodRequestFulfilmentTest` (10): exact type then earliest expiry, incompatible/other component/expired/reserved never issued, plasma compatibility table, partial then completed, two fulfilments never share a unit, pending normal request can't be fulfilled, emergency auto-approval recorded, fulfilled can't be cancelled or fulfilled again, preview changes nothing, issue slip.
- `BloodRequestManagementTest` (9): donor 403 on all 10 routes, technician can't approve/reject, generated code, validation (inactive hospital, units, urgency, past date), approve, reject with reason, cancel pending/approved, list filters, progress shown.
- `NotificationsTest` (11): confirm/cancel → donor, drive cancellation → donor, screening passed → donor (not when failed), emergency → admin + technician but not donor, normal request sends nothing, low-stock → admins only, nothing when stock is fine, schedule 08:00, bell count and translated text, open/mark all as read, can't open someone else's notification (404).

**AI use**
- Claude Code built this phase from `docs/PHASES.md` in autopilot mode and checked fulfilment and the low-stock alert live on MySQL.

## 2026-12-02: Phase 7, dashboards and reports
**Done**
- `DashboardService` with `admin()`, `technician()` and `donor(Donor, EligibilityService)`. Each returns plain arrays (cards, charts, tables), so the API phase can return the same data as JSON. A chart is `{type, labels, datasets, stacked, summary}`. The chart queries are cached for 60 seconds per language.
  - **Admin**:
    - 5 cards: donors, donations this month, available units, pending requests, units expiring in 7 days.
    - 4 charts: stock by blood type (bar stacked by component), donations per month for 12 months (line), requests by status (doughnut), donors by blood type (pie).
    - Tables: the latest 5 requests and low-stock alerts.
  - **Technician**: today's appointments (with "Record donation"), donations waiting for screening, units expiring in 7 days, approved/partial/emergency requests waiting for units, and the stock chart.
  - **Donor**: eligibility card (yes/no, reasons, next date), total donations, next appointment, upcoming blood drives, own donations per year (bar). Only the donor's own data is queried.
- `DashboardController` picks the dashboard by permission. It only calls the service; the views only display.
- `<x-chart>` component + `resources/js/charts.js`:
  - The data is printed as JSON in the page.
  - The canvas has `role="img"` with an `aria-label` summary.
  - A "View as table" toggle (`aria-expanded`, `aria-controls`) shows the same numbers in a captioned table.
  - Colours use a fixed colour-blind-checked order. Charts with several series have a legend, and the axes are mirrored in RTL.
- Low-stock banner on the admin and technician dashboards (icon + text, not just colour).
- `ReportService` with four tables for a date range:
  - donations by blood type × donation type;
  - units collected/issued/expired/discarded, with wastage %;
  - request fulfilment rate and average hours, by urgency;
  - the top 10 donors.

  Every table has the same shape (`columns`, `rows`, `footer`), so the page and the CSV use identical numbers.
- Reports page (`reports.view`):
  - A validated date range (default: the last 30 days).
  - A CSV per table (`reports.export`, UTF-8 with BOM).
  - A print layout: navbar, sidebar, filters and buttons are hidden, and the period is printed.

**Problems and solutions**
- `having('approved_count', ...)` without `GROUP BY` fails on SQLite (tests). Top donors uses `whereHas` with the same conditions instead.
- Chart labels are translated, so one cached copy per locale is stored (the cache key includes the locale).
- A test counted donors without expecting the factories to create extra donors for the donations. It now compares with `Donor::count()`.
- Live check on MySQL: every role got the right status codes (donor 403 on reports, technician 403 on CSV), and the units CSV totals add up (101 collected, 39.6 % wastage on the demo data).

**Tests** (238 in total, 16 new, in `tests/Feature/Dashboards`)
- `DashboardTest` (6):
  - Guests are redirected to login.
  - Admin: cards, four charts and tables.
  - The stock chart is stacked by component.
  - Technician lists: today only; pending emergency requests included, normal pending excluded.
  - A donor sees only their own data.
  - A chart's summary and table show the same numbers.
- `ReportTest` (10):
  - Each table is checked against a small known dataset with records just outside the range: donations, units + wastage, fulfilment rate + average hours, top donors (approved only).
  - Default range of 30 days, and date validation.
  - CSV download and content, and quoting of values with commas.
  - Technicians get 403 on export; donors get 403 on both pages; an unknown table gives 404.

**AI use**
- Claude Code built this phase from `docs/PHASES.md` in autopilot mode and checked the pages and CSV export live on MySQL.

## 2026-12-02: Phase 8, Arabic, RTL and accessibility
**Done**
- **Choosing the language**:
  - `SetLocale` middleware (web group): session → user's saved `locale` → default `en`. Carbon follows the same locale, so chart month names are translated.
  - `LocaleController` + `SwitchLocaleRequest`: a POST to `/locale` (guests too) saves the choice in the session and, when logged in, on the user. The page then reloads.
  - The language switcher in the app and guest navbars is a list of small forms. The active language is marked, and each option has its own `lang` attribute.
- **Arabic**:
  - Every file in `lang/ar` was translated: interface, enum labels, notifications, flash messages, the full `validation.php`, pagination and passwords.
  - New `lang/en.json` / `lang/ar.json` for framework texts (pagination summary, password-reset email).
  - Arabic pages use `<html lang="ar" dir="rtl">` and the RTL Bootstrap build.
- **RTL fixes**:
  - Direction icons are mirrored (`bi-flip-rtl`).
  - Blood type codes are wrapped in `<bdi>` (and `&lrm;` in select options), because the browser otherwise shows "A+" as "+A".
  - The chart canvas keeps `dir="ltr"` while the axes are mirrored.
- **Accessibility menu**:
  - "Larger text" and "High contrast" switches, saved in `localStorage`.
  - They are applied as classes on `<html>` by a small inline script in `<head>`, so there is no flash.
  - CSS for both modes is in `theme.css`.
- **Navbar**:
  - Order per SPEC §9: app name, language, accessibility, notifications, user.
  - All dropdown toggles are now `<button>` elements.
  - On phones the app name collapses to its icon (still read by screen readers).
- **Accessibility audit** of every page, written up in `docs/A11Y_CHECKLIST.md`. The base components already met most rules (labels, `aria-describedby`/`aria-invalid`, captions, `th scope`, colour + icon + text badges, labelled modals, skip link). Fixes:
  - the stat-card icon now has `aria-hidden`;
  - the donor's cancel button names the date in hidden text;
  - the guest layout gained a labelled nav with both menus;
  - bigger tap targets on phones;
  - request codes no longer wrap.
- **Mobile**: checked at 375px. The sidebar is an offcanvas, tables scroll sideways, and form columns stack.

**Problems and solutions**
- The first Blade scan for hard-coded English flagged hundreds of false positives. Its tag regex stopped at the `>` of `->` inside attributes, and bound attributes like `:placeholder="__(...)"` were counted. It now skips quoted attribute values and bound attributes. A planted test file proved it still catches real English text and labels.
- Screenshots (headless Chrome) of the Arabic dashboard showed blood types as "+A". This is the Unicode bidi algorithm: the "+" at the end takes the RTL direction. Fixed with `<bdi>`.
- Headless Chrome on Windows won't open a window narrower than about 500px, so a "375px" screenshot looked like overflow. Loading the page in a 375px-wide iframe gave the real phone layout, which fits.
- The `attributes => []` entry of `validation.php` broke the "is it translated" test (an array, not a string). The test now skips non-string values.

**Tests** (253 in total, 15 new)
- `LocalizationTest` (11):
  - English/LTR is the default; a guest can switch to Arabic (RTL CSS loaded); a logged-in switch is saved on the user; the saved language is used in a new session; the session choice wins; an unknown language is rejected.
  - Enum labels, validation and Carbon follow the language; the navbar order.
  - en and ar have identical keys (PHP + JSON); no Arabic value is left in English; no hard-coded English in Blade.
- `AccessibilityTest` (4): captions and `th scope` everywhere, a label for every field, `aria-hidden` on icons and alt text on images, and both menus on guest pages.

**AI use**
- Claude Code built this phase from `docs/PHASES.md` in autopilot mode, wrote the Arabic translations, and checked RTL and the 375px layout with headless-Chrome screenshots. A native speaker should still proofread the Arabic (see Human checks).

## 2026-12-02: Phase 9, REST API
**Done**
- **Routes** (`routes/api.php`): everything from the SPEC §6 table under `/api/v1`, plus `GET /hospitals`.
  - Each route has the same `can:` permission as the web.
  - Controllers in `app/Http/Controllers/Api/V1` reuse the web Form Requests (`DonorRequest`, `RecordDonationRequest`, `ScreeningRequest`, `BloodRequestRequest`, `RejectRequestRequest`, `BookAppointmentRequest`), the Policies and the services.
  - New small requests only for API input: `LoginRequest`, `UpdateAppointmentStatusRequest` and the list filters (`ListDonorsRequest`, `ListAppointmentsRequest`, `ListBloodUnitsRequest`).
- **API Resources** (`app/Http/Resources`): one per model.
  - A base `ApiResource` sends enums as `{value, label}` (label translated) and dates as ISO 8601.
  - `DonationResource` shows vitals, screening and units only to users with `donations.view-all`.
- **Auth**:
  - `ApiTokenService` does the login (wrong password or inactive user → 422) and turns a plain token into a user. SOAP and MCP will use that later.
  - Login, logout (revokes the current token) and `/auth/me` with roles, permissions and the donor profile.
  - Tokens of deactivated users are refused by Sanctum.
- **Errors**: in `bootstrap/app.php`, every `api/*` error is `{message, errors}` with 401, 403, 404, 405, 422 or 429 and a translated message.
- **Language**: `SetApiLocale` middleware reads `Accept-Language`, so `ar` gives Arabic messages, validation errors and enum labels. The JSON lang files gained the "(and N more errors)" texts.
- **Rate limits** in `AppServiceProvider`: `api` 60/min per token, `api-login` 5/min per e-mail + IP.
- **API tokens on the profile page**: create a named token (shown once), see the last-used time, revoke with a confirm dialog.
- **Small refactors so a rule lives in one place**:
  - `DashboardService::forUser()` picks the dashboard by permission for both web and API.
  - `BloodRequestService::fulfil()` returns the issued units, so the API can return their numbers.
- **Docs**:
  - `docs/API.md`: auth flow, error table and every endpoint with permission, parameters, a curl example and a response. The samples come from the seeded data.
  - `docs/postman/BloodBank.postman_collection.json`: `base_url`, `token` and `locale` variables; the Login test script saves the token.

**Problems and solutions**
- `fulfil()` returned only a count, but SPEC says the fulfil endpoint "returns the issued units". It now returns the units. The web controller and the fulfilment tests count them.
- The "which dashboard?" rule was in the web controller. The API needs the same choice, so it moved into `DashboardService`.
- Shell heredocs with apostrophes break in this Windows shell, so the PHP files were written with the editor tool and a Python script wrote the JSON files. Pint fixed the Windows line endings that Python had written.
- Approving an already rejected request gave 403, not the 422 the test expected: the policy checks the status. The test now expects 403, matching the web.

**Tests** (292 in total, 39 new)
- `Api/AuthApiTest` (9):
  - login, wrong password and inactive users, `/me` without secrets, logout revoking only the current token;
  - the JSON error shape for 401/403/404/422, an inactive user's token, Arabic messages and labels;
  - login limit (429 after 5) and the 60/min limit.
- `Api/MyAccountApiTest` (7): eligibility, a recent donation blocking with the right date, staff 403, own donations only and without lab data, book/list/cancel, 422s, can't cancel another donor's appointment.
- `Api/DonorApiTest` (4): filters, register and update, eligibility in the detail, 401/403.
- `Api/StaffWorkflowApiTest` (7): appointments filter and confirm, a service rule as 422, donor 403s, record + screening creating 3 units, a refused donation, stock summary and unit filters, vitals for staff.
- `Api/BloodRequestApiTest` (8):
  - create/list/show, approve/reject permissions, fulfil returning the units and 422 when none are left, donor 403s;
  - blood type compatibility, upcoming drives, hospitals, the dashboard type per role.
- `ApiTokenPageTest` (4): create (shown once, then works on the API), name required, revoke own but not others' (404), guests redirected.

**AI use**
- Claude Code built this phase from `docs/PHASES.md` in autopilot mode. The API was also tried live on http://bloodbank.test with curl after `migrate:fresh --seed`, in English and Arabic.

## 2026-12-02: Phase 10, SOAP service (blocked)
- Not built. The PHP `soap` extension is not loaded in Laragon: `php -r 'new SoapServer(null, ["uri" => "x"]);'` fails with `Class "SoapServer" not found`.
- Enabling it means editing Laragon's `php.ini`, which is outside the project folder, so the autopilot left it alone and moved on (as `docs/PHASES.md` says).
- To continue: Laragon → Menu → PHP → Extensions → soap, then run Phase 10 again. Details are under **Blocked** in `docs/AUTOPILOT_REPORT.md`.

## 2026-12-02: Phase 11, desktop client
**Done**
- A separate Python 3 app in `clients/desktop`, using Tkinter (ttk) and `requests`. It only uses the REST API, like a third-party app.
- `api_client.py` holds every HTTP call.
  - It sends the bearer token and `Accept-Language`.
  - It turns answers into errors: `NetworkError`, `AuthenticationError` (401, also clears the session), `ForbiddenError` (403), `ValidationError` (422 with field errors), `ApiError`.
- `app.py` is the entry point.
  - One window shows one screen at a time.
  - `call_api()` wraps every call: a 401 returns to the login screen with a message, and the other errors show a dialog.
- Screens, one module each in `screens/`:
  - login and settings (base URL, language);
  - a home menu built from the user's permissions;
  - my eligibility (reasons and next date, ✔/✖ with text);
  - my appointments: list, book with date and time dropdowns and the drive list, cancel the selected one;
  - my donation history;
  - stock summary: blood type × component, low cells marked "⚠ LOW", low rows tinted;
  - hospital requests: status filter, and fulfil the selected request, which shows the issued unit numbers.
- `texts.py` has the app's own texts in English and Arabic. `settings.py` saves the URL and language in `settings.json` (next to the .exe when built with PyInstaller).
- `README.md`: install, run, the error table, the file structure, tests and how to build an .exe.

**Problems and solutions**
- A virtual environment made from Laragon's Python couldn't find Tcl/Tk (`Can't find a usable init.tcl`). Setting `TCL_LIBRARY`/`TK_LIBRARY` to Laragon's `tcl` folder fixes it; the README explains this.
- The stock table's columns are component values from the API, not text keys, and the table helper crashed with a `KeyError`. `make_table()` now accepts ready-made headings.
- A 401 while a screen was still loading did show the login screen, but then the new screen replaced it. `App.show()` now keeps the login screen if a screen navigated away while building.
- Running the live check several times hit the API's login limit (5 per minute): the app showed "Too many requests…" in a dialog, as intended. The run continued after a minute.

**Tests**
- `clients/desktop/tests/test_api_client.py` (6, Python unittest, fake HTTP): token and language headers, 401 clearing the session, 403 and 422 errors with field details, network errors, logout, request filters and the fulfil URL.
- A script also drove every screen against the live API, in English and Arabic.
- PHP tests unchanged: 292 passing.

**AI use**
- Claude Code wrote the client from `docs/PHASES.md` in autopilot mode and tested it with scripts; nobody has clicked through it yet (see Human checks).

## 2026-12-02: Phase 12, MCP server
**Done**
- Installed `laravel/mcp` and published `routes/ai.php`.
- `app/Mcp/Servers/BloodBankServer.php`: name, version, instructions for the AI, 12 tools, 2 resources and 1 prompt.
- `LocalBloodBankServer` for Claude Desktop: logs in from `BLOODBANK_MCP_TOKEN` and refuses to start without a valid token.
- Tools in `app/Mcp/Tools`, all extending `BloodBankTool` (permission check in `shouldRegister` and again in `handle`, text + structured content):
  get-dashboard-summary, get-blood-stock, find-compatible-units, list-blood-requests, create-blood-request, fulfil-blood-request, check-donor-eligibility, my-donation-history, my-appointments, book-appointment, cancel-appointment, list-blood-drives. Read-only tools have the `IsReadOnly` annotation.
- Resources `bloodbank://compatibility` (from the compatibility table) and `bloodbank://rules` (from `config/bloodbank.php`); prompt `weekly-stock-report`.
- `BloodRequestService::compatibleUnits()` and a shared private `unitsFor()` query, so the tool and `fulfil()` choose the same units.
- `docs/MCP.md`: what MCP is, the tool list, setup for Claude Code, Claude Desktop and the MCP Inspector, and five demo questions.

**Problems and solutions**
- The local server has no HTTP request, so `auth:sanctum` can't be used. Laravel MCP calls a `boot()` hook when the server starts; the subclass resolves the token there with the same `ApiTokenService::userForToken()` as the API and sets the user.
- `env()` outside config files returns null once the config is cached, so the `.env` fallback goes through `config('bloodbank.mcp_token')`.
- An AI does not know database ids, so tools take codes and convert them, then reuse the web Form Requests' rules for the rest.

**Tests**
- `tests/Feature/McpServerTest.php` (11 tests): tools per role, stock, find + fulfil with unit numbers and a refused second fulfilment, donor blocked from staff tools, create-request validation, eligibility for self/others/invalid date, book/list/cancel (and another donor's id refused), resources and prompt, 401 on the web route without a token, local server refusing a bad token.
- Live: `tools/call get-blood-stock` with curl and a bearer token; `mcp:start bloodbank` over stdin listed the technician's tools, and stopped with an error without a token.
- 303 tests passing.

**AI use**
- Claude Code built the server in autopilot mode after reading the laravel/mcp source and docs. It has not been tried from a real Claude client yet (see Human checks).

## 2026-12-02: Phase 13, Telegram bot
**Done**
- `TELEGRAM_BOT_TOKEN` in `.env.example` and `config/services.php` (`services.telegram`).
- `TelegramService`: `sendMessage` (HTML mode; failures are logged and return false) and `getUpdates` (long polling) with Laravel's HTTP client.
- `TelegramLinkService`: one-time codes in the cache for 10 minutes, `link`, `unlink`, `userForChat` (active users only).
- `TelegramBotService`: parses a message and runs the command. Each command checks permissions like the web (`inventory.view`, `requests.view`, `drives.view`, `appointments.book-own` + the donor portal policy, `cancelOwn`), calls our services and replies in the user's language.
  - Everyone: /start, /help, /link, /unlink, /lang en|ar. Unlinked chats only get /start, /help, /link.
  - Donors: /eligibility, /appointments, /drives, /book, /cancel.
  - Staff: /stock [type], /requests [status], /expiring.
  - Unknown commands get the help text.
- `php artisan telegram:poll` (`--once`, `--timeout`): the polling loop, the offset kept in the cache, and errors reported without stopping the bot.
- `TelegramChannel` notification channel: every SPEC §5 notification also goes to linked users, in their language with a link.
- New `AppointmentReminder` notification and `bloodbank:appointment-reminders`, scheduled daily at 18:00.
- Profile page section "Telegram": Connect (shows `/link CODE`), linked state, Disconnect with a confirm dialog, and a "not set up" text without a token.
- `lang/{en,ar}/telegram.php` and the new keys in `notifications.php`. README section "Telegram bot".

**Problems and solutions**
- Windows PHP has no pcntl, so Ctrl+C can't be caught there. `trap()` is used where signals exist. The offset is saved before each message is handled, so stopping at any moment is safe.
- In the tests, a second `Http::fake` did not replace the one from `setUp()` (the first matching stub wins). The fake became one closure that returns the test's `$updates` for `getUpdates`.
- A command from an unlinked chat must not leak data, so the check "linked?" comes before any command except /start, /help and /link.

**Tests**
- `tests/Feature/TelegramBotTest.php` (16 tests, all with `Http::fake`):
  - Linking: code from the profile page, wrong, expired and reused codes, unlink from the bot and from the page, guest redirected.
  - Donor commands: eligible, not eligible with the next date, book/list/cancel, another donor's appointment refused.
  - Staff commands: stock, expiring and requests, with invalid arguments.
  - Refusals both ways, deactivated user, language and /lang.
  - Notifications: sent to linked chats only, nothing without a token.
  - telegram:poll: answers an update and saves the offset; refuses without a token.
  - Reminders: tomorrow's open appointments only, plus the 18:00 schedule.
- 319 tests passing.

**AI use**
- Claude Code wrote the bot in autopilot mode. It was not tried with a real Telegram bot (no token here), see Human checks.

## 2026-12-02: Phase 14, automation, cleanup and final docs
**Done**
- **Code review pass** over the whole app:
  - Searched for debug calls (`dd`, `dump`, `var_dump`, `console.log`) and commented-out code: none.
  - Searched for role-name checks: none. `RoleRequest`'s `hasRole()` is the "don't lock yourself out" rule, not authorization.
  - Searched for queries in views: none. The `->count()` calls in the request views are on loaded collections.
  - Listed every route without `can:` middleware and checked each one: all are authorized in the controller or Form Request, or are public on purpose (login, locale switch, own notifications).
  - Fat controllers: none (the largest is 163 lines and only calls services).
  - Changed: `BloodDrive::placesLeft()` replaces the same formula in the donor booking page, the API resource, the dashboard, the MCP tool and the Telegram bot.
- `php artisan rbac:matrix` (`app/Console/Commands/RbacMatrix.php`): the role × permission table from the database as Markdown. `docs/RBAC.md` contains the matrix and explains the four layers of authorization, the ownership rules and the other channels.
- Seeder check against SPEC §8 on MySQL:
  - 8 blood types, 4 technicians, 42 donors, 10 hospitals, 8 drives, 60 appointments, 50 donations, 101 units, 30 requests.
  - donor@ is eligible (3 approved donations, 1 confirmed upcoming appointment); donor2@ is not (donated 20 days ago).
  - 9 units expire within 7 days and 35 are expired; AB- is low.
  - Requests in every status, 10 emergencies; donations over 13 months.
- `.github/workflows/ci.yml`: Laravel job (PHP 8.3, composer, `npm ci`, build, `pint --test`, `php artisan test` on SQLite in memory) and a Python job for the desktop client's tests.
- `phpunit.xml`: `TELEGRAM_BOT_TOKEN` and `BLOODBANK_MCP_TOKEN` are blank in tests.
- `docs/AUTOMATION.md`: scheduled tasks, automatic status changes, CI, and the Claude Code workflow.
- `README.md` rewritten: what the project is, features per role, Laragon setup, test accounts, scheduler, API, desktop app, MCP, Telegram, structure, docs.
- `docs/REQUIREMENTS_CHECKLIST.md`: every SPEC requirement with its status and where it is implemented and tested.

**Problems and solutions**
- The route list in JSON shows `can:` as `Illuminate\Auth\Middleware\Authorize:...`, so the first filter listed every route. Matching both forms gave the real list of 13 routes to check by hand.
- There is no separate brief file in the repository; the SPEC was written from it, so the checklist follows the SPEC sections.
- The desktop tests need `requests`, which is only in the app's own `.venv`. CI installs it from `requirements.txt`.

**Tests**
- New: `RolesAndPermissionsTest::test_rbac_matrix_prints_the_roles_and_permissions_from_the_database` (includes a role created at runtime).
- 320 PHP tests and 6 Python tests passing; `npm run build`, `pint` and `migrate:fresh --seed` pass.

**AI use**
- Claude Code did the review, wrote the command, the CI workflow and the documents in autopilot mode, and checked the facts in the documents against the code and the database.

## 2026-12-02: Phase 10, SOAP service and web services demo
Done after Phase 14: the phase was blocked until PHP's `soap` extension was enabled in Laragon.

**Done**
- `resources/soap/bloodbank.wsdl`: hand-written SOAP 1.1 document/literal WSDL (namespace `urn:bloodbank`) with the enum types, the `AuthHeader` header, the request/response elements of the four operations, a binding that puts the AuthHeader on every input, and the service address as a placeholder. `App\Soap\Wsdl` fills in `APP_URL/soap/bloodbank` and keeps a rendered copy for SoapServer and SoapClient.
- `GET /soap/bloodbank?wsdl` and `POST /soap/bloodbank` (`SoapController`): runs PHP's `SoapServer` with `App\Soap\BloodBankSoapHandler` and returns faults with HTTP 500. The route is outside the login group, excluded from CSRF, uses `Accept-Language` (`SetApiLocale`) and `throttle:api`.
- `BloodBankSoapHandler`: `AuthHeader()` resolves the Sanctum token with `ApiTokenService::userForToken()`. `GetBloodStock`, `CheckDonorEligibility`, `GetRequestStatus` and `CreateBloodRequest` check the policy, call `InventoryService`, `EligibilityService` and `BloodRequestService` (create reuses `BloodRequestRequest`'s rules), and throw SoapFaults `Client.Authentication`, `Client.Forbidden`, `Client.NotFound`, `Client.Validation` or `Server`.
- `InventoryService::stockWithExpiry()`: available units and units expiring within 7 days per blood type × component.
- `App\Soap\BloodBankSoapClient`: SoapClient with trace on, the AuthHeader and Accept-Language.
- `php artisan soap:demo`: calls all four operations as `tech@bloodbank.test` and prints the request and response envelopes, then one call without a token to show a fault.
- Web Services Demo page (`/webservices-demo`, `webservices.demo`, sidebar *Blood bank*): one tab per operation, REST and SOAP panels side by side, each sends a real HTTP call to `APP_URL` with a temporary token (deleted afterwards, masked when shown) and shows the raw request, raw response (pretty-printed, syntax-highlighted), status and time. "Send without a token" shows 401 vs `Client.Authentication`. A REST vs SOAP comparison table (contract, format, transport, authentication, errors, tooling, typical use). Works without JavaScript; `resources/js/code-highlight.js` only colours the code. English and Arabic (`lang/*/webservices.php`).
- Docs: SOAP section in `docs/API.md` (WSDL URL, fault codes, one sample envelope per operation, "SOAP in simple words"), README, requirements checklist, autopilot report.

**Problems and solutions**
- A first experiment showed how PHP's SoapServer works in document/literal style: the handler method gets one object with the request element's children and returns an array shaped like the response element; a method named `AuthHeader` is called automatically for the header.
- The same experiment showed that a fault code like `Client.NotFound` is sent without a namespace, while SOAP 1.1 expects a qualified name. Passing `[envelope namespace, code]` to `SoapFault` gives `SOAP-ENV:Client.NotFound`.
- A normal PHP exception thrown inside a handler escapes `SoapServer::handle()` instead of becoming a fault. The handler's `run()` now converts every exception (authorization, validation, anything else) into a SoapFault, and logs unexpected ones.
- `SoapClient::__setLocation()` without an argument *clears* the address instead of returning it; the demo service takes the address from `Wsdl::address()`.
- The command line PHP had `soap`, but the first `soap:demo` run against Apache failed with `Class "SoapServer" not found` in the log: Apache had been running since before the extension was enabled and only reads `php.ini` at start. Both use the same `php.ini`; restarting Apache in Laragon fixed it.
- The project's own localization tests caught two things: the Arabic panel titles were identical to the English ones, and an endpoint string was hard-coded in the view. The titles are translated now, and the controller builds the endpoint lines.
- After the push, GitHub's Laravel CI job failed at `npm ci`: "Missing: react@19.3.1 from lock file" (it had failed the same way since Phase 14; the Python job doesn't use npm). Cause: the Laravel skeleton's optional dependency `@laravel/multiplex`, a terminal UI for `composer run dev` that only installs on macOS/Linux and depends on React. The lock file was made on Windows, where npm skipped the package and also left its dependencies out of the lock; Linux runners then want it and find React missing. We never use it (Laragon serves the app), so it was removed with `npm uninstall` (approved). The lock no longer has React, still has the Linux binaries Vite needs, and is the same on every OS. The CI also installs the `soap` extension now.
- The demo page's tests can't call Apache. A test-only `InProcessSoapClient` overrides `__doRequest()` to hand the envelope to SoapServer in the same process, so the real client, WSDL, handler and services still run. REST calls use `Http::fake()`.

**Tests**
- `tests/Feature/Soap/SoapWsdlTest.php` (3): the file parses, the served WSDL has the APP_URL address, the four operations and the AuthHeader, and PHP's SoapClient reads it.
- `tests/Feature/Soap/SoapServiceTest.php` (9): real envelopes posted to the endpoint; each operation, missing/bad/inactive token, a donor gets `Client.Forbidden` everywhere, unknown codes, validation with the web form's rules, Arabic faults.
- `tests/Feature/Soap/WebServicesDemoTest.php` (7): admin and technician see the page; donor 403 and guest redirect; REST call with a temporary, masked and deleted token; REST without a token; SOAP call with envelopes; SOAP fault without a token; unknown operation or panel refused.
- `tests/Feature/Soap/SoapDemoCommandTest.php` (2): all operations and the fault are printed; missing demo user.
- 341 PHP tests passing; `npm run build`, `pint` and `migrate:fresh --seed` pass.

**AI use**
- Claude Code wrote the plan (approved before building), checked PHP's SoapServer behaviour with a small experiment before writing the handler, and wrote the code, tests and documents.

## 2026-12-02: Fixes from manual testing (timezone, stateless SOAP, demo tokens, error pages, dashboard polish)

**Done**
- **Timezone**: `config/app.php` reads `APP_TIMEZONE` (default `Asia/Riyadh`), also set in `.env` and `.env.example`. The date rules already used `now()`/`today()`, so they all follow the app timezone: booking only in the future, no-show only after the appointment time, unit expiry, "tomorrow" reminders, and the scheduler (00:10, 08:00 and 18:00 are now Riyadh times, checked with `schedule:list`). API, MCP and SOAP timestamps end in `+03:00`; `docs/API.md` examples updated.
- `AppointmentService::book()` converts the time to the app timezone first. Before, an API booking sent as `2026-12-05T07:00:00Z` was saved as 07:00 local time instead of 10:00.
- **Stateless SOAP**: the two SOAP routes moved from `routes/web.php` to `routes/soap.php`, loaded in `bootstrap/app.php` (`then:`) with only `SetApiLocale`, plus `throttle:api` on the POST. No `web` group means no session, no cookies (`XSRF-TOKEN`, session) and no CSRF check, so the `soap/*` CSRF exception was removed.
- **Demo tokens**: checked first. `WebServicesDemoService` already deleted each temporary token in a `finally` block, and the database had 0 tokens; the ids keep going up only because MySQL never reuses an auto-increment id. Hardened anyway: each demo token now expires after one minute (`ApiTokenService::create()` takes an optional expiry), so a crash between create and delete can't leave a usable token. `ApiTokenService::userForToken()` (SOAP, MCP) now refuses tokens whose `expires_at` has passed, like Sanctum's guard already did for the API.
- **Error pages**: `resources/views/errors/{403,404,419,429,500}.blade.php` extend `errors/layout.blade.php` (icon, "Error 404", translated title and message, "Back to dashboard" button). A view composer in `AppServiceProvider` picks the app layout for a logged-in user and the guest layout otherwise. 500 always uses the guest layout, which runs no queries, so the page still works when the database is the problem. Translations in `lang/{en,ar}/errors.php`.
- A fallback route (`Route::any('{path}')->fallback()`, any method, not `/api/...`) sends unknown URLs through the `web` middleware, so their 404 page knows the user and the language. Unknown `/api/...` URLs still get the JSON 404 without a session.
- **Donor dashboard**: the middle card now has a heading, "Total donations", like the other cards, plus a "See my donations" link.
- **Upcoming drives**: the "Winter blood drive" listed on 2026-12-01 had not ended: it runs 2026-12-01 09:00 to 2026-12-06 17:00. The list only showed the start date, so it looked out of date. The list now uses the `upcoming()` scope (end time strictly in the future), shows start → end, and marks drives in progress with an "Active now" badge (icon + text) via the new `BloodDrive::isInProgress()`. The admin drives list shows the same badge.
- README: clone URL is `https://github.com/BATMANK1/bloodbank`.

**Problems and solutions**
- The first fallback route used `Route::fallback()`, which only registers GET. A POST to an unknown URL then answered 405 instead of 404; an existing test caught it. `Route::any(...)->fallback()` fixes it. The `(?!api/)` pattern keeps API URLs out of the web group: otherwise an unknown API POST would hit the CSRF check and answer 419.
- The new demo-token test first combined two `Http::fake()` calls, and the first fake's closure still ran for the later "failed connection" call. One fake with an "offline" switch made the test clear.
- No existing test assumed UTC: the full suite passed under `Asia/Riyadh` without changes. The local database had been seeded in UTC, so `migrate:fresh --seed` rebuilt it in Riyadh time.

**Tests**
- `MyAccountApiTest::test_a_booking_sent_in_utc_is_stored_and_returned_in_riyadh_time`.
- `SoapServiceTest::test_the_service_is_stateless_and_sets_no_cookies` (answer, fault and WSDL have no `Set-Cookie`; checked that it fails when the `web` group is put back). The bad-token test also covers an expired token.
- `WebServicesDemoTest::test_several_sends_leave_no_demo_tokens_behind`: four REST/SOAP sends and one failed connection leave only the user's own token; each demo token expired within a minute.
- `ErrorPagesTest` (7): app layout when logged in and guest layout otherwise for 403/404/419/429; a real 403 and an unknown URL; Arabic; 500 uses the guest layout and hides the exception; unknown URL with POST is 404; unknown API URLs stay JSON 404 without cookies.
- `DashboardTest`: heading on the total donations card; ended drives hidden, running drive marked "Active now", future drive not marked. `BloodDriveManagementTest`: "Active now" only on the running drive.
- 354 PHP tests passing; `npm run build`, `pint` and `migrate:fresh --seed` pass. Checked against Apache: `soap:demo` works, the SOAP responses set no cookies, unknown URLs show the styled 404, 0 tokens left.

**AI use**
- Claude Code investigated each reported issue (two turned out to be working already: the token cleanup and the end-time filter), wrote the plan (approved before building), and wrote the code, tests and documentation updates.
