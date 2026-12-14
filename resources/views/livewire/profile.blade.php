<div class="mx-auto max-w-4xl space-y-5">
    <div>
        <p class="text-sm font-semibold text-brand-700">Account</p>
        <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">My profile</h2>
        <p class="text-sm text-slate-500">Update your contact details or change your password.</p>
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <form wire:submit="save" class="card">
            <div class="card-header"><h3 class="card-title">Profile details</h3></div>
            <div class="space-y-4 p-5">
                <div>
                    <label class="label" for="profile_name">Full name</label>
                    <input id="profile_name" type="text" class="input" wire:model="name">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="profile_email">Email</label>
                    <input id="profile_email" type="email" class="input" wire:model="email">
                    @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="profile_phone">Phone</label>
                    <input id="profile_phone" type="text" class="input" wire:model="phone">
                </div>
                <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                    Username <strong class="font-mono text-slate-700">{{ auth()->user()->username }}</strong> &middot; Role <strong class="text-slate-700">{{ auth()->user()->role_label }}</strong>
                </div>
                <button type="submit" class="btn-primary w-full">Save profile</button>
            </div>
        </form>

        <form wire:submit="changePassword" class="card">
            <div class="card-header"><h3 class="card-title">Change password</h3></div>
            <div class="space-y-4 p-5">
                <div>
                    <label class="label" for="current_password">Current password</label>
                    <input id="current_password" type="password" class="input" wire:model="current_password" autocomplete="current-password">
                    @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="new_password">New password</label>
                    <input id="new_password" type="password" class="input" wire:model="password" autocomplete="new-password">
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="new_password_confirmation">Confirm new password</label>
                    <input id="new_password_confirmation" type="password" class="input" wire:model="password_confirmation" autocomplete="new-password">
                </div>
                <button type="submit" class="btn-secondary w-full">Update password</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Recent login sessions</h3>
                <p class="text-xs text-slate-500">Each logout generates a separate audit workbook.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Login</th><th>Logout</th><th>Duration</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($sessions as $session)
                        <tr>
                            <td class="text-xs text-slate-600">{{ $session->login_at?->format('d M Y, H:i:s') }}</td>
                            <td class="text-xs text-slate-600">{{ $session->logout_at?->format('d M Y, H:i:s') ?? 'Active' }}</td>
                            <td class="text-xs text-slate-600">{{ $session->duration_seconds !== null ? $session->durationForHumans : '—' }}</td>
                            <td><span class="{{ $session->status === 'open' ? 'badge-green' : 'badge-slate' }}">{{ ucfirst($session->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-sm text-slate-500">No sessions recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
