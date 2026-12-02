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
