<?php

namespace Database\Factories;

use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donor_id' => Donor::factory(),
            'appointment_id' => null,
            'technician_id' => User::factory(),
            'donated_at' => fake()->dateTimeBetween('-11 months', '-1 day'),
            'donation_type' => DonationType::WholeBlood,
            'volume_ml' => 450,
            'hemoglobin' => fake()->randomFloat(1, 13.5, 16.5),
            'systolic' => fake()->numberBetween(105, 135),
            'diastolic' => fake()->numberBetween(65, 85),
            'pulse' => fake()->numberBetween(60, 90),
            'temperature' => fake()->randomFloat(1, 36.4, 37.2),
            'weight_kg' => fake()->randomFloat(2, 55, 100),
            'status' => DonationStatus::Collected,
            'notes' => null,
        ];
    }

    public function ofType(DonationType $type): static
    {
        return $this->state(fn (array $attributes) => [
            'donation_type' => $type,
            'volume_ml' => $type->defaultVolume(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => ['status' => DonationStatus::Approved]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => ['status' => DonationStatus::Rejected]);
    }

    /**
     * Donated a number of days ago.
     */
    public function daysAgo(int $days): static
    {
        return $this->state(fn (array $attributes) => ['donated_at' => now()->subDays($days)->setTime(10, 0)]);
    }
}
