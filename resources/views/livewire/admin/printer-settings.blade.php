<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <p class="text-sm font-semibold text-brand-700">Configuration</p>
        <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">Thermal receipt printer</h2>
        <p class="text-sm text-slate-500">Plug in your USB ESC/POS receipt printer, connect it once, and every bill prints with its current design. No driver, no print dialog.</p>
    </div>

    <div class="card" x-data="thermalPanel({{ Illuminate\Support\Js::from(['testUrl' => route('printing.test-bytes')]) }})">
        <div class="card-header">
            <h3 class="card-title">USB printer</h3>
            <span class="badge-blue">ESC/POS</span>
        </div>
        <div class="space-y-4 p-5">
            <div class="flex items-center gap-3">
                <span class="h-3 w-3 shrink-0 rounded-full" :class="thermal.connected ? 'bg-emerald-500' : (thermal.paired ? 'bg-amber-500' : 'bg-slate-300')"></span>
                <div>
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100" x-text="thermal.connected ? 'Printer connected' : (thermal.paired ? 'Saved printer found' : 'No printer connected')"></p>
                    <p class="text-xs text-slate-500" x-text="thermal.connected ? ((thermal.name || 'USB thermal printer') + ' via USB') : (thermal.paired ? ((thermal.name || 'USB thermal printer') + ' is saved — plug it in, then click Connect USB printer') : 'Switch the printer on, plug in the USB cable, then click Connect USB printer.')"></p>
                </div>
            </div>

            <div x-show="! thermal.usbSupported" x-cloak class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800">
                WebUSB is not available in this browser. Use Google Chrome or Edge, open this app on localhost or HTTPS, and keep the printer switched on.
            </div>
            <div x-show="thermal.usbSupported" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                WebUSB ready. The first connect asks Chrome to trust this printer once — after that it reconnects automatically.
            </div>

            <button type="button" class="btn-primary w-full justify-center" x-on:click="connectUsb()" x-bind:disabled="connecting || thermal.connected || ! thermal.usbSupported">
                <x-icon name="printer" class="h-4 w-4" />
                <span x-text="connecting ? 'Connecting...' : (thermal.connected ? 'Connected' : 'Connect USB printer')"></span>
            </button>

            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="btn-secondary justify-center" x-on:click="testPrint(config.testUrl)" x-bind:disabled="printing || ! thermal.connected">
                    <x-icon name="printer" class="h-4 w-4" />
                    <span x-text="printing ? 'Sending...' : 'Print test receipt'"></span>
                </button>
                <button type="button" class="btn-ghost justify-center text-rose-600" x-show="thermal.connected" x-on:click="disconnectPrinter()">
                    Disconnect printer
                </button>
            </div>

            <button type="button" class="btn-secondary w-full justify-center" x-on:click="diagnosticPrint()" x-bind:disabled="printing || ! thermal.connected">
                <x-icon name="printer" class="h-4 w-4" />
                <span x-text="printing ? 'Sending...' : 'Run 4-mode diagnostic'"></span>
            </button>

            <div x-show="message" x-cloak class="rounded-lg border px-3 py-2 text-xs font-medium" :class="ok ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : (messageType === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-sky-200 bg-sky-50 text-sky-800')">
                <span x-text="message"></span>
            </div>

            <div class="text-[11px] leading-relaxed text-slate-500">
                <p>Setup is one click: plug in the printer, click <strong>Connect USB printer</strong>, choose it in the browser dialog, then run the test receipt. Bills then print straight to it.</p>
                <p class="mt-1">Printer not listed, or “could not be reached” / “Unable to claim interface”? Make sure the printer is on with paper loaded, the cable is in the printer's USB port and a rear USB port on this PC (not a hub), replug it, and close any other tab or program using the printer (including the MayuPrint app) — only one program can use it at a time.</p>
            </div>
        </div>
    </div>

    <form wire:submit="save" class="card">
        <div class="card-header">
            <h3 class="card-title">Receipt printer</h3>
            <span class="text-xs text-slate-500">Bills keep their current design</span>
        </div>
        <div class="space-y-4 p-5">
            <div>
                <span class="label">Paper width</span>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $paper_width == 80 ? 'border-brand-600 bg-brand-50 ring-1 ring-brand-600' : 'border-slate-200 bg-white hover:bg-slate-50 dark:bg-white/[0.04] dark:hover:bg-white/[0.08]' }}">
                        <input type="radio" class="mt-0.5 h-4 w-4 text-brand-700" wire:model.live="paper_width" value="80">
                        <span>
                            <span class="block text-sm font-bold text-slate-800 dark:text-slate-100">80 mm Receipt</span>
                            <span class="mt-0.5 block text-[11px] leading-relaxed text-slate-500">Standard 80 mm roll with automatic cutter</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $paper_width == 58 ? 'border-brand-600 bg-brand-50 ring-1 ring-brand-600' : 'border-slate-200 bg-white hover:bg-slate-50 dark:bg-white/[0.04] dark:hover:bg-white/[0.08]' }}">
                        <input type="radio" class="mt-0.5 h-4 w-4 text-brand-700" wire:model.live="paper_width" value="58">
                        <span>
                            <span class="block text-sm font-bold text-slate-800 dark:text-slate-100">58 mm Mini Receipt</span>
                            <span class="mt-0.5 block text-[11px] leading-relaxed text-slate-500">Compact 58 mm roll</span>
                        </span>
                    </label>
                </div>
                @error('paper_width') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-700" wire:model="auto_print">
                Auto-print each new bill
            </label>

            <button type="submit" class="btn-primary w-full justify-center sm:w-auto">
                <x-icon name="check" class="h-4 w-4" /> Save printer
            </button>
        </div>
    </form>
</div>
