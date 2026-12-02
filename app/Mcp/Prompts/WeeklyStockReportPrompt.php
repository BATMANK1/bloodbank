<?php

namespace App\Mcp\Prompts;

use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Prompt;

#[Name('weekly-stock-report')]
#[Description('Ask the AI to write a short weekly report on blood stock, units expiring soon and open hospital requests, using the Blood Bank tools.')]
class WeeklyStockReportPrompt extends Prompt
{
    /**
     * Staff who can see the inventory and the requests.
     */
    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->can('inventory.view') && $user->can('requests.view');
    }

    /**
     * @return array<int, Response>
     */
    public function handle(Request $request): array
    {
        $days = (int) config('bloodbank.expiring_soon_days');

        return [
            Response::text('You are an assistant for the staff of a regional blood bank. Be factual and short, and only use numbers that the tools return.')->asAssistant(),
            Response::text(implode("\n", [
                'Write this week\'s stock report for the blood bank.',
                '1. Call get-blood-stock and list every blood type + component that is LOW.',
                '2. Call get-dashboard-summary and report the units expiring within '.$days.' days.',
                '3. Call list-blood-requests for status "pending", then "approved" and "partially_fulfilled"; list emergency and urgent ones first, with their needed-by date.',
                '4. For each open request, say whether find-compatible-units finds enough units.',
                '5. End with three concrete actions for this week (for example: call donors of a low type, use units that expire soon first).',
                'Format: a title, short sections with bullet points, and a small table of the low-stock items.',
            ])),
        ];
    }
}
