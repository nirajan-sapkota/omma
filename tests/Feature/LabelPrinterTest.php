<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Printing\PrinterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class LabelPrinterTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_print_labels(): void
    {
        $this->postJson(route('printing.label'), [
            'commands' => "CLS\r\n",
            'mode' => 'windows',
            'printer' => 'LABEL',
        ])->assertUnauthorized();
    }

    public function test_label_page_renders_for_signed_in_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('label-printer'))
            ->assertOk()
            ->assertSee('Label printer')
            ->assertSee('LABEL');
    }

    public function test_label_commands_are_sent_to_the_windows_printer(): void
    {
        $user = User::factory()->create();

        $this->mock(PrinterService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('sendToWindowsPrinter')
                ->once()
                ->with("SIZE 50 mm,25 mm\r\nCLS\r\n", 'LABEL', 'Label')
                ->andReturn(['ok' => true, 'mode' => 'windows', 'message' => 'Sent 26 bytes to LABEL.']);
        });

        $this->actingAs($user)
            ->postJson(route('printing.label'), [
                'commands' => "SIZE 50 mm,25 mm\r\nCLS\r\n",
                'mode' => 'windows',
                'printer' => 'LABEL',
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'message' => 'Sent 26 bytes to LABEL.']);
    }

    public function test_label_commands_require_a_body_and_mode(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('printing.label'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['commands', 'mode']);
    }

    public function test_network_printing_rejects_public_addresses(): void
    {
        $result = $this->app->make(PrinterService::class)->sendToNetworkPrinter('CLS', '8.8.8.8', 9100);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('private', $result['message']);
    }

    public function test_installed_printers_are_listed(): void
    {
        $user = User::factory()->create();

        $this->mock(PrinterService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('windowsPrinters')->once()->andReturn([['name' => 'LABEL', 'offline' => false]]);
        });

        $this->actingAs($user)
            ->getJson(route('printing.printers'))
            ->assertOk()
            ->assertExactJson(['ok' => true, 'printers' => [['name' => 'LABEL', 'offline' => false]]]);
    }
}
