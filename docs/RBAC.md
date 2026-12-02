# Roles, permissions and authorization

The system uses **role-based access control (RBAC)** with `spatie/laravel-permission`. A user has one or more **roles**; a role has **permissions**. The code only ever checks **permissions**, never role names, so an admin can create a new role (for example "lab supervisor") on the *Roles & permissions* page and it works everywhere without code changes.

## The matrix

Generated from the database with:

```bash
php artisan rbac:matrix            # English descriptions
php artisan rbac:matrix --lang=ar  # Arabic descriptions
```

| Permission | Meaning | admin | technician | donor |
|---|---|:-:|:-:|:-:|
| `dashboard.view` | See own role's dashboard | ✓ | ✓ | ✓ |
| `users.manage` | Create, edit and deactivate staff and donor accounts | ✓ | | |
| `roles.manage` | Create roles and edit their permissions | ✓ | | |
| `hospitals.view` | List hospitals | ✓ | ✓ | |
| `hospitals.manage` | Create, edit and delete hospitals | ✓ | | |
| `drives.view` | See blood drives (campaigns) | ✓ | ✓ | ✓ |
| `drives.manage` | Create, edit and cancel blood drives | ✓ | | |
| `donors.view` | List and view any donor | ✓ | ✓ | |
| `donors.create` | Register a walk-in donor | ✓ | ✓ | |
| `donors.update` | Edit donor profile and set deferrals | ✓ | ✓ | |
| `donors.delete` | Soft-delete a donor | ✓ | | |
| `appointments.view-all` | See all appointments | ✓ | ✓ | |
| `appointments.manage` | Confirm, cancel and mark no-show | ✓ | ✓ | |
| `appointments.book-own` | Book and cancel own appointments | | | ✓ |
| `donations.view-all` | See all donations | ✓ | ✓ | |
| `donations.record` | Record a donation | ✓ | ✓ | |
| `donations.view-own` | See own donation history | | | ✓ |
| `screenings.record` | Enter lab screening results | ✓ | ✓ | |
| `inventory.view` | See blood units and stock | ✓ | ✓ | |
| `inventory.manage` | Discard units and edit storage location | ✓ | ✓ | |
| `requests.view` | See hospital blood requests | ✓ | ✓ | |
| `requests.create` | Create a hospital request | ✓ | ✓ | |
| `requests.approve` | Approve or reject a request | ✓ | | |
| `requests.fulfil` | Issue units to a request | ✓ | ✓ | |
| `reports.view` | Reports page | ✓ | ✓ | |
| `reports.export` | Export reports to CSV | ✓ | | |
| `webservices.demo` | REST vs SOAP demo page | ✓ | ✓ | |
| `profile.manage-own` | Edit own profile, password, API tokens, Telegram link | ✓ | ✓ | ✓ |

## Where the matrix comes from

- `config/permissions.php` is the single source of truth for the three built-in roles (SPEC §3). It also defines the default role for registration (`donor`) and the roles that can't be deleted.
- `database/seeders/RolesAndPermissionsSeeder.php` creates every permission and role from that file.
- Admins get their permissions from the matrix too. There is **no super-admin bypass** (no `Gate::before`), so the matrix above is exactly what each role can do.
- Admins can change the matrix at runtime on *Roles & permissions* (`app/Http/Controllers/Admin/RoleController.php`). `app/Http/Requests/Admin/RoleRequest.php` refuses to remove `roles.manage` from a role the admin has, so they can't lock themselves out. Permission descriptions come from `lang/{en,ar}/permissions.php`.

## How a request is checked (four layers)

1. **Authentication and active account**
   - Web pages need a login (`auth` middleware, Fortify).
   - `app/Http/Middleware/EnsureUserIsActive.php` logs out deactivated users (registered in `bootstrap/app.php`).
   - API, MCP and SOAP tokens are Sanctum tokens. `AppServiceProvider` only accepts tokens of active users, and `app/Services/ApiTokenService.php::userForToken()` does the same check for the local MCP server.

