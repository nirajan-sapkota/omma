@php
    $currency = $company->currency_symbol ?: 'Rs.';
    $printerSetting = app(\App\Services\SettingsService::class)->printer();
    $printDirect = in_array($printerSetting->connection_type, ['windows', 'network', 'serial'], true);
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-700">Transaction history</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Bills &amp; receipts</h2>
            <p class="text-sm text-slate-500">Search, inspect, reprint or cancel bills. Financial records are never deleted.</p>
        </div>
        <a href="{{ route('billing') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" /> New bill
        </a>
    </div>

    @if ($errors->has('void_reason') || $errors->has('delete'))
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800.5">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="border-b border-slate-200 p-4">
            <div class="grid gap-2 lg:grid-cols-[1fr_150px_150px_150px_140px_120px_auto]">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
                    <input type="search" class="input pl-9" wire:model.live.debounce.300ms="search" placeholder="Invoice, patient name or phone...">
                </div>
                <select class="select" wire:model.live="status" aria-label="Bill status">
                    <option value="">All statuses</option>
                    <option value="completed">Completed</option>
                    <option value="voided">Cancelled</option>
                </select>
                <select class="select" wire:model.live="paymentStatus" aria-label="Payment status">
                    <option value="">All payments</option>
                    <option value="paid">Paid</option>
                    <option value="unpaid">Unpaid</option>
                    <option value="partial">Partial</option>
                </select>
                <input type="date" class="input" wire:model.live="dateFrom" aria-label="From date">
                <input type="date" class="input" wire:model.live="dateTo" aria-label="To date">
                <select class="select" wire:model.live="perPage" aria-label="Rows per page">
                    <option value="15">15 / page</option>
                    <option value="30">30 / page</option>
                    <option value="50">50 / page</option>
                </select>
                <button type="button" class="btn-secondary" wire:click="clearFilters">
                    <x-icon name="refresh" class="h-4 w-4" /> Reset
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Date &amp; time</th>
                        <th>Patient</th>
                        <th>Tests</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Operator</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bills as $bill)
                        <tr wire:key="bill-{{ $bill->id }}">
                            <td>
                                <a href="{{ route('bills.show', $bill) }}" class="font-mono text-xs font-bold text-brand-700 hover:underline">{{ $bill->invoice_number }}</a>
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-600">{{ $bill->billed_at?->format('d M Y, H:i') }}</td>
                            <td>
                                <p class="font-semibold text-slate-800">{{ $bill->patient_name }}</p>
                                <p class="text-xs text-slate-500">{{ $bill->patient_phone ?: '—' }}</p>
                            </td>
                            <td>
                                <span class="font-semibold text-slate-700">{{ $bill->items->where('is_billed', true)->count() }}</span>
                                <span class="text-xs text-slate-500">billed</span>
                                <p class="max-w-[220px] truncate text-[11px] text-slate-400">{{ $bill->items->where('is_billed', true)->pluck('test_name')->implode(', ') }}</p>
                            </td>
                            <td class="whitespace-nowrap font-bold text-slate-900">{{ $currency }} {{ number_format((float) $bill->grand_total, 2) }}</td>
                            <td>
                                <p class="text-xs font-semibold capitalize text-slate-700">{{ $bill->payment_method }}</p>
                                @if ($bill->payment_status === 'paid')
                                    <span class="badge-green mt-1">Paid</span>
                                @elseif ($bill->payment_status === 'partial')
                                    <span class="badge-amber mt-1">Partial</span>
                                @else
                                    <span class="badge-slate mt-1">Unpaid</span>
                                @endif
                            </td>
                            <td>
                                @if ($bill->isVoided())
                                    <span class="badge-red">Cancelled</span>
                                @else
                                    <span class="badge-green">Completed</span>
                                @endif
                            </td>
                            <td class="text-xs text-slate-600">{{ $bill->user?->name ?? '—' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('bills.show', $bill) }}" class="btn-ghost btn-sm" title="View bill">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    <a href="{{ route('bills.receipt', $bill) }}" target="_blank" class="btn-ghost btn-sm" title="Open browser receipt">
                                        <x-icon name="print" class="h-4 w-4" />
                                    </a>
                                    <div
                                        x-data='thermalPrintPanel({{ Illuminate\Support\Js::from([
                                            'serverUrl' => route('bills.print', $bill),
                                            'bytesUrl' => route('bills.escpos', $bill),
                                            'dataUrl' => route('bills.receipt-data', $bill),
                                            'rasterUrl' => route('bills.print-raster', $bill),
                                            'logUrl' => route('bills.print-log', $bill),
                                            'browserUrl' => route('bills.receipt', $bill),
                                            'direct' => $printDirect,
                                            'autoPrint' => false,
                                        ]) }})'
                                        class="relative"
                                    >
                                        <button type="button" class="btn-ghost btn-sm" x-on:click="printNow()" x-bind:disabled="printing" title="Reprint on thermal printer">
                                            <x-icon name="printer" class="h-4 w-4" />
                                        </button>
                                        <p x-show="message" x-cloak x-text="message" class="absolute right-0 top-full z-20 mt-1 w-64 rounded-lg border bg-white px-2 py-1 text-left text-[11px] font-medium shadow-lg" :class="ok ? 'border-emerald-200 text-emerald-700' : 'border-rose-200 text-rose-700'"></p>
                                    </div>
                                    @if (auth()->user()->isAdmin() && ! $bill->isVoided())
                                        <button type="button" wire:click="openVoid({{ $bill->id }})" class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50" title="Cancel bill">
                                            <x-icon name="x" class="h-4 w-4" />
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center">
                                <p class="font-semibold text-slate-700">No bills match these filters.</p>
                                <p class="mt-1 text-xs text-slate-500">Try widening the date range or clearing the search.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">
                Showing {{ $bills->firstItem() ?? 0 }}–{{ $bills->lastItem() ?? 0 }} of {{ $bills->total() }} bills
            </p>
            {{ $bills->links() }}
        </div>
    </div>

    @if ($voidingBill)
        <div class="modal-backdrop" wire:click="closeVoid"></div>
        <div class="modal-panel" role="dialog" aria-modal="true">
            <form wire:submit="voidBill">
                <div class="flex items-start gap-3">
                    <div class="rounded-full bg-rose-100 p-2 text-rose-600"><x-icon name="warning" class="h-6 w-6" /></div>
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Cancel bill {{ $voidingBill->invoice_number }}?</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $voidingBill->patient_name }} &middot; {{ $currency }} {{ number_format((float) $voidingBill->grand_total, 2) }}
                        </p>
                    </div>
                </div>

                <div class="mt-5">
                    <label class="label" for="void_reason">Cancellation reason <span class="text-rose-500">*</span></label>
                    <textarea id="void_reason" rows="3" class="input" wire:model="void_reason" placeholder="Explain why this bill is being cancelled. This is permanently recorded."></textarea>
                    @error('void_reason') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    The bill is not deleted. It remains in history with a cancelled status and the reason, billing user and time.
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" wire:click="closeVoid">Keep bill</button>
                    <button type="submit" class="btn-danger">
                        <x-icon name="x" class="h-4 w-4" /> Cancel this bill
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
