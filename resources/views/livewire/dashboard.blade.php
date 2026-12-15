@php
    $currency = $company->currency_symbol ?: 'Rs.';
    $maxBar = max(1, collect($week)->max('total'));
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
                <span class="badge-green">Live from database</span>
            </div>
            <div class="p-5">
                <div class="flex h-48 items-end gap-3">
                    @foreach ($week as $day)
                        <div class="group flex flex-1 flex-col items-center gap-2">
                            <div class="relative flex w-full flex-1 items-end">
                                <div
                                    class="w-full rounded-t-[6px] shadow-[inset_0_1px_0_rgb(255_255_255/0.35)] transition-all duration-300 group-hover:brightness-110"
                                    style="height: {{ max(4, round(($day['total'] / $maxBar) * 100)) }}%;background:linear-gradient(180deg,var(--chart-1-hi),var(--chart-1))"
                                    title="{{ $day['date'] }}: {{ $currency }} {{ number_format($day['total'], 2) }}"
                                ></div>
                            </div>
                            <div class="text-center">
                                <p class="text-[11px] font-bold uppercase text-slate-500">{{ $day['label'] }}</p>
                                <p class="text-[10px] text-slate-400">{{ number_format($day['total'], 0) }}</p>
                            </div>
                        </div>
                    @endforeach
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
