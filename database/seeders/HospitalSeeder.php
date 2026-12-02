<?php

namespace Database\Seeders;

use App\Models\Hospital;
use Illuminate\Database\Seeder;

/**
 * Ten hospitals in Saudi cities (SPEC §8). One is inactive.
 */
class HospitalSeeder extends Seeder
{
    public function run(): void
    {
        $hospitals = [
            ['Yanbu General Hospital', 'Yanbu'],
            ['Royal Commission Hospital', 'Yanbu'],
            ['Jeddah Central Hospital', 'Jeddah'],
            ['Red Sea Medical Center', 'Jeddah'],
            ['Riyadh Specialist Hospital', 'Riyadh'],
            ['Madinah Maternity Hospital', 'Madinah'],
            ['Makkah Emergency Hospital', 'Makkah'],
            ['Eastern Province Medical City', 'Dammam'],
            ['Taif Children Hospital', 'Taif'],
            ['Abha Mountain Clinic', 'Abha'],
        ];

        foreach ($hospitals as $index => [$name, $city]) {
            Hospital::factory()->create([
                'code' => sprintf('HSP-%03d', $index + 1),
                'name' => $name,
                'city' => $city,
                'email' => 'bloodbank@hsp'.($index + 1).'.example.com',
                'is_active' => $index !== 9,
            ]);
        }
    }
}
