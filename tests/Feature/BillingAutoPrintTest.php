<?php

namespace Tests\Feature;

use App\Livewire\Billing\Form;
use App\Models\Bill;
use App\Models\PrinterSetting;
use App\Models\Test as LaboratoryTest;
use App\Models\User;
use App\Services\Printing\PrinterService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class BillingAutoPrintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SettingsService::class)->forget();
    }

    public function test_printer_setting_defaults_to_auto_printing_new_bills(): void
    {
        $this->assertTrue(PrinterSetting::current()->auto_print);
    }

    public function test_generating_a_bill_requests_browser_auto_print(): void
    {
        PrinterSetting::create([
            'connection_type' => 'browser',
            'bill_target' => 'thermal',
            'paper_width' => 80,
            'auto_print' => true,
        ]);
        app(SettingsService::class)->forget();

        $component = $this->generateBill($this->user());

        $this->assertTrue($component->instance()->createdBill['auto_print']);
        $this->assertNull($component->instance()->createdBill['server_print_message']);
        $this->assertDatabaseHas('bills', ['patient_name' => 'Jane Doe']);
    }

    public function test_generating_a_bill_prints_on_the_server_for_a_windows_printer(): void
    {
        PrinterSetting::create([
            'connection_type' => 'windows',
            'bill_target' => 'thermal',
            'printer_name' => 'POS-80',
            'paper_width' => 80,
            'auto_print' => true,
        ]);
        app(SettingsService::class)->forget();

        $this->mock(PrinterService::class, function ($mock): void {
            $mock->shouldReceive('printBill')
                ->once()
                ->with(Mockery::type(Bill::class), Mockery::type(PrinterSetting::class))
                ->andReturn(['ok' => true, 'mode' => 'windows', 'message' => 'Receipt sent.']);
        });

        $component = $this->generateBill($this->user());

        // Printed by the server during generation, so the browser panel
        // must not send the same receipt to the USB printer a second time.
        $this->assertFalse($component->instance()->createdBill['auto_print']);
        $this->assertTrue($component->instance()->createdBill['server_print_ok']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'bill.printed',
            'module' => 'printing',
        ]);
    }

    public function test_generating_a_bill_does_not_auto_print_when_disabled_in_settings(): void
    {
        PrinterSetting::create([
            'connection_type' => 'browser',
            'bill_target' => 'thermal',
            'paper_width' => 80,
            'auto_print' => false,
        ]);
        app(SettingsService::class)->forget();

        $component = $this->generateBill($this->user());

        $this->assertFalse($component->instance()->createdBill['auto_print']);
        $this->assertDatabaseHas('bills', ['patient_name' => 'Jane Doe']);
    }

    private function user(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_OPERATOR,
            'active' => true,
        ]);
    }

    private function generateBill(User $user): Testable
    {
        $test = LaboratoryTest::create([
            'name' => 'Complete Blood Count',
            'code' => 'CBC',
            'price' => 500,
            'active' => true,
        ]);

        return Livewire::actingAs($user)
            ->test(Form::class)
            ->set('patient_name', 'Jane Doe')
            ->set('performed', [$test->id])
            ->call('save')
            ->assertHasNoErrors();
    }
}
