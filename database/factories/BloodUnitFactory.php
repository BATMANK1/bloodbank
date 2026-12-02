<?php

namespace Database\Factories;

use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodUnit>
 */
class BloodUnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $collectedAt = now()->subDays(3)->setTime(10, 0);

        return [
            'unit_number' => fake()->unique()->numerify('BU-2026-######'),
            'donation_id' => Donation::factory()->approved(),
            'blood_type_id' => fn () => BloodType::query()->inRandomOrder()->value('id') ?? BloodType::factory()->create()->id,
            'component' => BloodComponent::RedCells,
            'volume_ml' => 280,
            'collected_at' => $collectedAt,
            'expires_at' => $collectedAt->copy()->addDays(42),
            'status' => BloodUnitStatus::Available,
            'storage_location' => 'Fridge '.fake()->randomElement(['A', 'B', 'C']).'-'.fake()->numberBetween(1, 9),
            'blood_request_id' => null,
            'issued_at' => null,
            'discarded_at' => null,
            'discard_reason' => null,
        ];
    }

    /**
     * A unit of a given component and blood type code (blood types must be seeded).
     */
    public function of(BloodComponent $component, string $bloodTypeCode): static
    {
        return $this->state(fn (array $attributes) => [
            'component' => $component,
            'blood_type_id' => BloodType::where('code', $bloodTypeCode)->value('id'),
            'volume_ml' => (int) config('bloodbank.component_volume_ml.'.$component->value),
            'expires_at' => $attributes['collected_at']->copy()->addDays($component->shelfLifeDays()),
        ]);
    }

    /**
     * A unit that expires a number of days from now.
     */
    public function expiresInDays(int $days): static
    {
        return $this->state(fn (array $attributes) => ['expires_at' => now()->addDays($days)]);
    }
}
