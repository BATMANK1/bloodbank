<?php

namespace Database\Factories;

use App\Enums\ScreeningResult;
use App\Models\BloodType;
use App\Models\Donation;
use App\Models\Screening;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Screening>
 */
class ScreeningFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donation_id' => Donation::factory()->approved(),
            'tested_by' => User::factory(),
            'tested_at' => now(),
            'blood_type_id' => fn () => BloodType::query()->inRandomOrder()->value('id') ?? BloodType::factory()->create()->id,
            'hiv' => false,
            'hbv' => false,
            'hcv' => false,
            'syphilis' => false,
            'malaria' => false,
            'result' => ScreeningResult::Passed,
            'notes' => null,
        ];
    }

    /**
     * A failed screening with one reactive marker.
     */
    public function failed(string $marker = 'hbv'): static
    {
        return $this->state(fn (array $attributes) => [
            $marker => true,
            'result' => ScreeningResult::Failed,
        ]);
    }
}
