<?php

namespace Tests\Feature;

use App\Livewire\Admin\EmailSettings;
use App\Mail\LogoutReportMail;
use App\Models\EmailSetting;
use App\Models\User;
use App\Models\UserSession;
use App\Services\MailConfigurator;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class EmailSettingsMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SettingsService::class)->forget();
    }

    private function configureEnvSmtp(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.port' => 587,
            'mail.mailers.smtp.encryption' => 'tls',
            'mail.mailers.smtp.scheme' => null,
            'mail.mailers.smtp.username' => 'env-user@gmail.com',
            'mail.mailers.smtp.password' => 'env-pass',
            'mail.from.address' => 'env-from@gmail.com',
            'mail.from.name' => 'Env Sender',
        ]);
    }

    public function test_mail_configurator_falls_back_to_env_smtp_when_db_host_empty(): void
    {
        $this->configureEnvSmtp();

        $settings = new EmailSetting;

        $applied = app(MailConfigurator::class)->apply($settings);

        $this->assertTrue($applied);
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('tls', config('mail.mailers.smtp.encryption'));
        $this->assertSame('smtp', config('mail.mailers.smtp.scheme'));
        $this->assertSame('env-user@gmail.com', config('mail.mailers.smtp.username'));
        $this->assertSame('env-pass', config('mail.mailers.smtp.password'));
        $this->assertSame('env-from@gmail.com', config('mail.from.address'));
    }

    public function test_mail_configurator_prefers_db_smtp_over_env(): void
    {
        $this->configureEnvSmtp();

        $settings = new EmailSetting([
            'from_address' => 'db-from@example.com',
            'from_name' => 'DB Sender',
            'smtp_host' => 'mail.example.com',
            'smtp_port' => 465,
            'smtp_username' => 'db-user',
            'smtp_encryption' => 'ssl',
        ]);
        $settings->smtp_password = 'db-pass';

        $applied = app(MailConfigurator::class)->apply($settings);

        $this->assertTrue($applied);
        $this->assertSame('mail.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('ssl', config('mail.mailers.smtp.encryption'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('db-user', config('mail.mailers.smtp.username'));
        $this->assertSame('db-pass', config('mail.mailers.smtp.password'));
        $this->assertSame('db-from@example.com', config('mail.from.address'));
        $this->assertSame('DB Sender', config('mail.from.name'));
    }

    public function test_mail_configurator_does_not_apply_without_smtp_host_or_env_smtp(): void
    {
        config([
            'mail.default' => 'log',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 2525,
        ]);

        $applied = app(MailConfigurator::class)->apply(new EmailSetting);

        $this->assertFalse($applied);
    }

    public function test_logout_report_mail_uses_explicit_from_address(): void
    {
        $user = User::factory()->make(['name' => 'Operator One']);
        $session = new UserSession(['logout_at' => '2026-01-02 03:04:05']);

        $mail = new LogoutReportMail(
            $session,
            $user,
            [],
            '/tmp/report.xlsx',
            'reports@example.com',
            'Laboratory POS',
        );

        $envelope = $mail->envelope();

        $this->assertInstanceOf(Address::class, $envelope->from);
        $this->assertSame('reports@example.com', $envelope->from->address);
        $this->assertSame('Laboratory POS', $envelope->from->name);
        $this->assertSame('Operator Logout Audit - Operator One - 2026-01-02 03:04', $envelope->subject);
    }

    public function test_admin_test_email_sends_via_env_fallback_when_db_host_empty(): void
    {
        $this->configureEnvSmtp();
        Mail::fake();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        Livewire::actingAs($admin)
            ->test(EmailSettings::class)
            ->set('enabled', false)
            ->set('recipients', 'admin@example.com')
            ->set('smtp_host', '')
            ->call('sendTest')
            ->assertSet('testOk', true)
            ->assertSet('testMessage', 'Test email sent to admin@example.com.');
        // Mail::raw() is a no-op under Mail::fake() (not recorded as a
        // mailable), so the sent outcome is asserted via testOk above.
    }
}
