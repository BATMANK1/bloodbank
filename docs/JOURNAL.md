# Development Journal: Blood Bank System

**Student:** (name, ID), working individually
**Repository:** (GitHub URL)

Each entry records the date, the phase, what was built, the problems and how they were solved, the tests added, and how AI was used. Newest entries go at the bottom.

---

## YYYY-MM-DD: Phase 0, project setup
**Done**
- Created the Laravel project in Laragon, the MySQL database `bloodbank` and the GitHub repository.
- Installed Claude Code and Laravel Boost. Added `CLAUDE.md` and `docs/SPEC.md`.

**Problems and solutions**
- (e.g. PHP version too old in Laragon, so I added PHP 8.4 and switched to it)

**Tests**
- (none yet)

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
