@php
    $moneyIndexes = collect($report['money'] ?? [])->map(fn ($col) => ord(strtoupper($col)) - 65)->all();
    $summary = $report['summary'] ?? [];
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
