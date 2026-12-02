# MCP server: use the Blood Bank from Claude

## What is MCP?

The Model Context Protocol (MCP) is an open standard that lets an AI assistant such as Claude call *tools*, read *resources* and use *prompts* that an application offers. Our app is an MCP server: Claude can ask it for the blood stock, check a donor's eligibility or fulfil a hospital request, always as the logged-in user and with that user's permissions. The server is built with `laravel/mcp` and calls the same services as the web pages, so every business rule still applies.

## What the server offers

Server class: `app/Mcp/Servers/BloodBankServer.php` (tools in `app/Mcp/Tools`, resources in `app/Mcp/Resources`, prompt in `app/Mcp/Prompts`). Routes: `routes/ai.php`.

A tool is only listed for users who have its permission (`shouldRegister`), and it checks the permission again when it is called. Read-only tools carry the MCP `readOnly` annotation. Each tool answers with readable text plus the same data as structured JSON.

| Tool | Permission | Read-only | What it does |
|---|---|:-:|---|
| `get-dashboard-summary` | dashboard.view | ✓ | The user's dashboard numbers (cards, chart summaries, low stock; for a donor: eligibility and next appointment) |
| `get-blood-stock` | inventory.view | ✓ | Available units per blood type × component, optional `blood_type` / `component` filter, low flag |
| `find-compatible-units` | inventory.view | ✓ | For `recipient_blood_type`, `component`, `quantity`: the units that would be issued (exact type first, then earliest expiry) |
| `list-blood-requests` | requests.view | ✓ | Requests filtered by `status` and `urgency`, with units issued |
| `create-blood-request` | requests.create | | New request from `hospital_code`, `blood_type`, `component`, `units_requested`, `urgency`, `needed_by` (same validation as the web form) |
| `fulfil-blood-request` | requests.fulfil | | Issues units to `request_code` and returns the unit numbers |
| `check-donor-eligibility` | donors.view (any `donor_code`) or a donor (self) | ✓ | Eligible or not, reasons, next eligible date; optional `date` |
| `my-donation-history` | donations.view-own | ✓ | The donor's own donations (no lab results) |
| `my-appointments` | appointments.book-own | ✓ | The donor's own appointments with ids |
| `book-appointment` | appointments.book-own | | Book at `scheduled_at` ("YYYY-MM-DD HH:MM"), optional `blood_drive_id` |
| `cancel-appointment` | appointments.book-own | | Cancel own appointment by `appointment_id` |
| `list-blood-drives` | drives.view | ✓ | Upcoming drives with free places |

| Resource | Content |
|---|---|
| `bloodbank://compatibility` | Compatibility table (recipient → donor types) for red cells and plasma |
| `bloodbank://rules` | Eligibility, screening, shelf-life and low-stock rules with the numbers from `config/bloodbank.php` |

| Prompt | For | What it asks |
|---|---|---|
| `weekly-stock-report` | users with inventory.view and requests.view | Summarise low stock, units expiring soon and open requests, and suggest three actions |

So `admin@` and `tech@` see the staff tools, and `donor@` sees only the donor tools.

## Step 1: create a token

Log in to http://bloodbank.test with the account Claude should act as (for example `tech@bloodbank.test` / `password`). Open **My profile → API tokens**, create a token named "Claude", and copy it (it is shown only once). You can revoke it on the same page at any time.

## (a) Claude Code (web server over HTTP)

The web server is `POST http://bloodbank.test/mcp/bloodbank`, protected by Sanctum (`auth:sanctum`) and the API rate limit (60 requests a minute).

```bash
claude mcp add --transport http bloodbank-app http://bloodbank.test/mcp/bloodbank --header "Authorization: Bearer <token>"
```

Check it with `claude mcp list` (it should say "connected"), or type `/mcp` inside Claude Code. Remove it with `claude mcp remove bloodbank-app`.

## (b) Claude Desktop (local server)

Claude Desktop starts the server itself with `php artisan mcp:start bloodbank`. There is no HTTP request, so the server reads the token from the environment variable `BLOODBANK_MCP_TOKEN`. It **refuses to start** when the variable is missing, the token is unknown or revoked, or the user is deactivated.

1. In Claude Desktop open **Settings → Developer → Edit Config**. This opens `claude_desktop_config.json` (on Windows `%APPDATA%\Claude\claude_desktop_config.json`).
2. Add the server, with the full path of Laragon's PHP and of our `artisan` file:

```json
{
  "mcpServers": {
    "bloodbank": {
      "command": "C:\\laragon\\bin\\php\\php-8.3.30-Win32-vs16-x64\\php.exe",
      "args": ["C:\\laragon\\www\\bloodbank\\artisan", "mcp:start", "bloodbank"],
      "env": {
        "BLOODBANK_MCP_TOKEN": "<token>"
      }
    }
  }
}
```

3. Restart Claude Desktop completely (quit it from the tray icon). The tools appear under the "Search and tools" button in the chat box.

Laragon must be running (MySQL), because the server uses the `bloodbank` database. If the server doesn't appear, look at Claude Desktop's MCP log (Settings → Developer). The most common causes are a wrong PHP path or a missing or invalid `BLOODBANK_MCP_TOKEN`.

Instead of the `env` block you can also put `BLOODBANK_MCP_TOKEN=<token>` in the project's `.env`, but then everyone who starts the local server acts as that user.

## (c) Testing with the MCP Inspector

```bash
php artisan mcp:inspector mcp/bloodbank
```

This starts the official MCP Inspector (it needs Node.js, which Laragon has) and opens it in the browser. Choose transport "Streamable HTTP", URL `http://bloodbank.test/mcp/bloodbank`, and add the header `Authorization` = `Bearer <token>`. Click **Connect**, then try **Tools → List tools**, call `get-blood-stock`, read the two resources and get the `weekly-stock-report` prompt.

To inspect the local server instead: set the variable first (`set BLOODBANK_MCP_TOKEN=<token>` in Command Prompt), then run `php artisan mcp:inspector bloodbank`.

## Five questions to ask Claude in the demo

Logged in as a technician (`tech@bloodbank.test`):

1. "Which blood types are low in stock right now? Show it as a table."
2. "A hospital needs 3 units of red cells for an O+ patient. Which units would we issue, and do we have enough?"
3. "List the pending and approved emergency requests, then fulfil the oldest approved one." Claude asks for confirmation, then shows the issued unit numbers.
4. "Is donor DN-00002 eligible to donate today? If not, when?"

Logged in as a donor (`donor@bloodbank.test`):

5. "When was my last donation, and book me an appointment at the next blood drive with free places." Then: "Actually, cancel it."

Also try the prompt: choose **weekly-stock-report** in the prompt menu and let Claude write the report.

## How it is tested

`tests/Feature/McpServerTest.php` uses laravel/mcp's testing helpers (`BloodBankServer::actingAs($user)->tools()/tool()/resource()/prompt()`):

- the tools each role sees;
- the stock and fulfilment tools with the unit numbers;
- permission errors for a donor;
- the web validation for `create-blood-request` and invalid input;
- eligibility for self and for others;
- booking and cancelling, including another donor's id;
- the resources and the prompt;
- a 401 on the web route without a token;
- the local server refusing to start without a valid token.
