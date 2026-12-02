<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\LowStockSummary;
use App\Services\InventoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Daily low-stock summary for admins (SPEC §5 Notifications). Scheduled at
 * 08:00 in routes/console.php. Sends nothing when no stock is low.
 */
class LowStockAlert extends Command
{
    protected $signature = 'bloodbank:low-stock-alert';

    protected $description = 'Notify admins about blood types and components that are low on stock';

    public function handle(InventoryService $inventory): int
    {
        $low = $inventory->lowStock();

        if ($low === []) {
            $this->info(__('notifications.low_stock_none'));

            return self::SUCCESS;
        }

        $items = array_map(
            fn (array $item) => $item['blood_type'].' '.$item['component']->label().': '.$item['count'],
            $low,
        );

        $admins = User::role(config('bloodbank.low_stock_notify_role'))->where('is_active', true)->get();
        Notification::send($admins, new LowStockSummary(count($low), $items));

        $this->info(__('notifications.low_stock_sent', ['count' => count($low), 'users' => $admins->count()]));

        return self::SUCCESS;
    }
}
