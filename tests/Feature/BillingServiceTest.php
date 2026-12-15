<?php

namespace Tests\Feature;

use App\Models\Test as LaboratoryTest;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_defaults_to_paid_when_payment_status_is_missing(): void
    {
        $bill = app(BillingService::class)->create($this->billingData(), $this->user());

        $this->assertSame('paid', $bill->payment_status);
        $this->assertDatabaseHas('payments', [
            'bill_id' => $bill->id,
            'amount' => $bill->grand_total,
        ]);
    }

    public function test_create_defaults_to_paid_when_payment_status_is_invalid(): void
    {
        $bill = app(BillingService::class)->create(
            $this->billingData(['payment_status' => 'bogus']),
            $this->user(),
        );

        $this->assertSame('paid', $bill->payment_status);
    }

    public function test_create_honours_an_explicit_unpaid_payment_status(): void
    {
        $bill = app(BillingService::class)->create(
            $this->billingData(['payment_status' => 'unpaid']),
            $this->user(),
        );

        $this->assertSame('unpaid', $bill->payment_status);
        $this->assertDatabaseMissing('payments', ['bill_id' => $bill->id]);
    }

    private function user(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_OPERATOR,
            'active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function billingData(array $overrides = []): array
    {
        // App\Models\Test has no HasFactory trait; create directly like ThermalPrintingTest does for Patient.
        $test = LaboratoryTest::create([
            'name' => 'Complete Blood Count',
            'code' => 'CBC',
            'price' => 500,
            'active' => true,
        ]);

        return array_merge([
            'patient_name' => 'Jane Doe',
            'patient_phone' => '9800000000',
            'items' => [
                ['test_id' => $test->id, 'performed' => true],
            ],
        ], $overrides);
    }
}
