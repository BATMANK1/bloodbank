<?php

namespace Database\Factories;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\RequestUrgency;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodRequest>
 */
class BloodRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_code' => fake()->unique()->numerify('RQ-2026-#####'),
            'hospital_id' => Hospital::factory(),
            'blood_type_id' => fn () => BloodType::query()->inRandomOrder()->value('id') ?? BloodType::factory()->create()->id,
            'component' => BloodComponent::RedCells,
            'units_requested' => fake()->numberBetween(1, 4),
            'urgency' => RequestUrgency::Normal,
            'status' => BloodRequestStatus::Pending,
            'patient_reference' => fake()->bothify('PT-####'),
            'needed_by' => now()->addDays(3)->toDateString(),
            'requested_by' => User::factory(),
            'approved_by' => null,
            'approved_at' => null,
            'fulfilled_at' => null,
            'rejection_reason' => null,
            'notes' => null,
        ];
    }

    public function emergency(): static
    {
        return $this->state(fn (array $attributes) => [
            'urgency' => RequestUrgency::Emergency,
            'needed_by' => now()->toDateString(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BloodRequestStatus::Approved,
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }
}
