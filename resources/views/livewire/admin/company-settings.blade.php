<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-700">Configuration</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Company &amp; receipt settings</h2>
            <p class="text-sm text-slate-500">These details appear on thermal receipts, reports and the app header.</p>
        </div>
        <button type="submit" form="company-form" class="btn-primary" wire:loading.attr="disabled">
            <x-icon name="check" class="h-4 w-4" /> Save settings
        </button>
    </div>

    <form id="company-form" wire:submit="save" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Laboratory identity</h3></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label" for="company_name">Company / laboratory name <span class="text-rose-500">*</span></label>
                        <input id="company_name" type="text" class="input font-semibold" wire:model="name" required>
                        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="label">Logo</label>
                        <div class="flex flex-wrap items-center gap-4 rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4">
                            @if ($logo && (! method_exists($logo, 'isPreviewable') || $logo->isPreviewable()))
                                <img src="{{ $logo->temporaryUrl() }}" alt="New logo preview" class="h-16 w-16 rounded-lg object-contain ring-1 ring-slate-200">
                            @elseif ($logoPath && ! $removeLogo)
                                <img src="{{ route('company.logo') }}?v={{ md5($logoPath) }}" alt="Company logo" class="h-16 w-16 rounded-lg bg-white object-contain p-1 ring-1 ring-slate-200">
                            @else
                                <div class="flex h-16 w-16 items-center justify-center rounded-lg bg-white text-slate-300 ring-1 ring-slate-200"><x-icon name="building" class="h-8 w-8" /></div>
                            @endif
                            <div class="flex-1">
                                <input type="file" id="logo" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-700 file:px-3 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-brand-800 dark:file:bg-[#0a84ff] dark:hover:file:bg-[#2f97ff]" wire:model="logo" accept="image/png,image/jpeg,image/webp">
                                <p class="mt-1 text-[11px] text-slate-500">PNG/JPG up to 2 MB. Used on receipts when "print logo" is enabled.</p>
                                @error('logo') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            @if ($logoPath && ! $removeLogo)
                                <button type="button" class="btn-secondary btn-sm" wire:click="removeLogoNow" wire:confirm="Remove the company logo?">Remove</button>
                            @endif
                            <div wire:loading wire:target="logo" class="text-xs font-semibold text-brand-700">Uploading...</div>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="label">Favicon</label>
                        <div class="flex flex-wrap items-center gap-4 rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4">
                            @if ($favicon && (! method_exists($favicon, 'isPreviewable') || $favicon->isPreviewable()))
                                <img src="{{ $favicon->temporaryUrl() }}" alt="New favicon preview" class="h-16 w-16 rounded-lg object-contain ring-1 ring-slate-200">
                            @elseif ($faviconPath && ! $removeFavicon)
                                <img src="{{ route('company.favicon') }}?v={{ md5($faviconPath) }}" alt="Company favicon" class="h-16 w-16 rounded-lg bg-white object-contain p-1 ring-1 ring-slate-200">
                            @else
                                <div class="flex h-16 w-16 items-center justify-center rounded-lg bg-white text-slate-300 ring-1 ring-slate-200"><x-icon name="beaker" class="h-8 w-8" /></div>
                            @endif
                            <div class="flex-1">
                                <input type="file" id="favicon" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-700 file:px-3 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-brand-800 dark:file:bg-[#0a84ff] dark:hover:file:bg-[#2f97ff]" wire:model="favicon" accept="image/png,image/jpeg,image/webp,image/svg+xml,image/x-icon,.ico">
                                <p class="mt-1 text-[11px] text-slate-500">PNG/ICO/SVG up to 1 MB, square image recommended (32&times;32 or 64&times;64). Shown in the browser tab, bookmarks and home-screen shortcuts.</p>
                                @error('favicon') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            @if ($faviconPath && ! $removeFavicon)
                                <button type="button" class="btn-secondary btn-sm" wire:click="removeFaviconNow" wire:confirm="Remove the company favicon?">Remove</button>
                            @endif
                            <div wire:loading wire:target="favicon" class="text-xs font-semibold text-brand-700">Uploading...</div>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="label" for="company_address">Address</label>
                        <textarea id="company_address" rows="2" class="input" wire:model="address" placeholder="Street, city, district"></textarea>
                        @error('address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="company_phone">Phone</label>
                        <input id="company_phone" type="text" class="input" wire:model="phone" placeholder="01-XXXXXXX">
                    </div>
                    <div>
                        <label class="label" for="company_email">Email</label>
                        <input id="company_email" type="email" class="input" wire:model="email" placeholder="lab@example.com">
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="company_pan">PAN / VAT number</label>
                        <input id="company_pan" type="text" class="input" wire:model="pan_vat">
                    </div>
                    <div>
                        <label class="label" for="company_website">Website</label>
                        <input id="company_website" type="text" class="input" wire:model="website" placeholder="www.example.com">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Receipt &amp; billing</h3>
                        <p class="text-xs text-slate-500">Header and footer text printed on every thermal receipt.</p>
                    </div>
                </div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label" for="receipt_header">Receipt header message</label>
                        <textarea id="receipt_header" rows="2" class="input" wire:model="receipt_header" placeholder="e.g. NABH accredited laboratory · Open 7 AM – 8 PM"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="receipt_footer">Receipt footer message</label>
                        <textarea id="receipt_footer" rows="2" class="input" wire:model="receipt_footer" placeholder="Thank you for choosing our laboratory."></textarea>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Localisation</h3></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <label class="label" for="currency">Currency</label>
                        <select id="currency" class="select" wire:model.live="currency">
                            @foreach ($currencies as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="currency_symbol">Currency symbol</label>
                        <input id="currency_symbol" type="text" class="input" wire:model="currency_symbol" required>
                        @error('currency_symbol') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="date_format">Date format</label>
                        <select id="date_format" class="select" wire:model="date_format">
                            @foreach ($dateFormats as $format => $example)
                                <option value="{{ $format }}">{{ $example }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="timezone">Timezone</label>
                        <select id="timezone" class="select" wire:model="timezone">
                            @foreach ($timezones as $tz)
                                <option value="{{ $tz }}">{{ $tz }}</option>
                            @endforeach
                        </select>
                        @error('timezone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="sticky top-20">
                <div class="card overflow-hidden">
                    <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Receipt preview</p>
                    </div>
                    <div class="receipt-paper bg-white p-5 font-mono text-[11px] leading-relaxed text-slate-700">
                        <div class="text-center">
                            @if ($logoPath && ! $removeLogo)
                                <img src="{{ route('company.logo') }}?v={{ md5($logoPath) }}" alt="" class="mx-auto mb-2 h-12 max-w-[120px] object-contain">
                            @endif
                            <p class="text-base font-semibold uppercase">{{ $name ?: 'Laboratory name' }}</p>
                            @if ($receipt_header)<p class="mt-1 text-[10px]">{{ $receipt_header }}</p>@endif
                            @if ($address)<p class="mt-1 text-[10px]">{{ $address }}</p>@endif
                            <p class="text-[10px]">{{ collect([$phone, $email])->filter()->implode(' | ') }}</p>
                            @if ($pan_vat)<p class="text-[10px]">PAN/VAT: {{ $pan_vat }}</p>@endif
                        </div>
                        <div class="my-2 border-t border-dashed border-slate-400"></div>
                        <div class="flex justify-between"><span>Invoice:</span><span>INV-{{ now()->format('Ymd') }}-0001</span></div>
                        <div class="flex justify-between"><span>Date:</span><span>{{ now()->format($date_format ?: 'Y-m-d') }} 10:24</span></div>
                        <div class="flex justify-between"><span>Patient:</span><span>Sample Patient</span></div>
                        <div class="my-2 border-t border-dashed border-slate-400"></div>
                        <div class="font-bold">CBC</div>
                        <div class="flex justify-between pl-2"><span>P:Y V:Y</span><span>{{ $currency_symbol }} 500.00</span></div>
                        <div class="font-bold">Blood Sugar</div>
                        <div class="flex justify-between pl-2"><span>P:Y V:N</span><span>{{ $currency_symbol }} 150.00</span></div>
                        <div class="my-2 border-t border-dashed border-slate-400"></div>
                        <div class="flex justify-between font-semibold text-sm"><span>{{ $currency_symbol }} TOTAL</span><span>650.00</span></div>
                        <div class="mt-3 text-center text-[10px]">{{ $receipt_footer ?: 'Thank you for choosing our laboratory.' }}</div>
                    </div>
                </div>
                <p class="mt-3 text-[11px] leading-relaxed text-slate-500">
                    The actual thermal receipt uses the selected paper width and ESC/POS encoding. 80mm prints up to 48 characters per line; 58mm prints 32.
                </p>
            </div>
        </aside>
    </form>
</div>
