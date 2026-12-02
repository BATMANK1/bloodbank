<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\BloodType;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donor>
 */
class DonorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'donor_code' => fake()->unique()->numerify('DN-#####'),
            'national_id' => fake()->unique()->numerify('1#########'),
            'blood_type_id' => null,
            'gender' => fake()->randomElement(Gender::cases()),
            'date_of_birth' => fake()->dateTimeBetween('-60 years', '-20 years')->format('Y-m-d'),
            'weight_kg' => fake()->randomFloat(2, 55, 100),
            'city' => fake()->randomElement(config('bloodbank.cities')),
            'address' => fake()->streetAddress(),
            'deferred_until' => null,
            'deferral_reason' => null,
        ];
    }

    /**
     * Give the donor a known blood type (blood types must be seeded).
     */
    public function withBloodType(string $code = 'O+'): static
    {
        return $this->state(fn (array $attributes) => [
            'blood_type_id' => BloodType::where('code', $code)->value('id'),
        ]);
    }

    /**
     * Deferred until a number of days from today.
     */
    public function deferred(int $days = 30, string $reason = 'Low hemoglobin'): static
    {
        return $this->state(fn (array $attributes) => [
            'deferred_until' => now()->addDays($days)->toDateString(),
            'deferral_reason' => $reason,
        ]);
    }
}
