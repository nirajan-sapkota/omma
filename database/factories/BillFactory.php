<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    protected $model = Bill::class;

    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 200, 5000);

        return [
            'invoice_number' => 'INV-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'patient_id' => Patient::factory(),
            'user_id' => User::factory()->state(['role' => User::ROLE_OPERATOR]),
            'patient_name' => fake()->name(),
            'patient_phone' => fake()->numerify('98########'),
            'patient_address' => fake()->city(),
            'patient_age' => fake()->numberBetween(1, 90),
            'patient_sex' => fake()->randomElement(['Male', 'Female', 'Other']),
            'subtotal' => $subtotal,
            'discount_type' => 'none',
            'discount_value' => 0,
            'discount_amount' => 0,
            'grand_total' => $subtotal,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => Bill::STATUS_COMPLETED,
            'billed_at' => now(),
        ];
    }

    public function voided(): static
    {
        return $this->state(fn () => [
            'status' => Bill::STATUS_VOIDED,
            'voided_at' => now(),
            'void_reason' => 'Test cancellation',
        ]);
    }
}
