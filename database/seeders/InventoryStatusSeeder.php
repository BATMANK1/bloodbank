<?php

namespace Database\Seeders;

use App\Enums\BloodUnitStatus;
use App\Models\BloodUnit;
use Illuminate\Database\Seeder;

/**
 * Brings the units up to date after the requests were issued: units past
 * their expiry become expired, and three old units are marked discarded.
 */
class InventoryStatusSeeder extends Seeder
{
    public function run(): void
    {
        BloodUnit::where('status', BloodUnitStatus::Available)
            ->where('expires_at', '<=', now())
            ->update(['status' => BloodUnitStatus::Expired]);

        $reasons = ['Bag damaged', 'Temperature excursion in storage', 'Clotted unit'];

        $units = BloodUnit::where('status', BloodUnitStatus::Expired)
            ->inRandomOrder()
            ->limit(count($reasons))
            ->get();

        foreach ($units as $index => $unit) {
            $unit->update([
                'status' => BloodUnitStatus::Discarded,
                'discarded_at' => $unit->collected_at->addDays(2),
                'discard_reason' => $reasons[$index],
            ]);
        }
    }
}
