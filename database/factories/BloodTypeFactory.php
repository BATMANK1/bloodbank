<?php

namespace Database\Factories;

use App\Models\BloodType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodType>
 */
class BloodTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->randomElement(BloodType::CODES);

        return [
            'code' => $code,
            'abo_group' => rtrim($code, '+-'),
            'rh_factor' => substr($code, -1),
        ];
    }
}
