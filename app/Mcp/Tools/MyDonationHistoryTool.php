<?php

namespace App\Mcp\Tools;

use App\Models\Donation;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('my-donation-history')]
#[Description('The logged-in donor\'s own donations, newest first: date, type, volume and status. No lab results.')]
#[IsReadOnly]
class MyDonationHistoryTool extends BloodBankTool
{
    protected string $permission = 'donations.view-own';

    public function handle(Request $request): ResponseFactory
    {
        $donor = $this->authorizedUser($request)->donor()->firstOrFail();

        $donations = $donor->donations()->latest('donated_at')->get(['id', 'donor_id', 'donated_at', 'donation_type', 'volume_ml', 'status']);

        $rows = $donations->map(fn (Donation $donation) => [
            'donated_at' => $donation->donated_at->toDateString(),
            'type' => $donation->donation_type->value,
            'volume_ml' => $donation->volume_ml,
            'status' => $donation->status->value,
            'note' => __('donations.status_for_donor.'.$donation->status->value),
        ])->all();

        $text = $donations->isEmpty()
            ? 'You have not donated yet.'
            : collect($rows)->map(fn (array $r) => "{$r['donated_at']}: {$r['type']}, {$r['volume_ml']} ml, {$r['note']}")->implode("\n");

        return $this->reply($text, ['donor_code' => $donor->donor_code, 'donations' => $rows]);
    }
}
