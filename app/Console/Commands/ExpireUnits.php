<?php

namespace App\Console\Commands;

use App\Services\InventoryService;
use Illuminate\Console\Command;

/**
 * Marks available and reserved units past their expiry date as expired.
 * Scheduled daily at 00:10 in routes/console.php.
 */
class ExpireUnits extends Command
{
    protected $signature = 'bloodbank:expire-units';

    protected $description = 'Mark available and reserved blood units past their expiry date as expired';

    public function handle(InventoryService $inventory): int
    {
        $count = $inventory->expireUnits();

        $this->info(__('inventory.expired_count', ['count' => $count]));

        return self::SUCCESS;
    }
}
