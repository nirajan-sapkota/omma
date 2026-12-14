<?php

namespace App\Livewire;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Test;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        $todayStart = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();

        $todayBills = Bill::query()->completed()->between($todayStart, $todayEnd);

        $stats = [
            'tests' => BillItem::query()
                ->whereIn('bill_id', (clone $todayBills)->select('id'))
                ->where('performed', true)
                ->count(),
            'patients' => (clone $todayBills)->distinct('patient_id')->count('patient_id'),
            'bills' => (clone $todayBills)->count(),
            'revenue' => (float) (clone $todayBills)->sum('grand_total'),
        ];

        $recent = Bill::query()
            ->with(['user', 'items'])
            ->orderByDesc('billed_at')
            ->limit(10)
            ->get();

        $week = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);
            $total = Bill::query()
                ->completed()
                ->between($date->copy()->startOfDay(), $date->copy()->endOfDay())
                ->sum('grand_total');

            return [
                'label' => $date->format('D'),
                'date' => $date->toDateString(),
                'total' => (float) $total,
            ];
        })->all();

        $maxWeek = max(1, collect($week)->max('total'));

        return view('livewire.dashboard', [
            'stats' => $stats,
            'recent' => $recent,
            'week' => $week,
            'maxWeek' => $maxWeek,
            'activeTests' => Test::query()->active()->count(),
            'company' => app(\App\Services\SettingsService::class)->company(),
        ]);
    }
}
