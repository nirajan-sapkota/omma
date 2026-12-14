<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Users & Roles')]
class Users extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $phone = '';

    public string $role = User::ROLE_OPERATOR;

    public bool $active = true;

    public string $password = '';

    public string $password_confirmation = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->username = (string) $user->username;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
        $this->role = $user->role;
        $this->active = $user->active;
        $this->password = '';
        $this->password_confirmation = '';
        $this->showForm = true;
    }

    public function save(AuditLogger $audit): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($this->editingId)],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($this->editingId)],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', 'in:admin,operator'],
            'active' => ['boolean'],
            'password' => $this->editingId
                ? ['nullable', 'string', 'min:8', 'confirmed']
                : ['required', 'string', 'min:8', 'confirmed'],
        ];

        $this->validate($rules, [
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'Password must be at least 8 characters.',
        ]);

        if ($this->editingId === auth()->id() && ! $this->active) {
            $this->addError('active', 'You cannot deactivate your own account.');

            return;
        }

        if ($this->editingId) {
            $user = User::findOrFail($this->editingId);

            if ($user->isAdmin() && $this->role !== User::ROLE_ADMIN && User::query()->active()->admins()->count() <= 1) {
                $this->addError('role', 'At least one active administrator must remain.');

                return;
            }

            $changes = [
                'name' => $this->name,
                'username' => $this->username,
                'email' => $this->email,
                'phone' => $this->phone ?: null,
                'role' => $this->role,
                'active' => $this->active,
            ];

            if ($this->password !== '') {
                $changes['password'] = $this->password;
            }

            $oldRole = $user->role;
            $oldActive = $user->active;
            $user->update($changes);

            $audit->log('user.updated', 'security', 'User '.$user->name.' updated', [
                'role' => ['from' => $oldRole, 'to' => $user->role],
                'active' => ['from' => $oldActive, 'to' => $user->active],
                'password_reset' => $this->password !== '',
            ], $user);

            $message = 'User updated successfully.';
        } else {
            $user = User::create([
                'name' => $this->name,
                'username' => strtolower($this->username),
                'email' => $this->email,
                'phone' => $this->phone ?: null,
                'role' => $this->role,
                'active' => $this->active,
                'password' => $this->password,
            ]);

            $audit->log('user.created', 'security', 'User '.$user->name.' created as '.$user->role, [], $user);
            $message = 'User created successfully.';
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', message: $message, type: 'success');
    }

    public function toggleActive(int $id, AuditLogger $audit): void
    {
        if ($id === auth()->id()) {
            $this->dispatch('notify', message: 'You cannot deactivate your own account.', type: 'error');

            return;
        }

        $user = User::findOrFail($id);

        if ($user->isAdmin() && $user->active && User::query()->active()->admins()->count() <= 1) {
            $this->dispatch('notify', message: 'At least one active administrator must remain.', type: 'error');

            return;
        }

        $user->update(['active' => ! $user->active]);

        $audit->log(
            $user->active ? 'user.activated' : 'user.deactivated',
            'security',
            'User '.$user->name.' '.($user->active ? 'activated' : 'deactivated'),
            [],
            $user
        );

        $this->dispatch('notify', message: 'User '.($user->active ? 'activated' : 'deactivated').'.', type: 'success');
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'username', 'email', 'phone', 'role', 'active', 'password', 'password_confirmation']);
        $this->role = User::ROLE_OPERATOR;
        $this->active = true;
        $this->resetErrorBag();
    }

    public function render()
    {
        $users = User::query()
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('username', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderByDesc('active')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.users', ['users' => $users]);
    }
}
