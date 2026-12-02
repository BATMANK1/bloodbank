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
