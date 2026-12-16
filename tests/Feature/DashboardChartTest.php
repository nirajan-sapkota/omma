<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_revenue_chart_has_date_y_axis_and_money_x_axis(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_OPERATOR, 'active' => true]);

        // Two revenue days inside the last-7-days window: Rs. 1,500 two days
        // ago and Rs. 500 today. All other days have no completed bills.
        Bill::factory()->create([
            'user_id' => $user->id,
            'subtotal' => 1500,
            'grand_total' => 1500,
            'billed_at' => now()->subDays(2),
        ]);
        Bill::factory()->create([
            'user_id' => $user->id,
            'subtotal' => 500,
            'grand_total' => 500,
            'billed_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();

        // Axis titles: dates on the vertical axis, money on the horizontal axis.
        $response->assertSee('dash-chart-axis-title">Date', false);
        $response->assertSee('dash-chart-x-title">Money (Rs.)', false);

        // Y-axis tick labels are the dates (oldest first, today last).
        $response->assertSee(now()->subDays(2)->format('D d M'));
        $response->assertSee(now()->format('D d M'));

        // Y-axis value labels are each day's revenue.
        $response->assertSee('Rs. 1,500');
        $response->assertSee('Rs. 500');

        // X-axis ticks use a nice 0-2,000 scale for a 1,500 maximum.
        $response->assertSee('Rs. 0');
        $response->assertSee('Rs. 500');
        $response->assertSee('Rs. 1k');
        $response->assertSee('Rs. 1.5k');
        $response->assertSee('Rs. 2k');

        // Bar lengths are proportional to the axis: 1,500 / 2,000 = 75%,
        // 500 / 2,000 = 25%.
        $response->assertSee('width: 75%', false);
        $response->assertSee('width: 25%', false);

        // Hover tooltips carry the full date and amount.
        $response->assertSee(now()->subDays(2)->format('d M Y').': Rs. 1,500');
    }

    public function test_dashboard_revenue_chart_renders_zero_axis_without_revenue(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_OPERATOR, 'active' => true]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('dash-chart-axis-title">Date', false)
            ->assertSee('dash-chart-x-title">Money (Rs.)', false)
            // Default 0-100 scale when there is no revenue to plot.
            ->assertSee('Rs. 100')
            ->assertSee('width: 0%', false);
    }
}
