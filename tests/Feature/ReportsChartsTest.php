<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsChartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_page_renders_mac_charts_with_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        Bill::factory()->create([
            'user_id' => $admin->id,
            'subtotal' => 1500,
            'grand_total' => 1500,
            'billed_at' => now(),
        ]);
        Bill::factory()->create([
            'user_id' => $admin->id,
            'subtotal' => 500,
            'grand_total' => 500,
            'billed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Revenue trend')
            ->assertSee('Revenue share')
            ->assertSee('Revenue by date')
            ->assertSee('chartAreaFill');
    }

    public function test_reports_page_shows_empty_chart_states_without_bills(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('No chart data yet');
    }
}
