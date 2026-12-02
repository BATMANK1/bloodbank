<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The four demo accounts from SPEC §8. All use the password "password".
 */
class TestAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'System Admin', 'email' => 'admin@bloodbank.test', 'phone' => '0500000001', 'role' => 'admin'],
            ['name' => 'Main Technician', 'email' => 'tech@bloodbank.test', 'phone' => '0500000002', 'role' => 'technician'],
            ['name' => 'Ahmed Alharbi', 'email' => 'donor@bloodbank.test', 'phone' => '0500000003', 'role' => 'donor'],
            ['name' => 'Sara Alqahtani', 'email' => 'donor2@bloodbank.test', 'phone' => '0500000004', 'role' => 'donor'],
        ];

        foreach ($accounts as $account) {
            $user = User::factory()->create([
                'name' => $account['name'],
                'email' => $account['email'],
                'phone' => $account['phone'],
            ]);

            $user->assignRole($account['role']);
        }
    }
}
