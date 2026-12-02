<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Donor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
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
            'blood_drive_id' => null,
            'scheduled_at' => fake()->dateTimeBetween('+1 day', '+30 days')->setTime(fake()->numberBetween(9, 15), 0),
            'status' => AppointmentStatus::Pending,
            'notes' => null,
            'handled_by' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => AppointmentStatus::Confirmed]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => AppointmentStatus::Cancelled]);
    }

    /**
     * A past appointment that ended in a donation.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AppointmentStatus::Completed,
            'scheduled_at' => fake()->dateTimeBetween('-11 months', '-1 day')->setTime(10, 0),
        ]);
    }
}
