<?php

namespace Tests\Feature;

use App\Livewire\Admin\PrinterSettings;
use App\Models\Bill;
use App\Models\Patient;
use App\Models\PrinterSetting;
use App\Models\User;
use App\Services\Printing\PrinterService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ThermalPrintingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SettingsService::class)->forget();
    }

    public function test_guests_cannot_download_receipt_bytes(): void
    {
        $bill = $this->makeBill(User::factory()->create(['active' => true]));

        $this->get(route('bills.escpos', $bill))->assertRedirect(route('login'));
    }

    public function test_signed_in_users_receive_raw_escpos_receipt_bytes(): void
    {
        $user = User::factory()->create(['active' => true]);
        $bill = $this->makeBill($user);

        $response = $this->actingAs($user)->get(route('bills.escpos', $bill));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/octet-stream');
        $this->assertStringStartsWith("\x1b\x40", $response->getContent());
        $this->assertStringContainsString($bill->invoice_number, $response->getContent());
        // The ESC/POS text receipt copies the browser receipt layout:
        // single Payment row, no TEST/AMOUNT table header.
        $this->assertStringContainsString('CASH / PAID', $response->getContent());
        $this->assertStringNotContainsString('AMOUNT', $response->getContent());
        $this->assertStringContainsString('Printed ', $response->getContent());
    }

    public function test_operators_cannot_download_the_test_receipt_bytes(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR, 'active' => true]);

        $this->actingAs($operator)
            ->get(route('printing.test-bytes'))
            ->assertForbidden();
    }

    public function test_admins_can_download_the_test_receipt_bytes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        $response = $this->actingAs($admin)->get(route('printing.test-bytes'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/octet-stream');
        $this->assertStringStartsWith("\x1b\x40", $response->getContent());
        $this->assertStringContainsString('THERMAL PRINTER TEST', $response->getContent());
    }

    public function test_thermal_prints_are_written_to_the_audit_log(): void
    {
        $user = User::factory()->create(['active' => true]);
        $bill = $this->makeBill($user);

        $this->actingAs($user)
            ->postJson(route('bills.print-log', $bill), ['transport' => 'USB'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'bill.printed',
            'module' => 'printing',
        ]);
    }

    public function test_browser_receipt_page_is_removed(): void
    {
        $user = User::factory()->create(['active' => true]);
        $bill = $this->makeBill($user);

        $this->actingAs($user)
            ->get('/bills/'.$bill->invoice_number.'/receipt')
            ->assertNotFound();
    }

    public function test_browser_connection_type_is_not_dispatched_to_the_server(): void
    {
        $printer = new PrinterSetting(['connection_type' => 'browser']);

        $result = $this->app->make(PrinterService::class)->dispatch('receipt', $printer);

        $this->assertFalse($result['ok']);
        $this->assertSame('browser', $result['mode']);
    }

    public function test_printer_settings_page_offers_one_click_usb_thermal_setup(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.printer'))
            ->assertOk()
            ->assertSee('Connect USB printer')
            ->assertSee('Run 4-mode diagnostic')
            ->assertSee('80 mm Receipt')
            ->assertSee('58 mm Mini Receipt')
            ->assertDontSee('Bluetooth')
            ->assertDontSee('Label printer')
            ->assertDontSee('Browser (BLE/USB)')
            ->assertDontSee('Print bridge');
    }

    public function test_receipt_data_endpoint_returns_the_browser_receipt_layout_values(): void
    {
        $user = User::factory()->create(['active' => true]);
        $bill = $this->makeBill($user);

        $response = $this->actingAs($user)->get(route('bills.receipt-data', $bill));

        $response->assertOk();
        $response->assertJsonPath('bill.invoice', $bill->invoice_number);
        $response->assertJsonPath('bill.patient', 'Test Patient');
        $response->assertJsonPath('bill.subtotal', '500.00');
        $response->assertJsonPath('bill_target', 'thermal');
        $response->assertJsonStructure([
            'paper_width',
            'connection_type',
            'label_width_mm',
            'company' => ['name', 'footer'],
            'items',
            'printed_at',
        ]);
    }

    public function test_guests_cannot_read_receipt_data(): void
    {
        $bill = $this->makeBill(User::factory()->create(['active' => true]));

        $this->get(route('bills.receipt-data', $bill))->assertRedirect(route('login'));
    }

    public function test_receipt_data_reports_the_saved_label_printer_target(): void
    {
        $user = User::factory()->create(['active' => true]);
        $bill = $this->makeBill($user);

        PrinterSetting::create([
            'connection_type' => 'browser',
            'bill_target' => 'label',
            'label_printer_name' => 'LABEL-QUEUE',
            'label_width_mm' => 100,
            'label_media' => 'continuous',
        ]);

        $this->actingAs($user)
            ->get(route('bills.receipt-data', $bill))
            ->assertOk()
            ->assertJsonPath('bill_target', 'label')
            ->assertJsonPath('label_width_mm', 100)
            ->assertJsonPath('label_media', 'continuous');
    }

    public function test_raster_printing_rejects_a_browser_only_printer(): void
    {
        $user = User::factory()->create(['active' => true]);
        $bill = $this->makeBill($user);

        PrinterSetting::create([
            'connection_type' => 'browser',
            'bill_target' => 'thermal',
        ]);

        $this->actingAs($user)
            ->call('POST', route('bills.print-raster', $bill), [], [], [], [
                'CONTENT_TYPE' => 'application/octet-stream',
                'HTTP_X_PRINT_PROTOCOL' => 'escpos',
            ], "\x1b\x40test")
            ->assertStatus(422);
    }

    public function test_label_raster_printing_dispatches_to_the_saved_label_queue(): void
    {
        $user = User::factory()->create(['active' => true]);
        $bill = $this->makeBill($user);

        PrinterSetting::create([
            'connection_type' => 'browser',
            'bill_target' => 'label',
            'label_printer_name' => 'LABEL-QUEUE',
        ]);

        $this->mock(PrinterService::class, function ($mock): void {
            $mock->shouldReceive('labelPrinter')
                ->once()
                ->andReturn(new PrinterSetting(['connection_type' => 'windows', 'printer_name' => 'LABEL-QUEUE']));
            $mock->shouldReceive('dispatch')
                ->once()
                ->andReturn(['ok' => true, 'mode' => 'windows', 'message' => 'Label sent.']);
        });

        $this->actingAs($user)
            ->call('POST', route('bills.print-raster', $bill), [], [], [], [
                'CONTENT_TYPE' => 'application/octet-stream',
                'HTTP_X_PRINT_PROTOCOL' => 'tspl',
            ], 'SIZE 100 mm,40 mm')
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_printer_settings_save_the_usb_thermal_receipt_choice(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        PrinterSetting::create([
            'connection_type' => 'windows',
            'bill_target' => 'label',
            'paper_width' => 80,
        ]);

        Livewire::actingAs($admin)
            ->test(PrinterSettings::class)
            ->set('paper_width', '58')
            ->set('auto_print', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('printer_settings', [
            'connection_type' => 'browser',
            'bill_target' => 'thermal',
            'paper_width' => 58,
        ]);

        $this->assertTrue(PrinterSetting::current()->auto_print);
    }

    public function test_label_printer_link_is_hidden_from_the_sidebar(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR, 'active' => true]);

        $this->actingAs($operator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('label-printer'));
    }

    private function makeBill(User $user): Bill
    {
        $patient = Patient::create([
            'name' => 'Test Patient',
            'phone' => '9800000000',
        ]);

        return Bill::create([
            'invoice_number' => 'INV-TEST-'.Str::upper(Str::random(6)),
            'patient_id' => $patient->id,
            'user_id' => $user->id,
            'patient_name' => $patient->name,
            'subtotal' => 500,
            'grand_total' => 500,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => Bill::STATUS_COMPLETED,
            'billed_at' => now(),
        ]);
    }
}
