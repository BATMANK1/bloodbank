<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Models\BloodType;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The four demo accounts from SPEC §8. All use the password "password".
 * The two donors get their donor profiles here; their donation history comes
 * from DonationHistorySeeder.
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

        if (BloodType::count() === 0) {
            return;
        }

        $this->createDonorProfile('donor@bloodbank.test', [
            'national_id' => '1000000001',
            'blood_type_id' => BloodType::where('code', 'O+')->value('id'),
            'gender' => Gender::Male,
            'date_of_birth' => '1990-05-14',
            'weight_kg' => 78,
            'city' => 'Yanbu',
            'address' => 'Al Nakheel district',
        ]);

        $this->createDonorProfile('donor2@bloodbank.test', [
            'national_id' => '1000000002',
            'blood_type_id' => BloodType::where('code', 'A+')->value('id'),
            'gender' => Gender::Female,
            'date_of_birth' => '1996-09-02',
            'weight_kg' => 61,
            'city' => 'Jeddah',
            'address' => 'Al Rawdah district',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createDonorProfile(string $email, array $attributes): void
    {
        Donor::create([
            'user_id' => User::where('email', $email)->value('id'),
            'donor_code' => Donor::nextDonorCode(),
            ...$attributes,
        ]);
    }
}
