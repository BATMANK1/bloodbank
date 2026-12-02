# Autopilot report

Run started 2026-12-02 for phases 1 to 4 of `docs/PHASES.md`.

Environment check: PHP 8.3.30, Composer 2.9.4, npm 11.6.1, MySQL 8.4.3 (database `bloodbank` as root) all OK. Extensions `intl` and `pdo_mysql` are loaded. **`soap` is NOT loaded** (only needed in Phase 10: Laragon → Menu → PHP → Extensions → soap).

## Status

| Phase | Status | Commit | Tests (total) |
|---|---|---|---|
| 1. Foundation, auth, RBAC | done | `8762f47` | 23 |
| 2. Database schema, models, seeders | done | `df532ab` | 59 |
| 3. Admin area | done | `08b3a7f` | 101 |
| 4. Donors and appointments | done | see `git log` ("Phase 4: donors and appointments") | 160 |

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

## How to try it

| Feature | Account |
|---|---|
| Login, dashboard placeholder, profile | any of `admin@bloodbank.test`, `tech@bloodbank.test`, `donor@bloodbank.test`, `donor2@bloodbank.test` (password `password`) |
| Registration | log out, then "Register" on the login page |
| Users, Roles & permissions | `admin@bloodbank.test` |
| Hospitals (view only), blood drives (view), blood types | `tech@bloodbank.test` |
| Hospitals and blood drives (manage) | `admin@bloodbank.test` |
| Blood drives as a donor (no booking list) | `donor@bloodbank.test` |
| Donors list, walk-in registration, donor page, deferrals, appointments list | `tech@bloodbank.test` (delete donor: `admin@bloodbank.test`) |
| My eligibility, My appointments (book/cancel), My donor profile | `donor@bloodbank.test` or `donor2@bloodbank.test` |
