<div class="space-y-5">
    <div>
        <p class="text-sm font-semibold text-brand-700">Security</p>
        <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Audit logs</h2>
        <p class="text-sm text-slate-500">Every price change, bill cancellation, reprint, settings update and login is recorded here.</p>
    </div>

    <div class="card">
        <div class="grid gap-2 border-b border-slate-200 p-4 lg:grid-cols-[1fr_160px_170px_150px_150px_150px]">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input type="search" class="input pl-9" wire:model.live.debounce.300ms="search" placeholder="Search description or user...">
            </div>
            <select class="select" wire:model.live="userId">
                <option value="">All users</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
            <select class="select" wire:model.live="action">
                <option value="">All actions</option>
                @foreach ($actions as $actionName)
                    <option value="{{ $actionName }}">{{ $actionName }}</option>
                @endforeach
            </select>
            <select class="select" wire:model.live="module">
                <option value="">All modules</option>
                @foreach ($modules as $moduleName)
                    <option value="{{ $moduleName }}">{{ $moduleName }}</option>
                @endforeach
            </select>
            <input type="date" class="input" wire:model.live="dateFrom" aria-label="From date">
            <input type="date" class="input" wire:model.live="dateTo" aria-label="To date">
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Date &amp; time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr wire:key="log-{{ $log->id }}">
                            <td class="whitespace-nowrap text-xs text-slate-600">{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                            <td class="text-sm">
                                <p class="font-semibold text-slate-800">{{ $log->user_name ?: 'System' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $log->ip_address }}</p>
                            </td>
                            <td>
                                <span class="badge {{ str_starts_with($log->action, 'bill.voided') || str_contains($log->action, 'failed') ? 'badge-red' : (str_contains($log->action, 'login') || str_contains($log->action, 'logout') ? 'badge-blue' : 'badge-slate') }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="text-xs uppercase tracking-wide text-slate-500">{{ $log->module }}</td>
                            <td class="max-w-md text-sm text-slate-700">{{ $log->description }}</td>
                            <td class="text-xs">
                                @if ($log->meta)
                                    <details>
                                        <summary class="cursor-pointer font-semibold text-brand-700">View</summary>
                                        <pre class="mt-2 max-w-xs overflow-x-auto rounded bg-slate-50 p-2 text-[10px] text-slate-600">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-sm text-slate-500">No audit entries match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between border-t border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">Immutable activity trail · newest first</p>
            {{ $logs->links() }}
        </div>
    </div>
</div>
