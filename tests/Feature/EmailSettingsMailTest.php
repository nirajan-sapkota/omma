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

    public function test_mail_configurator_uses_env_smtp(): void
    {
        $this->configureEnvSmtp();

        $applied = app(MailConfigurator::class)->apply();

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

    public function test_mail_configurator_ignores_db_smtp_settings(): void
    {
        $this->configureEnvSmtp();

        EmailSetting::current()->update([
            'smtp_host' => 'mail.example.com',
            'smtp_port' => 465,
            'smtp_username' => 'db-user',
            'smtp_encryption' => 'ssl',
            'from_address' => 'db-from@example.com',
        ]);

        $applied = app(MailConfigurator::class)->apply();

        $this->assertTrue($applied);
        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('env-user@gmail.com', config('mail.mailers.smtp.username'));
        $this->assertSame('env-from@gmail.com', config('mail.from.address'));
    }

    public function test_mail_configurator_does_not_apply_without_env_smtp(): void
    {
        config([
            'mail.default' => 'log',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 2525,
        ]);

        $applied = app(MailConfigurator::class)->apply();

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

    public function test_admin_test_email_sends_via_env_smtp(): void
    {
        $this->configureEnvSmtp();
        Mail::fake();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        Livewire::actingAs($admin)
            ->test(EmailSettings::class)
            ->set('enabled', false)
            ->set('recipients', 'admin@example.com')
            ->call('sendTest')
            ->assertSet('testOk', true)
            ->assertSet('testMessage', 'Test email sent to admin@example.com.');
        // Mail::raw() is a no-op under Mail::fake() (not recorded as a
        // mailable), so the sent outcome is asserted via testOk above.
    }

    public function test_admin_can_save_logout_tick_marks_and_recipients(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        Livewire::actingAs($admin)
            ->test(EmailSettings::class)
            ->set('enabled', true)
            ->set('send_on_logout', true)
            ->set('recipients', "admin@example.com\nowner@example.com")
            ->call('save')
            ->assertHasNoErrors();

        $email = EmailSetting::current();

        $this->assertTrue($email->enabled);
        $this->assertTrue($email->send_on_logout);
        $this->assertSame(['admin@example.com', 'owner@example.com'], $email->recipients);
    }
}
