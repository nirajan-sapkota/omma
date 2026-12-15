<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-700">Configuration</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Email &amp; SMTP</h2>
            <p class="text-sm text-slate-500">On logout, an Excel audit workbook is generated and emailed to the recipients below.</p>
        </div>
        <button type="submit" form="email-form" class="btn-primary">
            <x-icon name="check" class="h-4 w-4" /> Save email settings
        </button>
    </div>

    <div class="rounded-xl border border-sky-200 bg-sky-50 px-5 py-4 text-sm text-sky-900">
        <div class="flex items-start gap-3">
            <x-icon name="mail" class="mt-0.5 h-5 w-5 shrink-0" />
            <div>
                <p class="font-bold">Reports are always preserved locally.</p>
                <p class="mt-1">If SMTP fails, the operator is still logged out and the Excel file is kept under <code class="rounded bg-white/60 px-1 dark:bg-white/10">storage/app/logout-reports</code>. The failure is recorded in the audit log and on the report record.</p>
            </div>
        </div>
    </div>

    <form id="email-form" wire:submit="save" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="space-y-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Logout report delivery</h3></div>
                <div class="p-5">
                    <div class="flex flex-wrap gap-6">
                        <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                            <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-700" wire:model="enabled">
                            Email audit reports
                        </label>
                        <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                            <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-700" wire:model="send_on_logout">
                            Send automatically when an operator logs out
                        </label>
                    </div>

                    <div class="mt-5">
                        <label class="label" for="recipients">Administrator recipient email addresses</label>
                        <textarea id="recipients" rows="3" class="input" wire:model="recipients" placeholder="admin@lab.com&#10;owner@lab.com"></textarea>
                        <p class="mt-1 text-[11px] text-slate-500">One address per line, or separated by commas. Multiple recipients are supported.</p>
                        @error('recipients') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">SMTP server</h3></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <label class="label" for="smtp_host">SMTP host</label>
                        <input id="smtp_host" type="text" class="input" wire:model="smtp_host" placeholder="smtp.gmail.com">
                        @error('smtp_host') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="smtp_port">Port</label>
                        <input id="smtp_port" type="number" class="input" wire:model="smtp_port" placeholder="587">
                        @error('smtp_port') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="smtp_username">Username</label>
                        <input id="smtp_username" type="text" class="input" wire:model="smtp_username" autocomplete="off" placeholder="reports@lab.com">
                    </div>
                    <div>
                        <label class="label" for="smtp_password">Password / app password</label>
                        <input id="smtp_password" type="password" class="input" wire:model="smtp_password" autocomplete="new-password" placeholder="{{ $hasStoredPassword ? 'Stored — leave blank to keep' : 'Enter SMTP password' }}">
                        @if ($hasStoredPassword)
                            <p class="mt-1 text-[11px] font-semibold text-emerald-600">A password is stored securely. Leave blank to keep it.</p>
                        @endif
                        @error('smtp_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="smtp_encryption">Encryption</label>
                        <select id="smtp_encryption" class="select" wire:model="smtp_encryption">
                            <option value="tls">STARTTLS (port 587)</option>
                            <option value="ssl">SSL / SMTPS (port 465)</option>
                            <option value="none">None</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="from_address">From email</label>
                        <input id="from_address" type="email" class="input" wire:model="from_address" placeholder="no-reply@lab.com">
                        @error('from_address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="from_name">From name</label>
                        <input id="from_name" type="text" class="input" wire:model="from_name" placeholder="Laboratory POS Reports">
                    </div>
                </div>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Send test email</h3></div>
                <div class="p-5">
                    <p class="text-sm text-slate-500">Uses the SMTP values currently on screen. Sends to the first recipient, or your account email.</p>
                    <button type="button" class="btn-primary mt-4 w-full" wire:click="sendTest" wire:loading.attr="disabled" wire:target="sendTest">
                        <x-icon name="mail" class="h-4 w-4" />
                        <span wire:loading.remove wire:target="sendTest">Send test email</span>
                        <span wire:loading wire:target="sendTest">Sending...</span>
                    </button>

                    @if ($testMessage !== '')
                        <div class="mt-3 rounded-lg border px-3 py-2 text-xs font-medium {{ $testOk ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
                            {{ $testMessage }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="card p-5">
                <h4 class="text-sm font-bold text-slate-800">Common SMTP settings</h4>
                <dl class="mt-2 space-y-2 text-xs text-slate-500">
                    <div><dt class="font-semibold text-slate-700">Gmail</dt><dd>smtp.gmail.com · 587 · TLS · app password required</dd></div>
                    <div><dt class="font-semibold text-slate-700">Outlook / Microsoft 365</dt><dd>smtp.office365.com · 587 · TLS</dd></div>
                    <div><dt class="font-semibold text-slate-700">Zoho</dt><dd>smtp.zoho.com · 465 · SSL</dd></div>
                    <div><dt class="font-semibold text-slate-700">Local relay</dt><dd>127.0.0.1 · 25 · no encryption</dd></div>
                </dl>
            </div>
        </aside>
    </form>
</div>
