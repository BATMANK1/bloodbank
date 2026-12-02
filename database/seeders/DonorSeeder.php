<?php

namespace Database\Seeders;

use App\Models\Donor;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Forty donors with user accounts (role donor). Their blood type stays empty
 * until a screening confirms it (DonationHistorySeeder).
 */
class DonorSeeder extends Seeder
{
    public const COUNT = 40;

    public function run(): void
    {
        for ($i = 1; $i <= self::COUNT; $i++) {
            $user = User::factory()->create([
                'email' => sprintf('donor%02d@example.com', $i + 2),
            ]);
            $user->assignRole('donor');

            Donor::factory()->create([
                'user_id' => $user->id,
                'donor_code' => Donor::nextDonorCode(),
                'national_id' => sprintf('1%09d', 100 + $i),
            ]);
        }
    }
}
