<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Demo data from SPEC §8. The order matters: each seeder uses the rows the
 * previous ones created.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Same random choices on every run, so the demo looks the same.
        fake()->seed(2026);
        mt_srand(2026);

        $this->call([
            RolesAndPermissionsSeeder::class,
            BloodTypeSeeder::class,
            TestAccountsSeeder::class,
            StaffSeeder::class,
            HospitalSeeder::class,
            BloodDriveSeeder::class,
            DonorSeeder::class,
            DonationHistorySeeder::class,
            AppointmentSeeder::class,
            BloodRequestSeeder::class,
            InventoryStatusSeeder::class,
        ]);
    }
}
