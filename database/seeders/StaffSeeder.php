<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Three extra technicians besides tech@bloodbank.test (SPEC §8).
 */
class StaffSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            User::factory()
                ->create(['email' => "technician$i@bloodbank.test"])
                ->assignRole('technician');
        }
    }
}
