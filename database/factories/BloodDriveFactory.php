<?php

namespace Database\Factories;

use App\Enums\BloodDriveStatus;
use App\Models\BloodDrive;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodDrive>
 */
class BloodDriveFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('+2 days', '+40 days')->setTime(9, 0);

        return [
            'title' => fake()->randomElement(['Community', 'University', 'Mall', 'Mosque', 'Company']).' blood drive',
            'location' => fake()->streetName(),
            'city' => fake()->randomElement(config('bloodbank.cities')),
            'starts_at' => $startsAt,
            'ends_at' => (clone $startsAt)->setTime(16, 0),
            'capacity' => fake()->numberBetween(20, 60),
            'description' => fake()->sentence(),
            'status' => BloodDriveStatus::Planned,
            'created_by' => User::factory(),
        ];
    }

    /**
     * A drive that is running now and accepts bookings.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BloodDriveStatus::Active,
            'starts_at' => now()->subDay()->setTime(9, 0),
            'ends_at' => now()->addDays(10)->setTime(16, 0),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BloodDriveStatus::Completed,
            'starts_at' => now()->subMonth()->setTime(9, 0),
            'ends_at' => now()->subMonth()->setTime(16, 0),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => BloodDriveStatus::Cancelled]);
    }
}
