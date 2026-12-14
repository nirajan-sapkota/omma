<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-700">Administration</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Users &amp; roles</h2>
            <p class="text-sm text-slate-500">Administrators manage everything. Operators can bill and view permitted transaction history.</p>
        </div>
        <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add user</button>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="card flex items-start gap-4 p-5">
            <div class="rounded-xl bg-brand-50 p-3 text-brand-700"><x-icon name="shield" class="h-6 w-6" /></div>
            <div>
                <p class="font-bold text-slate-900">Administrator</p>
                <p class="mt-1 text-sm text-slate-500">Full access: tests, prices, users, settings, reports, audit logs, bill cancellation and reprints.</p>
            </div>
        </div>
        <div class="card flex items-start gap-4 p-5">
            <div class="rounded-xl bg-sky-50 p-3 text-sky-700"><x-icon name="user" class="h-6 w-6" /></div>
            <div>
                <p class="font-bold text-slate-900">Operator / Receptionist</p>
                <p class="mt-1 text-sm text-slate-500">Register patients, select tests, generate bills, print receipts and search transaction history. Cannot change prices or settings.</p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 p-4">
            <div class="relative max-w-md">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input type="search" class="input pl-9" wire:model.live.debounce.300ms="search" placeholder="Search name, username or email...">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Last login</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-600">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                                    <div>
                                        <p class="font-semibold text-slate-800">{{ $user->name }} @if ($user->id === auth()->id())<span class="ml-1 text-[10px] font-bold uppercase text-brand-700">(you)</span>@endif</p>
                                        <p class="text-xs text-slate-500">{{ $user->phone ?: 'No phone' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="font-mono text-xs text-slate-600">{{ $user->username }}</td>
                            <td class="text-xs text-slate-600">{{ $user->email }}</td>
                            <td>
                                @if ($user->isAdmin())
                                    <span class="badge-blue">Administrator</span>
                                @else
                                    <span class="badge-slate">Operator</span>
                                @endif
                            </td>
                            <td class="text-xs text-slate-500">{{ $user->last_login_at?->format('d M Y, H:i') ?? 'Never' }}</td>
                            <td>
                                @if ($user->active)
                                    <span class="badge-green">Active</span>
                                @else
                                    <span class="badge-red">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="edit({{ $user->id }})" class="btn-ghost btn-sm"><x-icon name="edit" class="h-4 w-4" /></button>
                                    <button type="button" wire:click="toggleActive({{ $user->id }})" class="btn-ghost btn-sm {{ $user->active ? 'text-amber-700' : 'text-emerald-700' }}" title="{{ $user->active ? 'Deactivate' : 'Activate' }}">
                                        <x-icon name="{{ $user->active ? 'x' : 'check' }}" class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-sm text-slate-500">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $users->links() }}</div>
    </div>

    @if ($showForm)
        <div class="modal-backdrop" wire:click="cancelForm"></div>
        <div class="modal-panel max-w-xl" role="dialog" aria-modal="true">
            <form wire:submit="save">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">{{ $editingId ? 'Edit user' : 'Add user' }}</h3>
                        <p class="text-sm text-slate-500">Passwords are hashed. Leave blank when editing to keep the current password.</p>
                    </div>
                    <button type="button" class="rounded p-1 text-slate-400 hover:bg-slate-100" wire:click="cancelForm"><x-icon name="x" class="h-5 w-5" /></button>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="user_name">Full name <span class="text-rose-500">*</span></label>
                        <input id="user_name" type="text" class="input" wire:model="name" required>
                        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="user_username">Username <span class="text-rose-500">*</span></label>
                        <input id="user_username" type="text" class="input font-mono" wire:model="username" required>
                        @error('username') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="user_email">Email <span class="text-rose-500">*</span></label>
                        <input id="user_email" type="email" class="input" wire:model="email" required>
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="user_phone">Phone</label>
                        <input id="user_phone" type="text" class="input" wire:model="phone">
                        @error('phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="user_role">Role <span class="text-rose-500">*</span></label>
                        <select id="user_role" class="select" wire:model="role">
                            <option value="operator">Operator / Receptionist</option>
                            <option value="admin">Administrator</option>
                        </select>
                        @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-700" wire:model="active"> Active account
                        </label>
                    </div>
                    <div>
                        <label class="label" for="user_password">{{ $editingId ? 'New password (optional)' : 'Password' }}</label>
                        <input id="user_password" type="password" class="input" wire:model="password" autocomplete="new-password">
                        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="user_password_confirmation">Confirm password</label>
                        <input id="user_password_confirmation" type="password" class="input" wire:model="password_confirmation" autocomplete="new-password">
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" wire:click="cancelForm">Cancel</button>
                    <button type="submit" class="btn-primary">Save user</button>
                </div>
            </form>
        </div>
    @endif
</div>
