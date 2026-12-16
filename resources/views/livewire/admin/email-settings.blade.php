<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-700">Configuration</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Email Reports</h2>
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
                        <p class="mt-1 text-[11px] text-slate-500">One address per line, or separated by commas. Active admin users' email addresses are also included automatically.</p>
                        @error('recipients') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

        </div>

        <aside class="space-y-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Send test email</h3></div>
                <div class="p-5">
                    <p class="text-sm text-slate-500">Uses the SMTP server configured in <code>.env</code>. Sends to the first recipient, or your account email.</p>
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
                <h4 class="text-sm font-bold text-slate-800">SMTP server (.env)</h4>
                <p class="mt-2 text-xs text-slate-500">The SMTP server is set in the <code>.env</code> file (<code>MAIL_HOST</code>, <code>MAIL_PORT</code>, <code>MAIL_USERNAME</code>, <code>MAIL_PASSWORD</code>, <code>MAIL_ENCRYPTION</code>, <code>MAIL_FROM_ADDRESS</code>), not on this page. This page only controls <strong>whether</strong> and <strong>when</strong> report email is sent.</p>
            </div>
        </aside>
    </form>
</div>
