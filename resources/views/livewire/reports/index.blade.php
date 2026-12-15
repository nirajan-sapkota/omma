@php
    $moneyIndexes = collect($report['money'] ?? [])->map(fn ($col) => ord(strtoupper($col)) - 65)->all();
    $summary = $report['summary'] ?? [];

    // Charts are derived from the report rows in view (no extra queries):
    // the last money column is the revenue series, column 0 is the label.
    $revenueIndex = $moneyIndexes ? max($moneyIndexes) : null;
    $chartPoints = $revenueIndex === null ? [] : collect($report['rows'] ?? [])
        ->map(fn ($row) => [
            'label' => \Illuminate\Support\Str::limit(trim((string) ($row[0] ?? '')), 18, '…'),
            'fullLabel' => trim((string) ($row[0] ?? '')),
            'value' => (float) ($row[$revenueIndex] ?? 0),
        ])
        ->filter(fn ($point) => $point['fullLabel'] !== '')
        ->values()
        ->all();
    $chartMax = $chartPoints ? max(array_column($chartPoints, 'value')) : 0.0;
    $chartTotal = array_sum(array_column($chartPoints, 'value'));
    $rankedPoints = collect($chartPoints)
        ->filter(fn ($point) => $point['value'] > 0)
        ->sortByDesc('value')
        ->values();
    $rankedMax = $rankedPoints->isNotEmpty() ? (float) $rankedPoints->first()['value'] : 0.0;

    // Donut slices: top 5 rows by revenue, the rest grouped as "Others".
    $donutSlices = $rankedPoints->take(5)->all();
    $donutOthers = $rankedPoints->count() > 5 ? (float) $rankedPoints->slice(5)->sum('value') : 0.0;
    if ($donutOthers > 0) {
        $donutSlices[] = ['label' => 'Others', 'fullLabel' => 'Others', 'value' => $donutOthers];
    }

    // Line-chart geometry (640x210 viewBox) + Catmull-Rom smoothing.
    $chartW = 640;
    $chartH = 210;
    $padL = 12;
    $padR = 12;
    $padT = 20;
    $padB = 30;
    $baselineY = $chartH - $padB;
    $plotH = $chartH - $padT - $padB;
    $lineCoords = [];
    foreach ($chartPoints as $i => $point) {
        $x = count($chartPoints) === 1
            ? $chartW / 2
            : $padL + $i * (($chartW - $padL - $padR) / max(1, count($chartPoints) - 1));
        $y = $padT + (1 - ($chartMax > 0 ? $point['value'] / $chartMax : 0)) * $plotH;
        $lineCoords[] = [$x, $y];
    }
    $linePath = '';
    if (count($lineCoords) === 1) {
        $linePath = 'M '.round($lineCoords[0][0], 1).' '.round($lineCoords[0][1], 1);
    } elseif (count($lineCoords) > 1) {
        $linePath = 'M '.round($lineCoords[0][0], 1).' '.round($lineCoords[0][1], 1);
        $last = count($lineCoords) - 1;
        for ($i = 0; $i < $last; $i++) {
            [$x0, $y0] = $lineCoords[max(0, $i - 1)];
            [$x1, $y1] = $lineCoords[$i];
            [$x2, $y2] = $lineCoords[$i + 1];
            [$x3, $y3] = $lineCoords[min($last, $i + 2)];
            $c1x = $x1 + ($x2 - $x0) / 6;
            $c1y = $y1 + ($y2 - $y0) / 6;
            $c2x = $x2 - ($x3 - $x1) / 6;
            $c2y = $y2 - ($y3 - $y1) / 6;
            $linePath .= ' C '.round($c1x, 1).' '.round($c1y, 1).', '.round($c2x, 1).' '.round($c2y, 1).', '.round($x2, 1).' '.round($y2, 1);
        }
    }
    $areaPath = $linePath !== '' && count($lineCoords) > 1
        ? $linePath.' L '.round($lineCoords[$last][0], 1).' '.$baselineY.' L '.round($lineCoords[0][0], 1).' '.$baselineY.' Z'
        : '';
    $labelEvery = max(1, (int) ceil(max(1, count($chartPoints)) / 8));
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-700">Analytics</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ $report['title'] }}</h2>
            <p class="text-sm text-slate-500">{{ \Illuminate\Support\Carbon::parse($report['from'])->format('d M Y') }} &ndash; {{ \Illuminate\Support\Carbon::parse($report['to'])->format('d M Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $exportUrl }}" class="btn-success">
                <x-icon name="download" class="h-4 w-4" /> Export Excel
            </a>
            <a href="{{ route('billing') }}" class="btn-secondary">
                <x-icon name="plus" class="h-4 w-4" /> New bill
            </a>
        </div>
    </div>

    <div class="card">
        <div class="grid gap-3 border-b border-slate-200 p-4 lg:grid-cols-[190px_150px_150px_1fr_auto]">
            <select class="select" wire:model.live="type" aria-label="Report type">
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" class="input" wire:model.live="from" aria-label="From">
            <input type="date" class="input" wire:model.live="to" aria-label="To">
            @if ($type === 'patients')
                <input type="search" class="input" wire:model.live.debounce.300ms="search" placeholder="Patient name, phone or invoice...">
            @else
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-[#86868b]">Quick:</span>
                    <div class="segmented">
                        @foreach (['today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'This week', 'month' => 'This month', 'last_month' => 'Last month', 'year' => 'This year'] as $range => $label)
                            <button type="button" wire:click="setRange('{{ $range }}')" class="segmented-item">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
            <button type="button" class="btn-primary" wire:click="apply">
                <x-icon name="filter" class="h-4 w-4" /> Apply
            </button>
        </div>

        @if ($errors->any())
            <div class="border-b border-rose-200 bg-rose-50 px-4 py-2 text-xs font-medium text-rose-700">{{ $errors->first() }}</div>
        @endif

        <div class="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Bills</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($summary['bills'] ?? 0) }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Patients</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($summary['patients'] ?? 0) }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Tests billed</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($summary['tests'] ?? 0) }}</p>
            </div>
            <div class="rounded-[12px] bg-gradient-to-b from-[#1a8cff] to-[#0071e3] p-4 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.35),0_6px_16px_rgb(0_90_180/0.25)]">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-white/80">Revenue</p>
                <p class="mt-1 text-2xl font-semibold">{{ $currency }} {{ number_format($summary['revenue'] ?? 0, 2) }}</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-x-6 gap-y-1 border-t border-slate-100 px-5 pb-4 text-xs text-slate-500">
            <span>Subtotal: <strong class="text-slate-700">{{ $currency }} {{ number_format($summary['subtotal'] ?? 0, 2) }}</strong></span>
            <span>Discounts: <strong class="text-slate-700">{{ $currency }} {{ number_format($summary['discounts'] ?? 0, 2) }}</strong></span>
            <span>Voided bills: <strong class="text-slate-700">{{ number_format($summary['voided'] ?? 0) }}</strong></span>
            @if (isset($summary['voided_value']))
                <span>Voided value: <strong class="text-slate-700">{{ $currency }} {{ number_format($summary['voided_value'], 2) }}</strong></span>
            @endif
        </div>
    </div>

    {{-- macOS-style charts (Apple system colors via --chart-* tokens) --}}
    <div class="grid gap-5 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Revenue trend</h3>
                    <p class="text-xs text-slate-500">{{ $report['headers'][0] ?? 'Rows' }} &middot; {{ $report['from'] }} to {{ $report['to'] }}</p>
                </div>
                @if ($chartMax > 0)
                    <span class="badge-blue">Peak {{ $currency }} {{ number_format($chartMax, 0) }}</span>
                @endif
            </div>
            <div class="p-5">
                @if (count($chartPoints) === 0)
                    <div class="flex flex-col items-center justify-center gap-2 py-10 text-center">
                        <x-icon name="chart" class="h-8 w-8 text-slate-300" />
                        <p class="text-sm font-medium text-slate-500">No chart data yet</p>
                        <p class="text-xs text-slate-400">Rows in this range will appear here.</p>
                    </div>
                @else
                    <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" class="w-full" role="img" aria-label="Revenue trend chart">
                        <defs>
                            <linearGradient id="chartAreaFill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" style="stop-color:var(--chart-1);stop-opacity:0.28" />
                                <stop offset="100%" style="stop-color:var(--chart-1);stop-opacity:0" />
                            </linearGradient>
                        </defs>
                        @for ($g = 0; $g <= 3; $g++)
                            <line x1="{{ $padL }}" x2="{{ $chartW - $padR }}" y1="{{ $padT + $plotH * $g / 3 }}" y2="{{ $padT + $plotH * $g / 3 }}" style="stroke:var(--chart-grid)" stroke-width="1" />
                        @endfor
                        <text x="{{ $padL }}" y="12" font-size="10" class="fill-slate-400">{{ $currency }} {{ number_format($chartMax, 0) }}</text>
                        @if ($areaPath !== '')
                            <path d="{{ $areaPath }}" fill="url(#chartAreaFill)" />
                        @endif
                        @if ($linePath !== '')
                            <path d="{{ $linePath }}" fill="none" style="stroke:var(--chart-1)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        @endif
                        @foreach ($lineCoords as $i => [$cx, $cy])
                            <circle cx="{{ round($cx, 1) }}" cy="{{ round($cy, 1) }}" r="3.5" fill="#fff" style="stroke:var(--chart-1)" stroke-width="2">
                                <title>{{ $chartPoints[$i]['fullLabel'] }}: {{ $currency }} {{ number_format($chartPoints[$i]['value'], 2) }}</title>
                            </circle>
                            @if ($i % $labelEvery === 0 || $i === count($chartPoints) - 1)
                                <text x="{{ round($cx, 1) }}" y="{{ $chartH - 8 }}" text-anchor="middle" font-size="10" class="fill-slate-400">{{ $chartPoints[$i]['label'] }}</text>
                            @endif
                        @endforeach
                    </svg>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Revenue share</h3>
                    <p class="text-xs text-slate-500">Top rows by revenue</p>
                </div>
            </div>
            <div class="p-5">
                @if (count($donutSlices) === 0 || $chartTotal <= 0)
                    <div class="flex flex-col items-center justify-center gap-2 py-10 text-center">
                        <x-icon name="chart" class="h-8 w-8 text-slate-300" />
                        <p class="text-sm font-medium text-slate-500">No chart data yet</p>
                        <p class="text-xs text-slate-400">Revenue rows will appear here.</p>
                    </div>
                @else
                    <div class="flex flex-col items-center gap-5">
                        <div class="relative h-[180px] w-[180px]">
                            <svg viewBox="0 0 180 180" class="h-full w-full" role="img" aria-label="Revenue share chart">
                                <circle cx="90" cy="90" r="70" fill="none" style="stroke:var(--chart-track)" stroke-width="24" />
                                <g transform="rotate(-90 90 90)">
                                    @php $circumference = 2 * M_PI * 70; $sliceStart = 0.0; @endphp
                                    @foreach ($donutSlices as $sliceIndex => $slice)
                                        @php $sliceLength = $chartTotal > 0 ? $slice['value'] / $chartTotal * $circumference : 0; @endphp
                                        <circle cx="90" cy="90" r="70" fill="none" style="stroke:var(--chart-{{ ($sliceIndex % 6) + 1 }})" stroke-width="24" stroke-dasharray="{{ max(0, round($sliceLength - 3, 1)) }} {{ round($circumference, 1) }}" stroke-dashoffset="{{ round(-$sliceStart, 1) }}">
                                            <title>{{ $slice['fullLabel'] }}: {{ $currency }} {{ number_format($slice['value'], 2) }} ({{ $chartTotal > 0 ? number_format($slice['value'] / $chartTotal * 100, 1) : '0.0' }}%)</title>
                                        </circle>
                                        @php $sliceStart += $sliceLength; @endphp
                                    @endforeach
                                </g>
                            </svg>
                            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total</p>
                                <p class="text-lg font-semibold tracking-tight text-slate-900">{{ $currency }} {{ number_format($chartTotal, 0) }}</p>
                            </div>
                        </div>
                        <ul class="w-full space-y-1.5 text-[13px]">
                            @foreach ($donutSlices as $sliceIndex => $slice)
                                <li class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background:var(--chart-{{ ($sliceIndex % 6) + 1 }})"></span>
                                    <span class="min-w-0 flex-1 truncate text-slate-600" title="{{ $slice['fullLabel'] }}">{{ $slice['fullLabel'] }}</span>
                                    <span class="font-semibold tabular-nums text-slate-800">{{ $chartTotal > 0 ? number_format($slice['value'] / $chartTotal * 100, 1) : '0.0' }}%</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Revenue by {{ \Illuminate\Support\Str::lower($report['headers'][0] ?? 'rows') }}</h3>
                <p class="text-xs text-slate-500">Highest revenue rows in this report</p>
            </div>
        </div>
        <div class="space-y-2.5 p-5">
            @forelse ($rankedPoints->take(8) as $barIndex => $point)
                <div class="flex items-center gap-3" title="{{ $point['fullLabel'] }}: {{ $currency }} {{ number_format($point['value'], 2) }}">
                    <span class="w-40 shrink-0 truncate text-right text-[13px] font-medium text-slate-600">{{ $point['label'] }}</span>
                    <div class="h-[22px] min-w-0 flex-1 overflow-hidden rounded-[7px] bg-slate-100">
                        <div class="h-full rounded-[7px] shadow-[inset_0_1px_0_rgb(255_255_255/0.25)] transition-all duration-500" style="width: {{ $rankedMax > 0 ? round($point['value'] / $rankedMax * 100, 1) : 0 }}%;background:var(--chart-{{ ($barIndex % 6) + 1 }})"></div>
                    </div>
                    <span class="w-28 shrink-0 text-right text-[13px] font-semibold tabular-nums text-slate-800">{{ $currency }} {{ number_format($point['value'], 0) }}</span>
                </div>
            @empty
                <div class="flex flex-col items-center justify-center gap-2 py-10 text-center">
                    <x-icon name="chart" class="h-8 w-8 text-slate-300" />
                    <p class="text-sm font-medium text-slate-500">No chart data yet</p>
                    <p class="text-xs text-slate-400">Revenue rows will appear here.</p>
                </div>
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Report details</h3>
                <p class="text-xs text-slate-500">{{ $totalRows }} row(s) &middot; Excel export includes all rows and a summary sheet</p>
            </div>
            @if ($type === 'patients')
                <span class="badge-blue">Search: {{ $search ?: 'all patients' }}</span>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        @foreach ($report['headers'] as $header)
                            <th class="{{ $loop->last ? 'text-right' : '' }}">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($row as $index => $cell)
                                <td class="{{ in_array($index, $moneyIndexes, true) ? 'whitespace-nowrap text-right font-bold text-slate-900' : (is_numeric($cell) && ! in_array($index, $moneyIndexes, true) ? 'text-slate-600' : '') }}">
                                    @if (in_array($index, $moneyIndexes, true))
                                        {{ $currency }} {{ number_format((float) $cell, 2) }}
                                    @elseif ($cell === null || $cell === '')
                                        <span class="text-slate-300">—</span>
                                    @else
                                        {{ $cell }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($report['headers']) }}" class="py-12 text-center text-sm text-slate-500">No data for the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($totalRows > count($rows))
            <div class="border-t border-amber-200 bg-amber-50 px-4 py-2 text-xs font-medium text-amber-800">
                Showing the first {{ count($rows) }} rows on screen. Export to Excel to view all {{ $totalRows }} rows.
            </div>
        @endif
    </div>
</div>
