<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Test;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillItem>
 */
class BillItemFactory extends Factory
{
    protected $model = BillItem::class;

    public function definition(): array
    {
        $price = fake()->randomFloat(2, 100, 2000);

        return [
            'bill_id' => Bill::factory(),
            'test_id' => Test::factory(),
            'test_name' => fake()->words(2, true),
            'test_code' => strtoupper(fake()->bothify('T###')),
            'category' => 'General',
            'unit_price' => $price,
            'performed' => true,
            'verified' => false,
            'is_billed' => true,
            'line_total' => $price,
            'sort_order' => 0,
        ];
    }
}
