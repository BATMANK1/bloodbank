# Autopilot report

Run started 2026-12-02 for phases 1 to 4 of `docs/PHASES.md`.

Environment check: PHP 8.3.30, Composer 2.9.4, npm 11.6.1, MySQL 8.4.3 (database `bloodbank` as root) all OK. Extensions `intl` and `pdo_mysql` are loaded. **`soap` is NOT loaded** (only needed in Phase 10: Laragon → Menu → PHP → Extensions → soap).

## Status

| Phase | Status | Commit | Tests (total) |
|---|---|---|---|
| 1. Foundation, auth, RBAC | done | `8762f47` | 23 |
| 2. Database schema, models, seeders | done | see `git log` ("Phase 2: database schema, models, seeders") | 59 |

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

**Phase 2**
- Run `php artisan migrate:fresh --seed` and open the tables in HeidiSQL (Laragon → Database) to look at the data.
- Paste the Mermaid block of `docs/ERD.md` into https://mermaid.live (or view it on GitHub) and check the diagram renders.
- Read `docs/ERD.md` section 1 and confirm the added columns and on-delete rules.

## How to try it

| Feature | Account |
|---|---|
| Login, dashboard placeholder, profile | any of `admin@bloodbank.test`, `tech@bloodbank.test`, `donor@bloodbank.test`, `donor2@bloodbank.test` (password `password`) |
| Registration | log out, then "Register" on the login page |
