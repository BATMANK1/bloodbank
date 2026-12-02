# Autopilot report

Run started 2026-12-02 for phases 1 to 4 of `docs/PHASES.md`.

Environment check: PHP 8.3.30, Composer 2.9.4, npm 11.6.1, MySQL 8.4.3 (database `bloodbank` as root) all OK. Extensions `intl` and `pdo_mysql` are loaded. **`soap` is NOT loaded** (only needed in Phase 10: Laragon → Menu → PHP → Extensions → soap).

## Status

| Phase | Status | Commit | Tests (total) |
|---|---|---|---|
| 1. Foundation, auth, RBAC | done | see `git log` ("Phase 1: foundation, auth, RBAC") | 23 |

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

## Blocked

Nothing so far.

## Human checks

**Phase 1**
- Open http://bloodbank.test, log in with each test account (password `password`) and check you land on the dashboard with the right role text.
- Register a new account: it should be a donor.
- Set `is_active = 0` for a user in the database and check the login shows "This account has been deactivated".
- Narrow the browser below 992 px: the sidebar should become an offcanvas opened with the ☰ button. Tab through the page: the "Skip to main content" link appears first.
- Profile page: change name/phone and the password.
- Forgot password: the reset link is written to `storage/logs/laravel.log` (mail driver `log`).

## How to try it

| Feature | Account |
|---|---|
| Login, dashboard placeholder, profile | any of `admin@bloodbank.test`, `tech@bloodbank.test`, `donor@bloodbank.test`, `donor2@bloodbank.test` (password `password`) |
| Registration | log out, then "Register" on the login page |
