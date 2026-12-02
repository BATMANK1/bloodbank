<?php

namespace App\Mcp\Tools;

use App\Services\DashboardService;
use App\Services\EligibilityService;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-dashboard-summary')]
#[Description('The numbers of the user\'s own dashboard (the same as the web dashboard): cards, chart summaries, low-stock alerts and work lists. For a donor: eligibility, donations and the next appointment.')]
#[IsReadOnly]
class GetDashboardSummaryTool extends BloodBankTool
{
    protected string $permission = 'dashboard.view';

    public function handle(Request $request, DashboardService $dashboards, EligibilityService $eligibility): ResponseFactory
    {
        $dashboard = $dashboards->forUser($this->authorizedUser($request), $eligibility);
        $data = $dashboard['data'] ?? [];

        $lines = ["Dashboard: {$dashboard['type']}"];
        foreach ($data['cards'] ?? [] as $card) {
            $lines[] = "- {$card['label']}: {$card['value']}";
        }
        foreach ($data['charts'] ?? [] as $chart) {
            $lines[] = '- '.$chart['summary'];
        }
        if (isset($data['eligibility'])) {
            $lines[] = '- Eligible today: '.($data['eligibility']['eligible'] ? 'yes' : 'no').' '.implode(' ', $data['eligibility']['reasons']);
        }
        if (! empty($data['low_stock'])) {
            $lines[] = '- Low stock: '.collect($data['low_stock'])->map(fn (array $row) => "{$row['blood_type']} {$row['component']} ({$row['count']})")->implode(', ');
        }

        // Chart datasets are long; the summaries above describe them.
        unset($data['charts']);

        return $this->reply(implode("\n", $lines), ['type' => $dashboard['type'], 'data' => $data]);
    }
}
