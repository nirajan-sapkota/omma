<?php

namespace App\Livewire;

use App\Services\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('My Profile')]
class Profile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
    }

    public function save(AuditLogger $audit): void
    {
        $user = auth()->user();

        $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $user->update([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
        ]);

        $audit->log('profile.updated', 'security', 'Profile updated', [], $user);
        $this->dispatch('notify', message: 'Profile updated.', type: 'success');
    }

    public function changePassword(AuditLogger $audit): void
    {
        $user = auth()->user();

        $this->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', 'The current password is incorrect.');

            return;
        }

        $user->update(['password' => $this->password]);

        $audit->log('password.changed', 'security', 'Password changed by user', [], $user);

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->dispatch('notify', message: 'Password changed successfully.', type: 'success');
    }

    public function render()
    {
        return view('livewire.profile', [
            'sessions' => auth()->user()->sessions()->latest('login_at')->limit(10)->get(),
        ]);
    }
}
