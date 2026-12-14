<div class="space-y-5" wire:init="checkBridge">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-700">Configuration</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Thermal POS printer</h2>
            <p class="text-sm text-slate-500">Choose the printer bills go to once, then pair it here. Receipts print with the same layout as the browser receipt page.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" wire:click="checkBridge" class="btn-secondary">
                <x-icon name="refresh" class="h-4 w-4" /> Check bridge
            </button>
            <button type="submit" form="printer-form" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" /> Save printer
            </button>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        <div class="card flex items-center gap-3 p-4">
            <span class="flex h-3 w-3 {{ $bridgeOnline ? 'bg-emerald-500' : 'bg-rose-500' }} rounded-full"></span>
            <div>
                <p class="text-sm font-bold text-slate-800">Print bridge {{ $bridgeOnline ? 'online' : 'offline' }}</p>
                <p class="text-xs text-slate-500">{{ config('printing.bridge_url') }}</p>
            </div>
        </div>
        <div class="card p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Detected Windows printers</p>
            <p class="mt-1 text-sm font-semibold text-slate-800">{{ count($bridgePrinters) }} found</p>
        </div>
        <div class="card p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Current profile</p>
            <p class="mt-1 text-sm font-semibold text-slate-800">{{ $brand }} / {{ $model }}</p>
        </div>
    </div>

    @if (! $bridgeOnline)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
            <div class="flex items-start gap-3">
                <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0" />
                <div>
                    <p class="font-bold">Print bridge offline.</p>
                    <p class="mt-1">USB printers installed in Windows still print through the spooler fallback, and network printers print directly over TCP. The bridge is only needed for serial/COM printers, or when this app runs on a different machine than the printer.</p>
                </div>
            </div>
        </div>
    @endif

    @if (count($bridgePrinters) > 0)
        <div class="rounded-lg border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600">
            <span class="font-bold text-slate-700">Detected printers:</span>
            {{ implode(', ', $bridgePrinters) }}
        </div>
    @endif

    <form id="printer-form" wire:submit="save" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_380px]">
        <datalist id="printerNames">
            @foreach ($bridgePrinters as $printerName)
                <option value="{{ $printerName }}"></option>
            @endforeach
        </datalist>

        <div class="space-y-5">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Bills print to</h3>
                        <p class="text-xs text-slate-500">Saved once. Every bill reuses this choice, without reconnecting.</p>
                    </div>
                </div>
                <div class="space-y-4 p-5">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $bill_target === 'thermal' ? 'border-brand-600 bg-brand-50 ring-1 ring-brand-600' : 'border-slate-200 bg-white hover:bg-slate-50' }}">
                            <input type="radio" class="mt-0.5 h-4 w-4 text-brand-700" wire:model.live="bill_target" value="thermal">
                            <span>
                                <span class="block text-sm font-bold text-slate-800">Thermal receipt printer</span>
                                <span class="mt-0.5 block text-[11px] leading-relaxed text-slate-500">ESC/POS receipt on 58mm or 80mm paper, using the connection below.</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $bill_target === 'label' ? 'border-brand-600 bg-brand-50 ring-1 ring-brand-600' : 'border-slate-200 bg-white hover:bg-slate-50' }}">
                            <input type="radio" class="mt-0.5 h-4 w-4 text-brand-700" wire:model.live="bill_target" value="label">
                            <span>
                                <span class="block text-sm font-bold text-slate-800">Label printer</span>
                                <span class="mt-0.5 block text-[11px] leading-relaxed text-slate-500">TSPL label printer installed in Windows. The receipt is sent as a bitmap.</span>
                            </span>
                        </label>
                    </div>

                    @if ($bill_target === 'label')
                        <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label class="label" for="label_printer_name">Label printer queue <span class="text-rose-500">*</span></label>
                                <input id="label_printer_name" list="printerNames" type="text" class="input" wire:model="label_printer_name" placeholder="POS-9220-L">
                                <p class="mt-1 text-[11px] text-slate-500">Exact Windows queue name. Use the detected printers list below, or type it.</p>
                                @error('label_printer_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="label" for="label_width_mm">Label width (mm)</label>
                                <input id="label_width_mm" type="number" min="40" max="110" class="input" wire:model="label_width_mm">
                                @error('label_width_mm') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-3">
                                <label class="label" for="label_media">Media</label>
                                <select id="label_media" class="select" wire:model="label_media">
                                    <option value="continuous">Continuous roll (recommended for receipts)</option>
                                    <option value="gap">Gap labels</option>
                                </select>
                            </div>
                        </div>
                    @endif

                    <p class="text-[11px] leading-relaxed text-slate-500">
                        The receipt is drawn with the same layout as the browser receipt page and sent as a bitmap, so totals, test rows and the footer match exactly. The profile and connection settings below apply when <strong>Thermal receipt printer</strong> is selected.
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Printer profile</h3><span class="badge-blue">ESC/POS</span></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <label class="label" for="brand">Brand <span class="text-rose-500">*</span></label>
                        <select id="brand" class="select" wire:model.live="brand">
                            @foreach ($brands as $brandName => $models)
                                <option value="{{ $brandName }}">{{ $brandName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="model">Model / profile <span class="text-rose-500">*</span></label>
                        @php $modelsForBrand = $brands[$brand] ?? ['Generic ESC/POS']; @endphp
                        <select id="model" class="select" wire:model="model">
                            @foreach ($modelsForBrand as $modelName)
                                <option value="{{ $modelName }}">{{ $modelName }}</option>
                            @endforeach
                            @if (! in_array($model, $modelsForBrand, true))
                                <option value="{{ $model }}">{{ $model }}</option>
                            @endif
                        </select>
                        @error('model') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="label">Connection type <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach (['windows' => 'USB / Windows', 'network' => 'Network (LAN)', 'serial' => 'Serial (COM)', 'browser' => 'Browser (BLE/USB)'] as $value => $label)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border p-3 text-sm font-semibold transition {{ $connection_type === $value ? 'border-brand-600 bg-brand-50 text-brand-800 ring-1 ring-brand-600' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                                    <input type="radio" class="h-4 w-4 text-brand-700" wire:model.live="connection_type" value="{{ $value }}">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500">Choose <strong>Browser (BLE/USB)</strong> to print receipts straight from Chrome/Edge over Bluetooth or USB, without Windows drivers or the print dialog.</p>
                    </div>

                    @if ($connection_type === 'windows')
                        <div class="sm:col-span-2">
                            <label class="label" for="printer_name">Windows printer queue</label>
                            <input id="printer_name" list="printerNames" type="text" class="input" wire:model="printer_name" placeholder="Choose a detected printer, for example XP-80C">
                            <p class="mt-1 text-[11px] text-slate-500">Exact queue name from Windows Devices &amp; Printers. Installed printers print without pairing every time.</p>
                            @error('printer_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @elseif ($connection_type === 'network')
                        <div>
                            <label class="label" for="ip_address">Printer IP address <span class="text-rose-500">*</span></label>
                            <input id="ip_address" type="text" class="input font-mono" wire:model="ip_address" placeholder="192.168.1.50">
                            @error('ip_address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="port">Raw print port <span class="text-rose-500">*</span></label>
                            <input id="port" type="number" class="input" wire:model="port" placeholder="9100">
                            @error('port') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @elseif ($connection_type === 'serial')
                        <div>
                            <label class="label" for="serial_port">COM port <span class="text-rose-500">*</span></label>
                            <input id="serial_port" type="text" class="input font-mono" wire:model="serial_port" placeholder="COM3">
                            @error('serial_port') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="baud_rate">Baud rate</label>
                            <select id="baud_rate" class="select" wire:model="baud_rate">
                                @foreach ([9600, 19200, 38400, 57600, 115200] as $rate)
                                    <option value="{{ $rate }}">{{ $rate }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Paper &amp; formatting</h3></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <label class="label">Paper width</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="cursor-pointer rounded-lg border p-3 text-center text-sm font-bold {{ $paper_width == 58 ? 'border-brand-600 bg-brand-50 text-brand-800' : 'border-slate-200 text-slate-600' }}">
                                <input type="radio" class="sr-only" wire:model.live="paper_width" value="58"> 58 mm
                                <span class="mt-1 block text-[10px] font-normal text-slate-500">32 chars / line</span>
                            </label>
                            <label class="cursor-pointer rounded-lg border p-3 text-center text-sm font-bold {{ $paper_width == 80 ? 'border-brand-600 bg-brand-50 text-brand-800' : 'border-slate-200 text-slate-600' }}">
                                <input type="radio" class="sr-only" wire:model.live="paper_width" value="80"> 80 mm
                                <span class="mt-1 block text-[10px] font-normal text-slate-500">48 chars / line</span>
                            </label>
                        </div>
                        @error('paper_width') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="encoding">Character encoding</label>
                        <select id="encoding" class="select" wire:model="encoding">
                            <option value="CP437">CP437 (standard ESC/POS)</option>
                            <option value="CP850">CP850 (Latin)</option>
                            <option value="CP1252">Windows-1252</option>
                            <option value="UTF-8">UTF-8 (printer must support)</option>
                        </select>
                        @error('encoding') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="density">Print density <span class="text-slate-400">(0–15)</span></label>
                        <input id="density" type="number" min="0" max="15" class="input" wire:model="density">
                        @error('density') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-3">
                        <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-700" wire:model="auto_print">
                            Auto-print each new bill
                        </label>
                        <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-700" wire:model="open_drawer">
                            Open cash drawer after print
                        </label>
                        <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-700" wire:model="print_logo">
                            Print company logo (if uploaded)
                        </label>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="printer_notes">Notes</label>
                        <textarea id="printer_notes" rows="2" class="input" wire:model="notes" placeholder="Installation notes, USB port, driver name..."></textarea>
                    </div>
                </div>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card" x-data='thermalPanel({})'>
                <div class="card-header">
                    <h3 class="card-title">Browser thermal printer</h3>
                    <span class="badge-blue">BLE / USB</span>
                </div>
                <div class="space-y-3 p-5">
                    <div class="flex items-center gap-2 text-sm">
                        <span class="h-2.5 w-2.5 rounded-full" :class="thermal.connected ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                        <span class="font-semibold text-slate-700" x-text="thermal.connected ? (thermal.name + ' via ' + thermal.transport) : (thermal.paired ? (thermal.name + ' (' + thermal.transport + ') not connected') : 'No printer connected')"></span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" class="btn-secondary btn-sm justify-center" x-on:click="connect('usb')" x-bind:disabled="connecting || thermal.connected">
                            <x-icon name="printer" class="h-4 w-4" /> Connect USB
                        </button>
                        <button type="button" class="btn-secondary btn-sm justify-center" x-on:click="connect('ble')" x-bind:disabled="connecting || thermal.connected">
                            <x-icon name="bluetooth" class="h-4 w-4" /> Bluetooth
                        </button>
                        <button type="button" class="btn-primary btn-sm col-span-2 justify-center" x-on:click='testPrint(@js(route('printing.test-bytes')))' x-bind:disabled="printing || ! thermal.connected">
                            <x-icon name="printer" class="h-4 w-4" />
                            <span x-text="printing ? 'Sending...' : 'Send browser test receipt'"></span>
                        </button>
                        <button type="button" class="btn-ghost btn-sm col-span-2 justify-center text-rose-600" x-show="thermal.connected" x-on:click="disconnectPrinter()">
                            Disconnect printer
                        </button>
                    </div>

                    <div x-show="message" x-cloak class="rounded-lg border px-3 py-2 text-xs font-medium" :class="ok ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : (messageType === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-sky-200 bg-sky-50 text-sky-800')">
                        <span x-text="message"></span>
                    </div>

                    <p class="text-[11px] leading-relaxed text-slate-500">
                        Pair the receipt printer here once. USB printers reconnect automatically on every page; Bluetooth may ask once after a full page reload. Bill printing never opens a print dialog.
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Test print</h3></div>
                <div class="p-5">
                    <p class="text-sm text-slate-500">Send a sample using the values currently on this screen. Installed printers and label queues are tested through the server; browser pairing is tested from the panel above.</p>
                    <button type="button" class="btn-primary mt-4 w-full" wire:click="testPrint" wire:loading.attr="disabled" wire:target="testPrint">
                        <x-icon name="printer" class="h-4 w-4" />
                        <span wire:loading.remove wire:target="testPrint">Print test receipt</span>
                        <span wire:loading wire:target="testPrint">Sending...</span>
                    </button>

                    @if ($testMessage !== '')
                        <div class="mt-3 rounded-lg border px-3 py-2 text-xs font-medium {{ $testOk ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
                            {{ $testMessage }}
                        </div>
                    @endif

                    <p class="mt-3 text-[11px] leading-relaxed text-slate-500">
                        This button uses the saved bill printer target. For driver-free printing use the <strong>Browser thermal printer</strong> panel above, or pick <strong>Browser (BLE/USB)</strong> as the connection type.
                    </p>
                </div>
            </div>

            <div class="card p-5">
                <h4 class="text-sm font-bold text-slate-800">Recommended setup</h4>
                <ol class="mt-2 list-decimal space-y-2 pl-4 text-xs leading-relaxed text-slate-500">
                    <li>Install the printer driver in Windows and print a Windows test page.</li>
                    <li>Select the exact Windows printer name here for USB models.</li>
                    <li>For LAN printers use port <code class="rounded bg-slate-100 px-1">9100</code> raw printing.</li>
                    <li>Set paper width and encoding, then run a test print.</li>
                    <li>Enable auto-print for the fastest operator workflow.</li>
                </ol>
            </div>
        </aside>
    </form>
</div>
