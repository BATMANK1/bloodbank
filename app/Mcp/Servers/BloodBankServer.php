<?php

namespace App\Mcp\Servers;

use App\Mcp\Prompts\WeeklyStockReportPrompt;
use App\Mcp\Resources\CompatibilityResource;
use App\Mcp\Resources\RulesResource;
use App\Mcp\Tools\BookAppointmentTool;
use App\Mcp\Tools\CancelAppointmentTool;
use App\Mcp\Tools\CheckDonorEligibilityTool;
use App\Mcp\Tools\CreateBloodRequestTool;
use App\Mcp\Tools\FindCompatibleUnitsTool;
use App\Mcp\Tools\FulfilBloodRequestTool;
use App\Mcp\Tools\GetBloodStockTool;
use App\Mcp\Tools\GetDashboardSummaryTool;
use App\Mcp\Tools\ListBloodDrivesTool;
use App\Mcp\Tools\ListBloodRequestsTool;
use App\Mcp\Tools\MyAppointmentsTool;
use App\Mcp\Tools\MyDonationHistoryTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * The Blood Bank MCP server (SPEC §11). Every tool acts as the user who owns
 * the token, and only the tools that user's permissions allow are listed.
 */
#[Name('Blood Bank')]
#[Version('1.0.0')]
#[Instructions(<<<'MARKDOWN'
This server is a regional blood bank system (Saudi Arabia). It manages donors and their eligibility, donation appointments, donations and lab screening, the blood inventory (units by blood type and component, with expiry dates) and hospital blood requests.

You act as the logged-in user, and you only see the tools their role allows:
- Staff (admin, technician): get-blood-stock, find-compatible-units, list-blood-requests, create-blood-request, fulfil-blood-request, check-donor-eligibility (any donor by code), get-dashboard-summary, list-blood-drives.
- Donors: check-donor-eligibility (themselves), my-donation-history, my-appointments, book-appointment, cancel-appointment, list-blood-drives, get-dashboard-summary.

Good to know:
- Blood types are codes like "A+" or "O-". Components are whole_blood, red_cells, plasma and platelets. Request codes look like "RQ-2026-00012", donor codes like "DN-00001", hospital codes like "HSP-001".
- Read bloodbank://rules for the eligibility and inventory rules, and bloodbank://compatibility for which types can receive which.
- create-blood-request, fulfil-blood-request, book-appointment and cancel-appointment change real data. Say what you are about to do and ask the user to confirm first.
- When a tool returns an error, explain it in plain words; never guess numbers.
MARKDOWN)]
class BloodBankServer extends Server
{
    /**
     * @var array<int, class-string<Server\Tool>>
     */
    protected array $tools = [
        GetDashboardSummaryTool::class,
        GetBloodStockTool::class,
        FindCompatibleUnitsTool::class,
        ListBloodRequestsTool::class,
        CreateBloodRequestTool::class,
        FulfilBloodRequestTool::class,
        CheckDonorEligibilityTool::class,
        MyDonationHistoryTool::class,
        MyAppointmentsTool::class,
        BookAppointmentTool::class,
        CancelAppointmentTool::class,
        ListBloodDrivesTool::class,
    ];

    /**
     * @var array<int, class-string<Server\Resource>>
     */
    protected array $resources = [
        CompatibilityResource::class,
        RulesResource::class,
    ];

    /**
     * @var array<int, class-string<Server\Prompt>>
     */
    protected array $prompts = [
        WeeklyStockReportPrompt::class,
    ];
}
