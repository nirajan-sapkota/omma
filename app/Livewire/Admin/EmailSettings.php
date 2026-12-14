<?php

namespace App\Livewire\Admin;

use App\Models\EmailSetting;
use App\Services\AuditLogger;
use App\Services\MailConfigurator;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Email & SMTP')]
class EmailSettings extends Component
{
    public bool $enabled = false;

    public bool $send_on_logout = true;

    public string $recipients = '';

    public string $from_address = '';

    public string $from_name = '';

    public string $smtp_host = '';

    public string $smtp_port = '587';

    public string $smtp_username = '';

    public string $smtp_password = '';

    public string $smtp_encryption = 'tls';

    public bool $hasStoredPassword = false;

    public string $testMessage = '';

    public bool $testOk = false;

    public function mount(SettingsService $settings): void
    {
        $email = $settings->email();

        $this->enabled = $email->enabled;
        $this->send_on_logout = $email->send_on_logout;
        $this->recipients = implode("\n", $email->recipients ?? []);
        $this->from_address = (string) $email->from_address;
        $this->from_name = (string) $email->from_name;
        $this->smtp_host = (string) $email->smtp_host;
        $this->smtp_port = (string) ($email->smtp_port ?: 587);
        $this->smtp_username = (string) $email->smtp_username;
        $this->smtp_encryption = $email->smtp_encryption ?: 'tls';
        $this->hasStoredPassword = filled($email->smtp_password);
    }

    protected function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'send_on_logout' => ['boolean'],
            'recipients' => ['nullable', 'string', 'max:2000'],
            'from_address' => ['nullable', 'email', 'max:160'],
            'from_name' => ['nullable', 'string', 'max:160'],
            'smtp_host' => ['nullable', 'required_if:enabled,true', 'string', 'max:160'],
            'smtp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_username' => ['nullable', 'string', 'max:160'],
            'smtp_password' => ['nullable', 'string', 'max:500'],
            'smtp_encryption' => ['required', 'in:none,tls,ssl'],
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

        $data = [
            'enabled' => $this->enabled,
            'send_on_logout' => $this->send_on_logout,
            'recipients' => $recipients,
            'from_address' => $this->from_address ?: null,
            'from_name' => $this->from_name ?: null,
            'smtp_host' => $this->smtp_host ?: null,
            'smtp_port' => (int) $this->smtp_port,
            'smtp_username' => $this->smtp_username ?: null,
            'smtp_encryption' => $this->smtp_encryption,
        ];

        if ($this->smtp_password !== '') {
            $data['smtp_password'] = $this->smtp_password;
        }

        $email->update($data);
        $settings->forget();

        $this->smtp_password = '';
        $this->hasStoredPassword = filled($email->fresh()->smtp_password);

        $audit->log('email.updated', 'settings', 'SMTP and logout email settings updated', [
            'enabled' => $this->enabled,
            'recipients' => $recipients,
            'host' => $this->smtp_host,
        ], $email);

        $this->dispatch('notify', message: 'Email settings saved.', type: 'success');
    }

    public function sendTest(MailConfigurator $configurator, SettingsService $settings, AuditLogger $audit): void
    {
        $this->validate();

        $email = $settings->email();
        $draft = new EmailSetting([
            'enabled' => true,
            'send_on_logout' => $this->send_on_logout,
            'recipients' => $this->parseRecipients(),
            'from_address' => $this->from_address ?: null,
            'from_name' => $this->from_name ?: null,
            'smtp_host' => $this->smtp_host,
            'smtp_port' => (int) $this->smtp_port,
            'smtp_username' => $this->smtp_username ?: null,
            'smtp_encryption' => $this->smtp_encryption,
        ]);

        if ($this->smtp_password !== '') {
            $draft->smtp_password = $this->smtp_password;
        } elseif ($email->smtp_password) {
            $draft->smtp_password = $email->smtp_password;
        }

        $recipients = $draft->recipientList();
        $target = $recipients[0] ?? auth()->user()?->email;

        if (! $target) {
            $this->testOk = false;
            $this->testMessage = 'Add a recipient or set an email address on your account.';

            return;
        }

        try {
            if (! $configurator->apply($draft)) {
                throw new \RuntimeException('SMTP host is empty.');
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
