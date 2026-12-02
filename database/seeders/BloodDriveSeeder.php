<?php

namespace Database\Seeders;

use App\Enums\BloodDriveStatus;
use App\Models\BloodDrive;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Eight blood drives: 2 completed, 2 active, 3 planned and 1 cancelled.
 */
class BloodDriveSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('email', 'admin@bloodbank.test')->value('id');

        // [title, location, city, start offset in days, length in days, capacity, status]
        $drives = [
            ['National Day blood drive', 'Corniche Park', 'Yanbu', -70, 1, 40, BloodDriveStatus::Completed],
            ['University blood drive', 'Taibah University', 'Madinah', -35, 2, 60, BloodDriveStatus::Completed],
            ['Winter blood drive', 'Red Sea Mall', 'Jeddah', -1, 6, 30, BloodDriveStatus::Active],
            ['Industrial city blood drive', 'Royal Commission HQ', 'Yanbu', 0, 4, 3, BloodDriveStatus::Active],
            ['Mosque blood drive', 'Grand Mosque square', 'Riyadh', 12, 1, 50, BloodDriveStatus::Planned],
            ['Company blood drive', 'Aramco office', 'Dammam', 20, 2, 25, BloodDriveStatus::Planned],
            ['Spring blood drive', 'King Fahd Park', 'Taif', 45, 1, 40, BloodDriveStatus::Planned],
            ['School blood drive', 'Al Faisal School', 'Abha', 8, 1, 20, BloodDriveStatus::Cancelled],
        ];

        foreach ($drives as [$title, $location, $city, $offset, $length, $capacity, $status]) {
            $startsAt = now()->addDays($offset)->setTime(9, 0);

            BloodDrive::create([
                'title' => $title,
                'location' => $location,
                'city' => $city,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addDays($length - 1)->setTime(17, 0),
                'capacity' => $capacity,
                'description' => "Donate blood at $location. Walk-ins welcome, booking recommended.",
                'status' => $status,
                'created_by' => $adminId,
            ]);
        }
    }
}