2. **Route middleware `can:`**: coarse checks on whole route groups.
   - Web routes: `routes/web.php`, for example `Route::middleware('can:inventory.view')->group(...)`.
   - REST API routes: `routes/api.php`.
   - A user without the permission gets **403**. The API returns JSON `{message, errors: {}}`, see `bootstrap/app.php`.

3. **Policies** (`app/Policies`): checks that depend on the record, called with `$this->authorize()` in controllers or in a Form Request's `authorize()`.

   | Policy | Abilities |
   |---|---|
   | `AppointmentPolicy` | viewAny, manage, book, **cancelOwn** |
   | `BloodDrivePolicy` | viewAny, view, create, update, cancel |
   | `BloodRequestPolicy` | viewAny, view, create, approve, **fulfil**, cancel |
   | `BloodUnitPolicy` | viewAny, view, update, discard |
   | `DonationPolicy` | viewAny, view, create, screen, viewOwn |
   | `DonorPolicy` | viewAny, view, create, update, defer, delete, **usePortal** |
   | `HospitalPolicy` | viewAny, view, create, update, delete |
   | `RolePolicy` | viewAny, create, update, delete (registered in `AppServiceProvider`) |
   | `UserPolicy` | viewAny, create, update, toggleActive, resetPassword |

   Each policy method checks a permission and, where needed, the state of the record. For example, `BloodRequestPolicy::fulfil` needs `requests.fulfil` **and** a request that may receive units (approved, partially fulfilled, or a pending emergency).

4. **Views**: `@can('...')` hides buttons and menu items the user can't use, for example in `resources/views/layouts/partials/sidebar.blade.php` and the action buttons on index and show pages. This is only for a clean interface; the server checks again in layers 2 and 3.

## Ownership rules (a donor only sees their own data)

- **Donor portal** (`/my/...`, `routes/web.php`): `DonorPolicy::usePortal` needs `profile.manage-own` and a donor profile. The controllers always load `$request->user()->donor`, never a donor id from the URL.
- **Cancelling an appointment**: `AppointmentPolicy::cancelOwn` checks `appointments.book-own` **and** that the appointment belongs to the logged-in donor. A guessed id from another donor gives 403. The same check is used by the web, the REST API, MCP (`cancel-appointment`) and Telegram (`/cancel`).
- **Donations**: donors only see their own (`donations.view-own`), without screening results. `app/Http/Resources/DonationResource.php` hides the lab data unless the user has `donations.view-all`.
- **API tokens, notifications, Telegram link**: always looked up through the logged-in user, e.g. `$request->user()->tokens()->findOrFail($id)` in `ApiTokenController`. Another user's id gives 404.

## The other channels use the same rules

| Channel | Where the check is |
|---|---|
| REST API | `routes/api.php` (`can:`) and the same policies in `app/Http/Controllers/Api/V1` |
| MCP server | `app/Mcp/Tools/BloodBankTool.php`: each tool names its permission. `shouldRegister()` hides the tool, and `handle()` checks it again. Policies are used for fulfil and cancel. |
| Telegram bot | `app/Services/TelegramBotService.php`: each command calls `$user->can(...)` with the same permissions and policies. Unlinked chats only get /start, /help and /link. |
| Desktop app | uses the REST API, so the API rules apply. The app only hides screens the user can't use. |

## How it is tested

Every feature test class includes the **403 cases** for roles that must not have access (CLAUDE.md rule), for example:

- `tests/Feature/Api/*Test.php`: a donor calling staff endpoints;
- `tests/Feature/McpServerTest.php`: the tools each role sees, and refused calls;
- `tests/Feature/TelegramBotTest.php`: refused commands;
- the admin and staff page tests: a technician or donor gets 403 on admin pages, and another donor's appointment gives 403.

`tests/Feature/RolesAndPermissionsTest.php` (Phase 1) checks that the seeded matrix matches `config/permissions.php`.
