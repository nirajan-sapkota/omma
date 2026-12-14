<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->numerify('98########'),
            'address' => fake()->city(),
            'age' => fake()->numberBetween(1, 90),
            'sex' => fake()->randomElement(['Male', 'Female', 'Other']),
        ];
    }
}
