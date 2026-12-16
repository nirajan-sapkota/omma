<?php

namespace App\Livewire\Admin;

use App\Services\AuditLogger;
use App\Services\MailConfigurator;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Email Reports')]
class EmailSettings extends Component
{
    public bool $enabled = false;

    public bool $send_on_logout = true;

    public string $recipients = '';

    public string $testMessage = '';

    public bool $testOk = false;

    public function mount(SettingsService $settings): void
    {
        $email = $settings->email();

        $this->enabled = $email->enabled;
        $this->send_on_logout = $email->send_on_logout;
        $this->recipients = implode("\n", $email->recipients ?? []);
    }

    protected function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'send_on_logout' => ['boolean'],
            'recipients' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function save(AuditLogger $audit, SettingsService $settings): void
    {
        $this->validate();

        $recipients = $this->parseRecipients();
        if ($this->enabled && $recipients === []) {
            $this->addError('recipients', 'Add at least one valid administrator email address.');

            return;
        }

        $email = $settings->email();

        $email->update([
            'enabled' => $this->enabled,
            'send_on_logout' => $this->send_on_logout,
            'recipients' => $recipients,
        ]);
        $settings->forget();

        $audit->log('email.updated', 'settings', 'Logout email settings updated', [
            'enabled' => $this->enabled,
            'send_on_logout' => $this->send_on_logout,
            'recipients' => $recipients,
        ], $email);

        $this->dispatch('notify', message: 'Email settings saved.', type: 'success');
    }

    public function sendTest(MailConfigurator $configurator, AuditLogger $audit): void
    {
        $this->validate();

        $recipients = $this->parseRecipients();
        $target = $recipients[0] ?? auth()->user()?->email;

        if (! $target) {
            $this->testOk = false;
            $this->testMessage = 'Add a recipient or set an email address on your account.';

            return;
        }

        try {
            if (! $configurator->apply()) {
                throw new \RuntimeException('SMTP is not configured in .env (MAIL_HOST / MAIL_MAILER).');
            }

            Mail::raw(
                "This is a test email from Laboratory POS.\n\nSMTP settings are working.\nSent: ".now()->format('Y-m-d H:i:s'),
                function ($message) use ($target) {
                    $message->to($target)->subject('Laboratory POS - SMTP test');
                }
            );

            $this->testOk = true;
            $this->testMessage = 'Test email sent to '.$target.'.';
            $audit->log('email.test_sent', 'settings', 'SMTP test email sent to '.$target, []);
        } catch (\Throwable $e) {
            $this->testOk = false;
            $this->testMessage = 'Email failed: '.$e->getMessage();
            $audit->log('email.test_failed', 'settings', 'SMTP test email failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function parseRecipients(): array
    {
        $parts = preg_split('/[\s,;]+/', $this->recipients, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($parts)
            ->map(fn ($email) => trim($email))
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.email-settings');
    }
}
