# Automation process and workflow

This document is for the report section "automation process and workflow" (SPEC §13). It covers three kinds of automation:

1. what the system does by itself while it runs: scheduled tasks and automatic status changes;
2. what checks every change: continuous integration;
3. how the project was built: the Claude Code workflow.

## 1. Automation inside the system

### Scheduled tasks

Defined in `routes/console.php` with Laravel's scheduler:

| Command | When | What it does | Code |
|---|---|---|---|
| `bloodbank:expire-units` | daily 00:10 | Marks available units whose expiry date has passed as `expired`, so they can't be issued | `app/Console/Commands/ExpireUnits.php` → `InventoryService::expireUnits()` |
| `bloodbank:low-stock-alert` | daily 08:00 | Sends admins one notification listing every blood type + component under the low-stock threshold (5) | `app/Console/Commands/LowStockAlert.php` → `InventoryService::lowStock()` |
| `bloodbank:appointment-reminders` | daily 18:00 | Reminds donors of tomorrow's pending and confirmed appointments (in the app and in Telegram) | `app/Console/Commands/AppointmentReminders.php` |

Running them:

- **Locally**: `php artisan schedule:work` runs the scheduler in the foreground and starts each task on time. `php artisan schedule:list` shows the next run times.
- **On a server**: one cron entry, `* * * * * php /path/to/artisan schedule:run`. On Windows, use a Task Scheduler task that runs `php artisan schedule:run` every minute.
- Each command can also be run by hand, which is useful in the demo: `php artisan bloodbank:low-stock-alert`.

### Automatic status changes and side effects

These are done by the services in `app/Services`, so they happen the same way from the web, the REST API, MCP and Telegram:

| Trigger | Automatic result | Where |
|---|---|---|
| A donation is recorded for an appointment | The appointment becomes `completed` | `DonationService` |
| Hemoglobin is too low at donation time | The donation is refused and the donor is deferred for 30 days | `DonationService` |
| A screening has a reactive marker | The donation is rejected, no units are created, and the donor is deferred for 365 days | `InventoryService::recordScreening()` |
| A screening passes | The donation is approved, and units are created with expiry dates by component (whole blood can be separated into 3 components) | `InventoryService::recordScreening()` |
| Units are issued to a request | The request becomes `fulfilled` or `partially_fulfilled`, and the units become `issued` | `BloodRequestService::fulfil()` |
| A blood drive is cancelled | Its open appointments are cancelled and the donors are notified | `BloodDriveService` |
| An emergency request is created | Every user who can fulfil requests is notified | `BloodRequestService::create()` |
| An appointment is confirmed or cancelled; a donation is approved | The donor is notified | `AppointmentService`, `InventoryService` |

Notifications are stored in the database (the bell in the navbar). For users who linked Telegram, they are also sent there through `app/Notifications/Channels/TelegramChannel.php`.

## 2. Continuous integration (GitHub Actions)

`.github/workflows/ci.yml` runs on every push and every pull request. It has two jobs:

**Laravel (PHP 8.3)**
1. Check out the code, set up PHP 8.3 (`shivammathur/setup-php`) and Node 22.
2. `composer install`, copy `.env.example` to `.env`, `php artisan key:generate`.
3. `npm ci` and `npm run build`. The Vite manifest is needed because the tests render Blade pages.
4. `vendor/bin/pint --test`. Fails when the code style doesn't match Laravel Pint.
5. `php artisan test`. The feature and unit tests run on SQLite in memory (see `phpunit.xml`), so no MySQL service is needed.

**Desktop client (Python)**
- Python 3.12, `pip install -r clients/desktop/requirements.txt`, then `python -m unittest discover -s tests`.

A red cross on a commit in GitHub means one of these steps failed. The step's log shows which test or which file.

The same checks are run locally before every commit (CLAUDE.md, "Finishing a phase"): `npm run build`, `php artisan test`, `vendor/bin/pint`, and `php artisan migrate:fresh --seed`.

## 3. Development workflow with Claude Code

The project was built with **Claude Code** (an AI coding assistant in the terminal). The workflow was designed so that the result stays understandable and explainable in the defense.

### The documents that steer the work

| File | Role |
|---|---|
| `CLAUDE.md` | Project rules that Claude Code reads at the start of every session: stack decisions, code rules (thin controllers, Form Requests, Policies, services, permissions instead of role names, `__()` for every text, accessibility), commands, and the "finishing a phase" checklist |
| `docs/SPEC.md` | The full requirements: roles, business rules, data model, API, SOAP, MCP, Telegram, UI and accessibility, seed data |
| `docs/PROJECT_PLAN.md` | The plan split into phases |
| `docs/PHASES.md` | One prompt per phase (what to build, what to test). Phases 9–14 were run in **autopilot** mode: Claude works through the phases without waiting for approval and records its choices |
| `docs/JOURNAL.md` | One entry per phase: what was built, problems and how they were solved, tests added, and how AI was used |
| `docs/AUTOPILOT_REPORT.md` | The autopilot's status table, decisions to review, blocked phases with the exact error, human checks, and how to try each feature |
| `.ai/rules`, `.claude/skills` | Laravel Boost guidelines and skills (Laravel and PHPUnit best practices) that Claude Code follows |

### One phase at a time

1. **Read**: the phase prompt and the SPEC sections it names. For package APIs, the Laravel Boost MCP server (`search-docs`) gives the documentation for the installed versions.
2. **Build** in small steps: migrations, models, services, Form Requests, policies, controllers, views, and the language files (en and ar).
3. **Test**: feature tests for each feature, *including the 403 cases* for roles that must not have access. Tests use factories and an in-memory database.
4. **Check**: `npm run build`, `php artisan test`, `vendor/bin/pint` and `php artisan migrate:fresh --seed` must all pass. Where possible the feature was also tried live on http://bloodbank.test (curl for the API and MCP, a script for the desktop app).
5. **Record**: a journal entry and an update of the autopilot report.
6. **Commit and push** as `Phase N: title`, so `git log` shows one commit per phase.

### Safety rules for the autopilot

- Only touch files inside the project folder. Only reset the `bloodbank` database (`migrate:fresh`). Never rewrite git history. Don't change the stack decisions in CLAUDE.md. Don't install global software (the desktop client's packages go into a local `.venv`).
- When something outside the project blocks a phase, stop that phase, write the exact error and how to unblock it in the report, and continue with the phases that don't depend on it. For example, Phase 10 (SOAP) was blocked because PHP's soap extension is not enabled in Laragon's `php.ini`.
- Anything only a person can check (clicking through screens, screen readers, a real Telegram bot, Claude Desktop, an Arabic proofread) is listed under "Human checks".

### Why this works

- **Consistency**: CLAUDE.md is loaded in every session, so every phase follows the same rules.
- **Traceability**: each requirement can be followed from SPEC to the phase prompt, the commit, the tests and the journal entry (see `docs/REQUIREMENTS_CHECKLIST.md`).
- **Quality gates**: nothing is committed unless the tests, the style check and the seeders pass, and CI checks the same again on GitHub.
- **Human control**: decisions taken by the AI are listed for review instead of being hidden in the code.
