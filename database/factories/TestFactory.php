<?php

namespace Database\Factories;

use App\Models\Test;
use App\Models\TestCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Test>
 */
class TestFactory extends Factory
{
    protected $model = Test::class;

    public function definition(): array
    {
        return [
            'test_category_id' => TestCategory::factory(),
            'name' => fake()->unique()->words(3, true),
            'code' => strtoupper(fake()->unique()->bothify('T###')),
            'price' => fake()->randomFloat(2, 100, 2000),
            'description' => fake()->sentence(),
            'active' => true,
            'sort_order' => fake()->numberBetween(0, 50),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
