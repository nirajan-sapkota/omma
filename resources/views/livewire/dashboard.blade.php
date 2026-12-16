@php
    $currency = $company->currency_symbol ?: 'Rs.';
    $maxBar = max(1, collect($week)->max('total'));

    // Revenue chart axes: dates run down the vertical (Y) axis, money runs
    // across the horizontal (X) axis. Round the X scale up to a nice maximum
    // (1 / 2 / 2.5 / 5 x 10^n) so the four tick intervals stay readable at
    // any revenue level. With no revenue yet the scale defaults to 0-100.
    $rawMax = (float) collect($week)->max('total');
    if ($rawMax <= 0) {
        $axisMax = 100.0;
    } else {
        $magnitude = 10 ** (int) floor(log10($rawMax));
        $normalized = $rawMax / $magnitude;
        $nice = $normalized <= 1 ? 1 : ($normalized <= 2 ? 2 : ($normalized <= 2.5 ? 2.5 : ($normalized <= 5 ? 5 : 10)));
        $axisMax = $nice * $magnitude;
    }
    $axisTicks = [0.0, 0.25, 0.5, 0.75, 1.0];
    $peakDay = collect($week)->sortByDesc('total')->first();

    $formatAxisMoney = function ($value) use ($currency) {
        if ($value >= 1000) {
            $k = $value / 1000;

            return $currency.' '.rtrim(rtrim(number_format($k, 2), '0'), '.').'k';
        }

        return $currency.' '.rtrim(rtrim(number_format($value, 2), '0'), '.');
    };
    $formatMoney = function ($value) use ($currency) {
        return $currency.' '.rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    };
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold text-brand-700">Welcome back, {{ auth()->user()->name }}</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Today at a glance</h2>
            <p class="text-sm text-slate-500">{{ now()->format('l, d F Y') }} &middot; {{ $company->name }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('billing') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Start a new bill
            </a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('reports.index') }}" class="btn-secondary">
                    <x-icon name="chart" class="h-4 w-4" /> View reports
                </a>
            @endif
        </div>
    </div>

    @if ($activeTests === 0)
        <div class="rounded-[12px] border border-[#ff9f0a]/40 bg-[#ff9f0a]/[0.12] px-5 py-4 text-sm text-[#8a5200] backdrop-blur-xl dark:text-[#ffb340]">
            <div class="flex items-start gap-3">
                <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0" />
                <div>
                    <p class="font-bold">No active tests configured yet.</p>
                    <p class="mt-0.5">The billing screen reads tests from the database. Add tests and prices before creating bills.</p>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.tests') }}" class="link mt-2 inline-block">Add laboratory tests &rarr;</a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat-card">
            <div class="rounded-[10px] bg-gradient-to-b from-[#5ac8fa] to-[#0071e3] p-3 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4),0_4px_10px_rgb(0_90_180/0.30)]"><x-icon name="beaker" class="h-6 w-6" /></div>
            <div>
                <p class="stat-label">Tests performed today</p>
                <p class="stat-value">{{ number_format($stats['tests']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Performed test selections</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="rounded-[10px] bg-gradient-to-b from-[#bf5af2] to-[#8944e8] p-3 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4),0_4px_10px_rgb(120_50_200/0.30)]"><x-icon name="users" class="h-6 w-6" /></div>
            <div>
                <p class="stat-label">Patients served today</p>
                <p class="stat-value">{{ number_format($stats['patients']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Unique patients billed</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="rounded-[10px] bg-gradient-to-b from-[#ff9f0a] to-[#ff6b00] p-3 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4),0_4px_10px_rgb(220_110_0/0.30)]"><x-icon name="receipt" class="h-6 w-6" /></div>
            <div>
                <p class="stat-label">Bills generated today</p>
                <p class="stat-value">{{ number_format($stats['bills']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Completed invoices</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="rounded-[10px] bg-gradient-to-b from-[#32d74b] to-[#1d9e46] p-3 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4),0_4px_10px_rgb(20_140_60/0.30)]"><x-icon name="cash" class="h-6 w-6" /></div>
            <div>
                <p class="stat-label">Revenue collected today</p>
                <p class="stat-value">{{ $currency }} {{ number_format($stats['revenue'], 2) }}</p>
                <p class="mt-1 text-xs text-slate-500">Net of discounts &amp; voids</p>
            </div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Revenue &middot; last 7 days</h3>
                    <p class="text-xs text-slate-500">Completed bills only</p>
                </div>
                @if ($rawMax > 0)
                    <span class="badge-blue">Peak {{ $formatMoney($rawMax) }} &middot; {{ \Illuminate\Support\Carbon::parse($peakDay['date'])->format('D d M') }}</span>
                @else
                    <span class="badge-green">Live from database</span>
                @endif
            </div>
            <div class="p-5">
                <style>
                    /* Dashboard revenue chart: plain CSS (no build step),
                       styled after macOS grouped windows / vibrancy materials:
                       frosted inset panel, hairline grid, pill-shaped
                       system-blue bars with a top highlight like macOS buttons.
                       Dates run down the vertical (Y) axis, money across
                       the horizontal (X) axis -- one row per day, the bar
                       length is proportional to that day's revenue. */
                    .dash-chart { --dc-date: 5.9rem; --dc-value: 7rem; padding: 12px; border: 1px solid rgb(0 0 0 / .07); border-radius: 10px; background: rgb(255 255 255 / .45); box-shadow: inset 0 1px 0 rgb(255 255 255 / .65), 0 1px 2px rgb(16 16 20 / .04); backdrop-filter: blur(18px) saturate(160%); -webkit-backdrop-filter: blur(18px) saturate(160%); }
                    .dark .dash-chart { background: rgb(255 255 255 / .04); border-color: rgb(255 255 255 / .09); box-shadow: inset 0 1px 0 rgb(255 255 255 / .06), 0 1px 2px rgb(0 0 0 / .25); }
                    .dash-chart-row { display: flex; align-items: center; gap: .5rem; }
                    .dash-chart-headrow { margin-bottom: 6px; }
                    .dash-chart-axis-title { flex: 0 0 var(--dc-date); text-align: right; font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--color-slate-400); }
                    .dash-chart-flex { flex: 1 1 auto; min-width: 0; }
                    .dash-chart-date { flex: 0 0 var(--dc-date); text-align: right; font-size: 11px; font-weight: 500; color: var(--color-slate-500); white-space: nowrap; }
                    .dash-chart-date-today { font-weight: 700; color: var(--color-slate-900); }
                    .dash-chart-date-today::before { content: ''; display: inline-block; width: 6px; height: 6px; border-radius: 999px; background: var(--chart-1); margin-right: 5px; vertical-align: 1px; box-shadow: inset 0 1px 0 rgb(255 255 255 / .4); }
                    .dash-chart-plot { flex: 1 1 auto; min-width: 0; height: 28px; overflow: hidden; border-radius: 6px; border-left: 1px solid var(--chart-grid); background-color: var(--chart-track); background-image: linear-gradient(90deg, var(--chart-grid), var(--chart-grid)), linear-gradient(90deg, var(--chart-grid), var(--chart-grid)), linear-gradient(90deg, var(--chart-grid), var(--chart-grid)), linear-gradient(90deg, var(--chart-grid), var(--chart-grid)); background-size: 1px 100%; background-repeat: no-repeat; background-position: 25% 0, 50% 0, 75% 0, 100% 0; }
                    .dash-chart-bar { height: 12px; margin: 8px 0; border-radius: 999px; background: linear-gradient(180deg, var(--chart-1-hi), var(--chart-1)); box-shadow: inset 0 1px 0 rgb(255 255 255 / .35), inset 0 -1px 0 rgb(0 40 90 / .12), 0 1px 2px rgb(0 60 120 / .18); animation: dash-chart-grow .55s cubic-bezier(.22, 1, .36, 1) both; transition: filter .15s ease, opacity .15s ease; }
                    .dash-chart-bar:hover { filter: brightness(1.08); }
                    .dash-chart-bar-dim { opacity: .45; }
                    .dash-chart-bar-dim:hover { opacity: .75; }
                    @keyframes dash-chart-grow { from { width: 0; } }
                    .dash-chart-value { flex: 0 0 var(--dc-value); font-size: 11px; font-weight: 600; font-variant-numeric: tabular-nums; color: var(--color-slate-700); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                    .dash-chart-ticks { flex: 1 1 auto; min-width: 0; position: relative; height: 18px; border-top: 1px solid var(--chart-grid); }
                    .dash-chart-tick { position: absolute; top: 3px; transform: translateX(-50%); font-size: 10px; color: var(--color-slate-400); white-space: nowrap; font-variant-numeric: tabular-nums; }
                    .dash-chart-tick-first { transform: none; }
                    .dash-chart-tick-last { transform: translateX(-100%); }
                    .dash-chart-x-title { flex: 1 1 auto; min-width: 0; text-align: center; font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--color-slate-400); }
                    .dash-chart-spacer { flex: 0 0 var(--dc-date); }
                    .dash-chart-value-spacer { flex: 0 0 var(--dc-value); }
                </style>

                <div class="dash-chart" role="img" aria-label="Revenue for the last 7 days: dates on the vertical axis, money on the horizontal axis.">
                    <div class="dash-chart-row dash-chart-headrow">
                        <div class="dash-chart-axis-title">Date</div>
                        <div class="dash-chart-flex"></div>
                        <div class="dash-chart-value-spacer"></div>
                    </div>

                    @foreach ($week as $day)
                        <div class="dash-chart-row">
                            <div class="dash-chart-date {{ $loop->last ? 'dash-chart-date-today' : '' }}">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('D d M') }}</div>
                            <div class="dash-chart-plot">
                                <div
                                    class="dash-chart-bar {{ $rawMax > 0 && $day['total'] < $rawMax ? 'dash-chart-bar-dim' : '' }}"
                                    style="width: {{ round(($day['total'] / $axisMax) * 100, 1) }}%"
                                    title="{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d M Y') }}: {{ $formatMoney($day['total']) }}"
                                ></div>
                            </div>
                            <div class="dash-chart-value" title="{{ $formatMoney($day['total']) }}">{{ $formatMoney($day['total']) }}</div>
                        </div>
                    @endforeach

                    <div class="dash-chart-row">
                        <div class="dash-chart-spacer"></div>
                        <div class="dash-chart-ticks">
                            @foreach ($axisTicks as $tickIndex => $fraction)
                                <span class="dash-chart-tick {{ $tickIndex === 0 ? 'dash-chart-tick-first' : ($tickIndex === count($axisTicks) - 1 ? 'dash-chart-tick-last' : '') }}" style="left: {{ $fraction * 100 }}%">{{ $formatAxisMoney($axisMax * $fraction) }}</span>
                            @endforeach
                        </div>
                        <div class="dash-chart-value-spacer"></div>
                    </div>

                    <div class="dash-chart-row">
                        <div class="dash-chart-spacer"></div>
                        <div class="dash-chart-x-title">Money ({{ $currency }})</div>
                        <div class="dash-chart-value-spacer"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Quick access</h3>
            </div>
            <div class="grid gap-2 p-4">
                <a href="{{ route('billing') }}" class="flex items-center gap-3 rounded-[10px] border border-black/[0.07] bg-white/60 p-3 transition hover:bg-white hover:shadow-[0_2px_8px_rgb(0_0_0/0.06)] dark:border-white/10 dark:bg-white/[0.06] dark:hover:bg-white/[0.10] dark:hover:shadow-[0_2px_8px_rgb(0_0_0/0.30)]">
                    <span class="rounded-[9px] bg-gradient-to-b from-[#5ac8fa] to-[#0071e3] p-2 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4)]"><x-icon name="plus" class="h-5 w-5" /></span>
                    <span><span class="block text-sm font-bold text-slate-800">Create new bill</span><span class="text-xs text-slate-500">Patient + tests in one screen</span></span>
                    <x-icon name="chevron-right" class="ml-auto h-4 w-4 text-slate-400" />
                </a>
                <a href="{{ route('bills.index') }}" class="flex items-center gap-3 rounded-[10px] border border-black/[0.07] bg-white/60 p-3 transition hover:bg-white hover:shadow-[0_2px_8px_rgb(0_0_0/0.06)] dark:border-white/10 dark:bg-white/[0.06] dark:hover:bg-white/[0.10] dark:hover:shadow-[0_2px_8px_rgb(0_0_0/0.30)]">
                    <span class="rounded-[9px] bg-gradient-to-b from-[#ff9f0a] to-[#ff6b00] p-2 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4)]"><x-icon name="receipt" class="h-5 w-5" /></span>
                    <span><span class="block text-sm font-bold text-slate-800">Find a bill</span><span class="text-xs text-slate-500">Search, reprint, void</span></span>
                    <x-icon name="chevron-right" class="ml-auto h-4 w-4 text-slate-400" />
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.tests') }}" class="flex items-center gap-3 rounded-[10px] border border-black/[0.07] bg-white/60 p-3 transition hover:bg-white hover:shadow-[0_2px_8px_rgb(0_0_0/0.06)] dark:border-white/10 dark:bg-white/[0.06] dark:hover:bg-white/[0.10] dark:hover:shadow-[0_2px_8px_rgb(0_0_0/0.30)]">
                        <span class="rounded-[9px] bg-gradient-to-b from-[#bf5af2] to-[#8944e8] p-2 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4)]"><x-icon name="beaker" class="h-5 w-5" /></span>
                        <span><span class="block text-sm font-bold text-slate-800">Manage tests &amp; prices</span><span class="text-xs text-slate-500">Add, reorder, deactivate</span></span>
                        <x-icon name="chevron-right" class="ml-auto h-4 w-4 text-slate-400" />
                    </a>
                    <a href="{{ route('admin.printer') }}" class="flex items-center gap-3 rounded-[10px] border border-black/[0.07] bg-white/60 p-3 transition hover:bg-white hover:shadow-[0_2px_8px_rgb(0_0_0/0.06)] dark:border-white/10 dark:bg-white/[0.06] dark:hover:bg-white/[0.10] dark:hover:shadow-[0_2px_8px_rgb(0_0_0/0.30)]">
                        <span class="rounded-[9px] bg-gradient-to-b from-[#ffd60a] to-[#ff9f0a] p-2 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4)]"><x-icon name="printer" class="h-5 w-5" /></span>
                        <span><span class="block text-sm font-bold text-slate-800">Printer &amp; settings</span><span class="text-xs text-slate-500">Test print, paper, encoding</span></span>
                        <x-icon name="chevron-right" class="ml-auto h-4 w-4 text-slate-400" />
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Recent transactions</h3>
                <p class="text-xs text-slate-500">Latest bills across the laboratory</p>
            </div>
            <a href="{{ route('bills.index') }}" class="btn-secondary btn-sm">View all</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Patient</th>
                        <th>Tests</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Operator</th>
                        <th>Time</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recent as $bill)
                        <tr>
                            <td class="font-mono text-xs font-bold text-slate-700">{{ $bill->invoice_number }}</td>
                            <td>
                                <p class="font-semibold text-slate-800">{{ $bill->patient_name }}</p>
                                <p class="text-xs text-slate-500">{{ $bill->patient_phone ?: 'No phone' }}</p>
                            </td>
                            <td>{{ $bill->items->where('is_billed', true)->count() }}</td>
                            <td class="font-bold text-slate-900">{{ $currency }} {{ number_format((float) $bill->grand_total, 2) }}</td>
                            <td class="capitalize">{{ $bill->payment_method }}</td>
                            <td>
                                @if ($bill->isVoided())
                                    <span class="badge-red">Voided</span>
                                @elseif ($bill->payment_status === 'paid')
                                    <span class="badge-green">Paid</span>
                                @elseif ($bill->payment_status === 'partial')
                                    <span class="badge-amber">Partial</span>
                                @else
                                    <span class="badge-slate">Unpaid</span>
                                @endif
                            </td>
                            <td class="text-xs">{{ $bill->user?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap text-xs text-slate-500">{{ $bill->billed_at?->format('d M, H:i') }}</td>
                            <td class="text-right">
                                <a href="{{ route('bills.show', $bill) }}" class="btn-ghost btn-sm">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-sm text-slate-500">No bills yet. Create your first bill from the billing counter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
