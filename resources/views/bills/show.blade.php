@component('layouts.app', ['title' => 'Bill '.$bill->invoice_number])
    @php
        $currency = $company->currency_symbol ?: 'Rs.';
        $printerSetting = app(\App\Services\SettingsService::class)->printer();
        $direct = in_array($printerSetting->connection_type, ['windows', 'network', 'serial'], true);
        $money = fn ($value) => $currency.' '.number_format((float) $value, 2);
        $printConfig = [
            'serverUrl' => route('bills.print', $bill),
            'bytesUrl' => route('bills.escpos', $bill),
            'dataUrl' => route('bills.receipt-data', $bill),
            'rasterUrl' => route('bills.print-raster', $bill),
            'logUrl' => route('bills.print-log', $bill),
            'browserUrl' => route('bills.receipt', $bill),
            'direct' => $direct,
            'autoPrint' => false,
        ];
    @endphp

    <div class="mx-auto max-w-5xl space-y-5" x-data='thermalPrintPanel({{ Illuminate\Support\Js::from($printConfig) }})'>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('bills.index') }}" class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-brand-700">
                    <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to transactions
                </a>
                <h2 class="mt-2 flex items-center gap-3 text-2xl font-black tracking-tight text-slate-900">
                    {{ $bill->invoice_number }}
                    @if ($bill->isVoided())
                        <span class="badge-red">Cancelled</span>
                    @else
                        <span class="badge-green">Completed</span>
                    @endif
                </h2>
                <p class="text-sm text-slate-500">{{ $bill->billed_at?->format('l, d F Y \a\t H:i') }} &middot; created by {{ $bill->user?->name ?? 'Unknown' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn-primary" x-on:click="printNow()" x-bind:disabled="printing">
                    <x-icon name="printer" class="h-4 w-4" />
                    <span x-text="printing ? 'Printing...' : 'Print receipt'"></span>
                </button>
                <a href="{{ route('bills.receipt', $bill) }}" target="_blank" class="btn-secondary">
                    <x-icon name="print" class="h-4 w-4" /> Browser print
                </a>
            </div>
        </div>

        <div x-show="message" x-cloak class="rounded-lg border px-4 py-3 text-sm font-medium" :class="ok ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800'">
            <span x-text="message"></span>
        </div>

        <div class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2 text-sm">
                <span class="h-2.5 w-2.5 rounded-full" :class="thermal.connected ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                <span class="font-semibold text-slate-700" x-text="thermal.connected ? (thermal.name + ' via ' + thermal.transport) : (thermal.paired ? (thermal.name + ' (' + thermal.transport + ') ready') : 'Printer saved in Configuration')"></span>
            </div>
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin.printer') }}" class="btn-ghost btn-sm">
                    <x-icon name="printer" class="h-4 w-4" /> Printer setup
                </a>
            @endif
        </div>

        @if ($bill->isVoided())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4">
                <div class="flex items-start gap-3">
                    <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
                    <div>
                        <p class="font-bold text-rose-900">This bill was cancelled on {{ $bill->voided_at?->format('d M Y, H:i') }} by {{ $bill->voidedBy?->name ?? 'an administrator' }}.</p>
                        <p class="mt-1 text-sm text-rose-800">Reason: {{ $bill->void_reason ?: 'Not recorded' }}</p>
                        <p class="mt-1 text-xs text-rose-600">The record is preserved for audit and reporting; it is excluded from revenue.</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid gap-5 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Tests on this bill</h3>
                        <p class="text-xs text-slate-500">Prices are frozen snapshots from the time of billing.</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Test</th>
                                <th class="text-right">Price</th>
                                <th class="text-center">Performed</th>
                                <th class="text-center">Verified</th>
                                <th class="text-center">Billed</th>
                                <th class="text-right">Line total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bill->items as $item)
                                <tr class="{{ $item->is_billed ? '' : 'bg-slate-50/80 text-slate-400' }}">
                                    <td>
                                        <p class="font-semibold {{ $item->is_billed ? 'text-slate-800' : 'text-slate-500' }}">{{ $item->test_name }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $item->test_code ?: '—' }} @if($item->category) &middot; {{ $item->category }} @endif</p>
                                    </td>
                                    <td class="text-right">{{ $money($item->unit_price) }}</td>
                                    <td class="text-center">
                                        @if ($item->performed)<span class="text-emerald-600">✓</span>@else<span class="text-slate-300">—</span>@endif
                                    </td>
                                    <td class="text-center">
                                        @if ($item->verified)<span class="text-emerald-600">✓</span>@else<span class="text-slate-300">—</span>@endif
                                    </td>
                                    <td class="text-center">
                                        @if ($item->is_billed)<span class="badge-green">Yes</span>@else<span class="badge-slate">No</span>@endif
                                    </td>
                                    <td class="text-right font-bold">{{ $money($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 p-5">
                    <div class="ml-auto max-w-sm space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-semibold">{{ $money($bill->subtotal) }}</span></div>
                        @if ((float) $bill->discount_amount > 0)
                            <div class="flex justify-between text-emerald-700">
                                <span>Discount {{ $bill->discount_type === 'percent' ? '('.$bill->discount_value.'%)' : '' }}</span>
                                <span class="font-semibold">- {{ $money($bill->discount_amount) }}</span>
                            </div>
                        @endif
                        <div class="flex items-end justify-between border-t border-dashed border-slate-300 pt-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Grand total</span>
                            <span class="text-2xl font-black text-brand-800">{{ $money($bill->grand_total) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Patient</h3></div>
                    <dl class="space-y-3 p-5 text-sm">
                        <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Name</dt><dd class="font-semibold text-slate-800">{{ $bill->patient_name }}</dd></div>
                        <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Phone</dt><dd class="text-slate-700">{{ $bill->patient_phone ?: '—' }}</dd></div>
                        <div class="grid grid-cols-2 gap-2">
                            <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Age</dt><dd class="text-slate-700">{{ $bill->patient_age ?? '—' }}</dd></div>
                            <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sex</dt><dd class="text-slate-700">{{ $bill->patient_sex ?? '—' }}</dd></div>
                        </div>
                        <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Address</dt><dd class="text-slate-700">{{ $bill->patient_address ?: '—' }}</dd></div>
                    </dl>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Payment</h3></div>
                    <dl class="space-y-3 p-5 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-500">Method</dt><dd class="font-semibold capitalize text-slate-800">{{ $bill->payment_method }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd class="capitalize font-semibold {{ $bill->payment_status === 'paid' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $bill->payment_status }}</dd></div>
                        @foreach ($bill->payments as $payment)
                            <div class="flex justify-between text-xs text-slate-500"><dt>Received {{ $payment->paid_at?->format('d M, H:i') }}</dt><dd>{{ $money($payment->amount) }}</dd></div>
                        @endforeach
                        @if ($bill->notes)
                            <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Notes</dt><dd class="mt-1 text-slate-700">{{ $bill->notes }}</dd></div>
                        @endif
                    </dl>
                </div>

                <div class="card p-5">
                    <h4 class="text-sm font-bold text-slate-800">Status counts</h4>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-center">
                        <div class="rounded-lg bg-brand-50 p-3"><p class="text-2xl font-black text-brand-800">{{ $bill->performed_count }}</p><p class="text-[10px] font-bold uppercase tracking-wider text-brand-700">Performed</p></div>
                        <div class="rounded-lg bg-emerald-50 p-3"><p class="text-2xl font-black text-emerald-800">{{ $bill->verified_count }}</p><p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Verified</p></div>
                    </div>
                    @if (auth()->user()->isAdmin() && ! $bill->isVoided())
                        <a href="{{ route('bills.index', ['q' => $bill->invoice_number]) }}" class="btn-ghost mt-3 w-full text-xs text-rose-600">Cancel this bill from the transactions list</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endcomponent
