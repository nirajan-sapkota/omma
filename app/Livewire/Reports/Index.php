<?php

namespace App\Livewire\Reports;

use App\Services\ReportService;
use App\Services\SettingsService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Reports & Analytics')]
class Index extends Component
{
    #[Url]
    public string $type = 'daily';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        $this->from = Carbon::today()->startOfMonth()->toDateString();
        $this->to = Carbon::today()->toDateString();
    }

    public function setRange(string $range): void
    {
        [$from, $to] = match ($range) {
            'today' => [Carbon::today(), Carbon::today()],
            'yesterday' => [Carbon::yesterday(), Carbon::yesterday()],
            'week' => [Carbon::today()->startOfWeek(), Carbon::today()->endOfWeek()],
            'month' => [Carbon::today()->startOfMonth(), Carbon::today()->endOfMonth()],
            'last_month' => [Carbon::today()->subMonthNoOverflow()->startOfMonth(), Carbon::today()->subMonthNoOverflow()->endOfMonth()],
            'year' => [Carbon::today()->startOfYear(), Carbon::today()->endOfYear()],
            default => [Carbon::today(), Carbon::today()],
        };

        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
    }

    public function apply(): void
    {
        $this->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(ReportService::TYPES))],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:160'],
        ]);
    }

    public function render(ReportService $reports, SettingsService $settings)
    {
        $from = $this->from ? Carbon::parse($this->from) : Carbon::today()->startOfMonth();
        $to = $this->to ? Carbon::parse($this->to) : Carbon::today();

        $report = $reports->build($this->type, $from, $to, $this->search ?: null);
        $allRows = $report['rows'];
        $displayRows = array_slice($allRows, 0, 300);

        return view('livewire.reports.index', [
            'report' => $report,
            'rows' => $displayRows,
            'totalRows' => count($allRows),
            'types' => ReportService::TYPES,
            'currency' => $settings->currencySymbol(),
            'exportUrl' => route('reports.export', [
                'type' => $this->type,
                'from' => $this->from,
                'to' => $this->to,
                'search' => $this->search ?: null,
            ]),
        ]);
    }
}
