<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Patient;
use App\Models\Test;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(protected SettingsService $settings) {}

    public const TYPES = [
        'daily' => 'Daily Sales',
        'weekly' => 'Weekly Sales',
        'monthly' => 'Monthly Sales',
        'custom' => 'Custom Date Range',
        'test_wise' => 'Test-wise Sales',
        'frequent_tests' => 'Most Frequent Tests',
        'operator' => 'Operator-wise Billing',
        'payment' => 'Payment Methods',
        'cancelled' => 'Cancelled / Voided Bills',
        'patients' => 'Patient History',
    ];

    /**
     * Build a report definition used by both the screen and Excel export.
     */
    public function build(string $type, Carbon $from, Carbon $to, ?string $search = null): array
    {
        $type = array_key_exists($type, self::TYPES) ? $type : 'daily';
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        return match ($type) {
            'daily' => $this->salesByPeriod($type, $from, $to, 'Y-m-d', 'Daily'),
            'weekly' => $this->salesByPeriod($type, $from, $to, 'o-\WW', 'Weekly'),
            'monthly' => $this->salesByPeriod($type, $from, $to, 'Y-m', 'Monthly'),
            'custom' => $this->salesByPeriod($type, $from, $to, 'Y-m-d', 'Custom range'),
            'test_wise' => $this->testWise($type, $from, $to, false),
            'frequent_tests' => $this->testWise($type, $from, $to, true),
            'operator' => $this->operatorWise($from, $to),
            'payment' => $this->paymentMethods($from, $to),
            'cancelled' => $this->cancelled($from, $to),
            'patients' => $this->patientHistory($from, $to, $search),
            default => $this->salesByPeriod($type, $from, $to, 'Y-m-d', 'Daily'),
        };
    }

    public function summary(Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        $bills = Bill::query()->completed()->between($from, $to);
        $aggregate = (clone $bills)->selectRaw('COUNT(*) as bills, COALESCE(SUM(grand_total),0) as revenue, COALESCE(SUM(discount_amount),0) as discounts, COALESCE(SUM(subtotal),0) as subtotal')->first();

        $patients = (clone $bills)->distinct('patient_id')->count('patient_id');
        $tests = BillItem::query()
            ->whereIn('bill_id', (clone $bills)->select('id'))
            ->count();

        return [
            'bills' => (int) ($aggregate->bills ?? 0),
            'revenue' => round((float) ($aggregate->revenue ?? 0), 2),
            'discounts' => round((float) ($aggregate->discounts ?? 0), 2),
            'subtotal' => round((float) ($aggregate->subtotal ?? 0), 2),
            'patients' => $patients,
            'tests' => $tests,
            'voided' => Bill::query()->where('status', Bill::STATUS_VOIDED)->whereBetween('voided_at', [$from, $to])->count(),
        ];
    }

    protected function salesByPeriod(string $type, Carbon $from, Carbon $to, string $format, string $label): array
    {
        $rows = Bill::query()
            ->completed()
            ->between($from, $to)
            ->selectRaw('DATE(billed_at) as sale_date, COUNT(*) as bills, COALESCE(SUM(subtotal),0) as subtotal, COALESCE(SUM(discount_amount),0) as discount, COALESCE(SUM(grand_total),0) as revenue, COUNT(DISTINCT patient_id) as patients')
            ->groupBy('sale_date')
            ->orderBy('sale_date')
            ->get();

        if (in_array($type, ['weekly', 'monthly'], true)) {
            $rows = $rows->groupBy(function ($row) use ($format) {
                return Carbon::parse($row->sale_date)->format($format);
            })->map(function ($group, $key) {
                return (object) [
                    'period' => $key,
                    'bills' => $group->sum('bills'),
                    'subtotal' => $group->sum('subtotal'),
                    'discount' => $group->sum('discount'),
                    'revenue' => $group->sum('revenue'),
                    'patients' => $group->sum('patients'),
                ];
            })->values();
        }

        $table = [];
        foreach ($rows as $row) {
            $period = $type === 'weekly' || $type === 'monthly' ? $row->period : $row->sale_date;
            $table[] = [
                $period,
                (int) $row->bills,
                (int) $row->patients,
                round((float) $row->subtotal, 2),
                round((float) $row->discount, 2),
                round((float) $row->revenue, 2),
            ];
        }

        return [
            'type' => $type,
            'title' => self::TYPES[$type].' Report',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => $this->summary($from, $to),
            'headers' => [($type === 'monthly' ? 'Month' : ($type === 'weekly' ? 'Week' : 'Date')), 'Bills', 'Patients', 'Subtotal', 'Discounts', 'Revenue'],
            'rows' => $table,
            'money' => ['D', 'E', 'F'],
        ];
    }

    protected function testWise(string $type, Carbon $from, Carbon $to, bool $frequent): array
    {
        $rows = BillItem::query()
            ->join('bills', 'bills.id', '=', 'bill_items.bill_id')
            ->where('bills.status', Bill::STATUS_COMPLETED)
            ->whereBetween('bills.billed_at', [$from, $to])
            ->where('bill_items.is_billed', true)
            ->selectRaw('bill_items.test_name, bill_items.test_code, COUNT(*) as times, SUM(bill_items.performed) as performed, SUM(bill_items.verified) as verified, SUM(bill_items.line_total) as revenue')
            ->groupBy('bill_items.test_name', 'bill_items.test_code')
            ->when($frequent, fn ($q) => $q->orderByDesc('times'), fn ($q) => $q->orderByDesc('revenue'))
            ->get();

        $table = [];
        foreach ($rows as $row) {
            $table[] = [
                $row->test_name,
                $row->test_code ?: '-',
                (int) $row->times,
                (int) $row->performed,
                (int) $row->verified,
                round((float) $row->revenue, 2),
            ];
        }

        return [
            'type' => $type,
            'title' => self::TYPES[$type].' Report',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => $this->summary($from, $to),
            'headers' => ['Test', 'Code', 'Times Billed', 'Performed', 'Verified', 'Revenue'],
            'rows' => $table,
            'money' => ['F'],
        ];
    }

    protected function operatorWise(Carbon $from, Carbon $to): array
    {
        $rows = Bill::query()
            ->completed()
            ->between($from, $to)
            ->join('users', 'users.id', '=', 'bills.user_id')
            ->selectRaw('users.name as operator, COUNT(*) as bills, COUNT(DISTINCT bills.patient_id) as patients, COALESCE(SUM(bills.subtotal),0) as subtotal, COALESCE(SUM(bills.discount_amount),0) as discount, COALESCE(SUM(bills.grand_total),0) as revenue')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('revenue')
            ->get();

        $table = $rows->map(fn ($row) => [
            $row->operator,
            (int) $row->bills,
            (int) $row->patients,
            round((float) $row->subtotal, 2),
            round((float) $row->discount, 2),
            round((float) $row->revenue, 2),
        ])->all();

        return [
            'type' => 'operator',
            'title' => 'Operator-wise Billing Report',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => $this->summary($from, $to),
            'headers' => ['Operator', 'Bills', 'Patients', 'Subtotal', 'Discounts', 'Revenue'],
            'rows' => $table,
            'money' => ['D', 'E', 'F'],
        ];
    }

    protected function paymentMethods(Carbon $from, Carbon $to): array
    {
        $rows = Bill::query()
            ->completed()
            ->between($from, $to)
            ->selectRaw('payment_method, payment_status, COUNT(*) as bills, COALESCE(SUM(grand_total),0) as revenue')
            ->groupBy('payment_method', 'payment_status')
            ->orderByDesc('revenue')
            ->get();

        $table = $rows->map(fn ($row) => [
            ucfirst($row->payment_method),
            ucfirst($row->payment_status),
            (int) $row->bills,
            round((float) $row->revenue, 2),
        ])->all();

        return [
            'type' => 'payment',
            'title' => 'Payment Method Report',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => $this->summary($from, $to),
            'headers' => ['Payment Method', 'Payment Status', 'Bills', 'Revenue'],
            'rows' => $table,
            'money' => ['D'],
        ];
    }

    protected function cancelled(Carbon $from, Carbon $to): array
    {
        $bills = Bill::query()
            ->where('status', Bill::STATUS_VOIDED)
            ->whereBetween('voided_at', [$from, $to])
            ->with(['user', 'voidedBy', 'items'])
            ->orderByDesc('voided_at')
            ->get();

        $table = $bills->map(fn (Bill $bill) => [
            $bill->invoice_number,
            $bill->voided_at?->format('Y-m-d H:i'),
            $bill->patient_name,
            $bill->patient_phone,
            round((float) $bill->grand_total, 2),
            $bill->user?->name,
            $bill->voidedBy?->name,
            $bill->void_reason,
        ])->all();

        return [
            'type' => 'cancelled',
            'title' => 'Cancelled / Voided Bills Report',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => $this->summary($from, $to) + ['voided_count' => $bills->count(), 'voided_value' => round((float) $bills->sum('grand_total'), 2)],
            'headers' => ['Invoice', 'Voided At', 'Patient', 'Phone', 'Amount', 'Billed By', 'Voided By', 'Reason'],
            'rows' => $table,
            'money' => ['E'],
        ];
    }

    protected function patientHistory(Carbon $from, Carbon $to, ?string $search): array
    {
        $query = Bill::query()
            ->between($from, $to)
            ->with(['items', 'user'])
            ->orderByDesc('billed_at');

        if (filled($search)) {
            $term = '%'.trim($search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('patient_name', 'like', $term)
                    ->orWhere('patient_phone', 'like', $term)
                    ->orWhere('invoice_number', 'like', $term);
            });
        }

        $bills = $query->get();

        $table = $bills->map(fn (Bill $bill) => [
            $bill->billed_at?->format('Y-m-d H:i'),
            $bill->invoice_number,
            $bill->patient_name,
            $bill->patient_phone,
            $bill->patient_age,
            $bill->patient_sex,
            $bill->items->pluck('test_name')->implode(', '),
            round((float) $bill->grand_total, 2),
            ucfirst($bill->payment_status),
            ucfirst($bill->status),
            $bill->user?->name,
        ])->all();

        return [
            'type' => 'patients',
            'title' => 'Patient History Report',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => $this->summary($from, $to),
            'headers' => ['Date', 'Invoice', 'Patient', 'Phone', 'Age', 'Sex', 'Tests', 'Total', 'Payment', 'Status', 'Operator'],
            'rows' => $table,
            'money' => ['H'],
            'search' => $search,
        ];
    }

    /**
     * Rows used by the Excel export for a report, with a summary sheet.
     */
    public function exportSheets(array $report): array
    {
        $summary = $report['summary'] ?? [];
        $summaryRows = [
            ['Report', $report['title']],
            ['Date range', $report['from'].' to '.$report['to']],
            ['Generated at', now()->format('Y-m-d H:i:s')],
            ['Bills', $summary['bills'] ?? 0],
            ['Patients', $summary['patients'] ?? 0],
            ['Tests', $summary['tests'] ?? 0],
            ['Subtotal', $summary['subtotal'] ?? 0],
            ['Discounts', $summary['discounts'] ?? 0],
            ['Revenue', $summary['revenue'] ?? 0],
            ['Voided bills', $summary['voided'] ?? 0],
        ];

        return [
            [
                'title' => 'Summary',
                'headers' => ['Metric', 'Value'],
                'rows' => $summaryRows,
                'widths' => [32, 42],
                'money' => ['B'],
            ],
            [
                'title' => 'Details',
                'headers' => $report['headers'],
                'rows' => $report['rows'],
                'widths' => $this->guessWidths($report['headers']),
                'money' => $report['money'] ?? [],
            ],
        ];
    }

    protected function guessWidths(array $headers): array
    {
        return array_map(fn ($header) => max(12, min(38, strlen($header) + 10)), $headers);
    }
}
