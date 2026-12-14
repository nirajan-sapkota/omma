<div class="space-y-5" x-on:keydown.ctrl.enter.window.prevent="$wire.save()">
    @if ($createdBill)
        @php
            $receiptConfig = [
                'serverUrl' => $createdBill['print_url'],
                'bytesUrl' => $createdBill['bytes_url'],
                'dataUrl' => $createdBill['data_url'],
                'rasterUrl' => $createdBill['raster_url'],
                'logUrl' => $createdBill['log_url'],
                'browserUrl' => $createdBill['browser_url'],
                'autoPrint' => $createdBill['auto_print'],
                'direct' => $createdBill['direct_print'],
            ];
        @endphp

        <div
            class="mx-auto max-w-3xl"
            x-data='receiptPanel({{ Illuminate\Support\Js::from($receiptConfig) }})'
            x-init="init()"
        >
            <div class="card overflow-hidden">
                <div class="bg-gradient-to-br from-emerald-600 to-brand-700 p-8 text-center text-white">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/15 ring-4 ring-white/20">
                        <x-icon name="check" class="h-8 w-8" />
                    </div>
                    <h2 class="mt-4 text-2xl font-black">Bill generated successfully</h2>
                    <p class="mt-1 text-sm text-emerald-100">Invoice {{ $createdBill['invoice'] }} &middot; {{ $createdBill['currency'] }} {{ number_format($createdBill['total'], 2) }}</p>
                </div>

                <div class="space-y-5 p-6">
                    <div x-show="message" x-cloak class="rounded-lg border px-4 py-3 text-sm font-medium" :class="messageType === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : (messageType === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-sky-200 bg-sky-50 text-sky-800')">
                        <span x-text="message"></span>
                    </div>

                    <div class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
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

                    <p class="text-[11px] leading-relaxed text-slate-500">
                        Receipts use the printer saved in <strong>Configuration → Thermal Printer</strong>. USB printers reconnect automatically, so there is no print dialog and no need to connect before every bill.
                    </p>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <button type="button" class="btn-primary py-3 text-base" x-on:click="printNow()" x-bind:disabled="printing">
                            <x-icon name="printer" class="h-5 w-5" />
                            <span x-text="printing ? 'Printing...' : 'Print receipt'"></span>
                        </button>
                        <a :href="config.browserUrl" target="_blank" class="btn-secondary py-3 text-base">
                            <x-icon name="print" class="h-5 w-5" /> Browser print
                        </a>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3">
                        <a href="{{ $createdBill['view_url'] }}" class="btn-secondary">
                            <x-icon name="eye" class="h-4 w-4" /> View bill
                        </a>
                        <button type="button" wire:click="startNew" class="btn-success sm:col-span-2">
                            <x-icon name="plus" class="h-4 w-4" /> Start next bill (F2)
                        </button>
                    </div>

                    <p class="text-center text-xs text-slate-500">
                        The bill is saved in the local database. You can reprint it any time from Bills &amp; Transactions.
                    </p>
                </div>
            </div>
        </div>
    @else
        <form wire:submit="save" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_390px]">
            <div class="min-w-0 space-y-5">
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Patient information</h2>
                            <p class="text-xs text-slate-500">Name is required. Everything else is optional.</p>
                        </div>
                        <span class="badge-blue">Step 1</span>
                    </div>
                    <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="sm:col-span-2">
                            <label class="label" for="patient_name">Patient name <span class="text-rose-500">*</span></label>
                            <input id="patient_name" data-patient-name type="text" class="input text-base font-semibold" wire:model.blur="patient_name" placeholder="Full name" autofocus autocomplete="off">
                            @error('patient_name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="label" for="patient_phone">Phone number</label>
                            <div class="flex gap-1">
                                <input id="patient_phone" type="text" class="input" wire:model.blur="patient_phone" wire:blur="lookupPatient" placeholder="98XXXXXXXX" autocomplete="off">
                                <button type="button" class="btn-secondary px-2.5" wire:click="lookupPatient" title="Find existing patient by phone">
                                    <x-icon name="search" class="h-4 w-4" />
                                </button>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-400">Finds existing patient details automatically.</p>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="label" for="patient_age">Age</label>
                                <input id="patient_age" type="number" min="0" max="130" class="input" wire:model.blur="patient_age" placeholder="Yrs">
                                @error('patient_age') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="label" for="patient_sex">Sex</label>
                                <select id="patient_sex" class="select" wire:model="patient_sex">
                                    <option value="">—</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="label" for="patient_address">Address</label>
                            <input id="patient_address" type="text" class="input" wire:model.blur="patient_address" placeholder="City / area (optional)" autocomplete="off">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="label" for="bill_date">Bill date</label>
                            <input id="bill_date" type="date" class="input" wire:model="date" @disabled(! auth()->user()->isAdmin())>
                            <p class="mt-1 text-[11px] text-slate-400">
                                @if (auth()->user()->isAdmin())
                                    Administrators may back-date a bill. Time is recorded automatically.
                                @else
                                    Automatically set to today. Only administrators can change it.
                                @endif
                            </p>
                            @error('date') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Select tests</h2>
                            <p class="text-xs text-slate-500">
                                Tick <strong class="text-brand-700">Performed</strong> to bill the test. Tick <strong class="text-emerald-700">Verified</strong> when the report is checked.
                            </p>
                        </div>
                        <span class="badge-blue">Step 2</span>
                    </div>

                    <div class="border-b border-slate-200 bg-slate-50/70 p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="relative min-w-[220px] flex-1">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
                                <input data-test-search type="search" class="input pl-9" wire:model.live.debounce.250ms="testSearch" wire:keydown.enter.prevent="selectFirstFiltered" placeholder="Search test name, code or category... (F4)">
                            </div>
                            <select class="select w-auto min-w-[170px]" wire:model.live="categoryId">
                                <option value="">All categories</option>
                                @foreach ($this->categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <span class="rounded-lg bg-white px-3 py-2 text-xs font-semibold text-slate-500 ring-1 ring-slate-200">
                                {{ $this->tests->count() }} active tests
                            </span>
                            @if (count($this->selectedIds) > 0)
                                <button type="button" class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50" wire:click="clearSelection">
                                    <x-icon name="x" class="h-4 w-4" /> Clear selection
                                </button>
                            @endif
                        </div>

                        <div class="mt-2 flex flex-wrap items-center gap-x-5 gap-y-1 text-[11px] text-slate-500">
                            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-brand-600"></span> Performed</span>
                            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-600"></span> Verified</span>
                            <span class="font-semibold text-slate-600">
                                Billing rule:
                                @if ($this->billingRule() === 'verified')
                                    verified tests are billed
                                @elseif ($this->billingRule() === 'either')
                                    performed or verified tests are billed
                                @else
                                    performed tests are billed
                                @endif
                            </span>
                        </div>
                    </div>

                    @error('items') <div class="mx-4 mt-4 rounded-lg bg-rose-50 px-4 py-2 text-sm font-medium text-rose-700">{{ $message }}</div> @enderror

                    <div class="max-h-[460px] overflow-y-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="sticky top-0 z-10 bg-slate-100/95 backdrop-blur">
                                <tr class="text-[11px] uppercase tracking-wider text-slate-500">
                                    <th class="px-4 py-2.5 font-bold">Laboratory test</th>
                                    <th class="w-24 px-2 py-2.5 text-right font-bold">Price</th>
                                    <th class="w-28 px-2 py-2.5 text-center font-bold text-brand-700">Performed</th>
                                    <th class="w-24 px-2 py-2.5 text-center font-bold text-emerald-700">Verified</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->tests as $test)
                                    @php
                                        $isPerformed = in_array($test->id, array_map('intval', $performed), true);
                                        $isVerified = in_array($test->id, array_map('intval', $verified), true);
                                    @endphp
                                    <tr wire:key="test-row-{{ $test->id }}" class="border-b border-slate-100 transition {{ $isPerformed ? 'bg-brand-50/60' : ($isVerified ? 'bg-emerald-50/40' : 'hover:bg-slate-50') }}">
                                        <td class="px-4 py-2.5">
                                            <div class="flex items-center gap-2">
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-slate-800">{{ $test->name }}</p>
                                                    <p class="mt-0.5 flex items-center gap-2 text-[11px] text-slate-500">
                                                        @if ($test->code)<span class="font-mono">{{ $test->code }}</span>@endif
                                                        @if ($test->category)<span class="rounded bg-slate-100 px-1.5 py-0.5">{{ $test->category->name }}</span>@endif
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-2 py-2.5 text-right font-bold text-slate-700">{{ $currency }} {{ number_format((float) $test->price, 2) }}</td>
                                        <td class="px-2 py-2.5 text-center">
                                            <label class="inline-flex cursor-pointer items-center justify-center p-1">
                                                <input type="checkbox" class="test-checkbox" wire:model.live="performed" value="{{ $test->id }}" aria-label="Performed: {{ $test->name }}">
                                            </label>
                                        </td>
                                        <td class="px-2 py-2.5 text-center">
                                            <label class="inline-flex cursor-pointer items-center justify-center p-1">
                                                <input type="checkbox" class="test-checkbox" style="accent-color:#059669" wire:model.live="verified" value="{{ $test->id }}" aria-label="Verified: {{ $test->name }}">
                                            </label>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-12 text-center">
                                            <div class="mx-auto flex max-w-sm flex-col items-center">
                                                <div class="rounded-full bg-slate-100 p-3 text-slate-400"><x-icon name="beaker" class="h-7 w-7" /></div>
                                                <p class="mt-3 font-semibold text-slate-700">No tests found</p>
                                                <p class="mt-1 text-xs text-slate-500">
                                                    {{ $testSearch !== '' || $categoryId !== '' ? 'Try a different search or category.' : 'Ask an administrator to add active laboratory tests with prices.' }}
                                                </p>
                                                @if (auth()->user()->isAdmin())
                                                    <a href="{{ route('admin.tests') }}" class="btn-secondary btn-sm mt-3">Manage tests</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-xs text-slate-500">
                        <span>Click a checkbox to update the bill instantly. Press <kbd class="rounded border bg-slate-50 px-1.5 py-0.5 font-mono text-[10px]">Enter</kbd> in search to tick the first result.</span>
                        <span wire:loading class="inline-flex items-center gap-1 font-semibold text-brand-700">
                            <span class="h-3 w-3 animate-spin rounded-full border-2 border-brand-600 border-t-transparent"></span> Updating...
                        </span>
                    </div>
                </div>
            </div>

            <aside class="min-w-0">
                <div class="sticky top-20 space-y-4">
                    <div class="card overflow-hidden">
                        <div class="flex items-center justify-between bg-ink-900 px-5 py-4 text-white">
                            <div>
                                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-300">Bill summary</h2>
                                <p class="text-xs text-slate-400">Updates automatically</p>
                            </div>
                            <div class="text-right">
                                <p class="text-2xl font-black leading-none">{{ $this->billableCount }}</p>
                                <p class="text-[10px] uppercase tracking-wider text-slate-400">Billed tests</p>
                            </div>
                        </div>

                        <div class="max-h-56 overflow-y-auto border-b border-slate-200">
                            @forelse ($this->selectedLines as $line)
                                <div wire:key="selected-{{ $line['id'] }}" class="flex items-start gap-2 border-b border-slate-100 px-4 py-2.5 last:border-0 {{ $line['is_billed'] ? '' : 'bg-slate-50/70' }}">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold {{ $line['is_billed'] ? 'text-slate-800' : 'text-slate-400' }}">{{ $line['name'] }}</p>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @if ($line['performed'])<span class="badge bg-brand-100 text-brand-800">Performed</span>@endif
                                            @if ($line['verified'])<span class="badge bg-emerald-100 text-emerald-800">Verified</span>@endif
                                            @if (! $line['is_billed'])<span class="badge bg-amber-100 text-amber-800">Not billed</span>@endif
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="whitespace-nowrap text-sm font-bold {{ $line['is_billed'] ? 'text-slate-800' : 'text-slate-400 line-through' }}">{{ number_format($line['price'], 2) }}</p>
                                        <button type="button" wire:click="removeTest({{ $line['id'] }})" class="mt-1 text-[10px] font-semibold text-slate-400 hover:text-rose-600">Remove</button>
                                    </div>
                                </div>
                            @empty
                                <div class="px-4 py-8 text-center text-xs text-slate-500">
                                    No tests selected.<br>Use the tick boxes on the left.
                                </div>
                            @endforelse
                        </div>

                        <div class="space-y-3 p-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-500">Subtotal</span>
                                <span class="font-bold text-slate-800">{{ $currency }} <span class="tabular-nums">{{ number_format($this->subtotal, 2) }}</span></span>
                            </div>

                            <div class="grid grid-cols-[110px_1fr] gap-2">
                                <select class="select py-2 text-xs" wire:model.live="discount_type" aria-label="Discount type">
                                    <option value="none">No discount</option>
                                    <option value="fixed">Fixed</option>
                                    <option value="percent">Percent</option>
                                </select>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" class="input py-2 pr-9 text-sm" wire:model.live.debounce.250ms="discount_value" @disabled($discount_type === 'none') placeholder="0.00" aria-label="Discount value">
                                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-bold text-slate-400">{{ $discount_type === 'percent' ? '%' : $currency }}</span>
                                </div>
                            </div>
                            @error('discount_value') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror

                            @if ($this->discountAmount > 0)
                                <div class="flex items-center justify-between text-sm text-emerald-700">
                                    <span>Discount</span>
                                    <span class="font-bold">- {{ $currency }} {{ number_format($this->discountAmount, 2) }}</span>
                                </div>
                            @endif

                            <div class="flex items-end justify-between border-t border-dashed border-slate-300 pt-3">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Grand total</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $this->performedCount }} performed &middot; {{ $this->verifiedCount }} verified</p>
                                </div>
                                <p class="text-3xl font-black tracking-tight text-brand-800">{{ $currency }} {{ number_format($this->grandTotal, 2) }}</p>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="label" for="payment_method">Payment</label>
                                    <select id="payment_method" class="select py-2 text-sm" wire:model.live="payment_method">
                                        <option value="cash">Cash</option>
                                        <option value="card">Card</option>
                                        <option value="online">Online</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="label" for="payment_status">Status</label>
                                    <select id="payment_status" class="select py-2 text-sm" wire:model.live="payment_status">
                                        <option value="paid">Paid</option>
                                        <option value="unpaid">Unpaid</option>
                                        <option value="partial">Partial</option>
                                    </select>
                                </div>
                            </div>

                            @if ($payment_status === 'partial')
                                <div>
                                    <label class="label" for="paid_amount">Amount received</label>
                                    <input id="paid_amount" type="number" step="0.01" min="0" class="input py-2 text-sm" wire:model.blur="paid_amount">
                                </div>
                            @endif

                            <div>
                                <label class="label" for="notes">Notes <span class="text-slate-400">(optional)</span></label>
                                <textarea id="notes" rows="2" class="input py-2 text-sm" wire:model.blur="notes" placeholder="Reference / remarks"></textarea>
                            </div>

                            @if ($this->billableCount === 0)
                                <div class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
                                    Tick at least one test as <strong>Performed</strong> to generate a bill.
                                </div>
                            @endif

                            <button type="submit" class="btn-primary w-full py-3 text-base" wire:loading.attr="disabled" wire:target="save" @disabled($this->billableCount === 0)>
                                <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">
                                    <x-icon name="receipt" class="h-5 w-5" /> Generate bill
                                </span>
                                <span wire:loading wire:target="save" class="inline-flex items-center gap-2">
                                    <span class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span> Saving...
                                </span>
                            </button>
                            <p class="text-center text-[11px] text-slate-400">Ctrl + Enter to generate &middot; F2 patient &middot; F4 tests</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white/60 px-4 py-3 text-[11px] leading-relaxed text-slate-500">
                        <p class="font-bold text-slate-600">Two-tick workflow</p>
                        <p class="mt-1">Only <strong>Performed</strong> ticks add money to the bill (rule: {{ $this->billingRule() }}). Verified is a separate quality status and never charges twice.</p>
                    </div>
                </div>
            </aside>
        </form>
    @endif
</div>
