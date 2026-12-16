<?php

namespace Tests\Feature;

use App\Livewire\Admin\EmailSettings;
use App\Mail\LogoutReportMail;
use App\Models\Bill;
use App\Models\EmailSetting;
use App\Models\User;
use App\Models\UserSession;
use App\Services\LogoutReportService;
use App\Services\MailConfigurator;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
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
            ['day_billed' => 40000, 'day_date' => '2026-01-02'],
            '/tmp/report.xlsx',
            'reports@example.com',
            'Laboratory POS',
        );

        $envelope = $mail->envelope();

        $this->assertInstanceOf(Address::class, $envelope->from);
        $this->assertSame('reports@example.com', $envelope->from->address);
        $this->assertSame('Laboratory POS', $envelope->from->name);
        $this->assertSame('Daily Billing Summary - 2026-01-02 - Total Collected: Rs. 40,000.00 - Operator One', $envelope->subject);
    }

    public function test_logout_report_email_renders_formal_day_total(): void
    {
        $user = User::factory()->make(['name' => 'Operator One', 'username' => 'op1']);
        $session = new UserSession([
            'uuid' => 'test-session-uuid',
            'login_at' => '2026-01-02 09:00:00',
            'logout_at' => '2026-01-02 17:00:00',
            'duration_seconds' => 28800,
        ]);

        $mail = new LogoutReportMail(
            $session,
            $user,
            [
                'patients' => 3,
                'bills' => 4,
                'performed' => 10,
                'verified' => 8,
                'billed' => 40000,
                'discounts' => 1000,
                'voided' => 0,
                'voided_amount' => 0,
                'day_billed' => 40000,
                'day_bills' => 5,
                'day_date' => '2026-01-02',
            ],
            '/tmp/report.xlsx',
        );

        $mail->assertSeeInHtml('Daily Billing Summary')
            ->assertSeeInHtml('Dear Administrator,')
            ->assertSeeInHtml('Total Collected Today')
            ->assertSeeInHtml('Rs. 40,000.00')
            ->assertSeeInHtml('Friday, 02 January 2026')
            ->assertSeeInHtml('Operator One');
    }

    public function test_build_summary_day_total_covers_all_operators_for_logout_day(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR, 'active' => true]);
        $other = User::factory()->create(['role' => User::ROLE_OPERATOR, 'active' => true]);
        $session = new UserSession([
            'login_at' => '2026-01-02 09:00:00',
            'logout_at' => '2026-01-02 17:00:00',
        ]);

        Bill::factory()->create(['user_id' => $operator->id, 'billed_at' => '2026-01-02 10:00:00', 'subtotal' => 41000, 'discount_amount' => 1000, 'grand_total' => 40000]);
        Bill::factory()->create(['user_id' => $other->id, 'billed_at' => '2026-01-02 11:00:00', 'grand_total' => 10000]);
        Bill::factory()->create(['user_id' => $operator->id, 'billed_at' => '2026-01-02 08:00:00', 'grand_total' => 5000]);
        Bill::factory()->create(['user_id' => $operator->id, 'billed_at' => '2026-01-01 10:00:00', 'grand_total' => 9999]);
        Bill::factory()->voided()->create([
            'user_id' => $operator->id,
            'voided_by' => $operator->id,
            'status' => Bill::STATUS_VOIDED,
            'billed_at' => '2026-01-02 12:00:00',
            'voided_at' => '2026-01-02 12:30:00',
            'grand_total' => 7000,
        ]);

        $summary = app(LogoutReportService::class)->buildSummary($session, $operator);

        $this->assertSame(55000.0, $summary['day_billed']);
        $this->assertSame(3, $summary['day_bills']);
        $this->assertSame('2026-01-02', $summary['day_date']);
        $this->assertSame(40000.0, $summary['billed']);
        $this->assertSame(1, $summary['voided']);
    }

    public function test_report_recipients_include_active_admins_and_configured_addresses(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true, 'email' => 'boss@example.com']);
        User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true, 'email' => 'owner@example.com']);
        User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => false, 'email' => 'inactive@example.com']);
        User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true, 'email' => 'admin@labpos.local']);
        User::factory()->create(['role' => User::ROLE_OPERATOR, 'active' => true, 'email' => 'operator@example.com']);

        $settings = new EmailSetting(['recipients' => ['Owner@Example.com']]);

        $recipients = app(LogoutReportService::class)->recipientsFor($settings);

        $this->assertSame(['Owner@Example.com', 'boss@example.com'], $recipients);
    }

    public function test_operator_logout_emails_audit_report_to_admin(): void
    {
        $this->configureEnvSmtp();
        Mail::fake();

        $operator = User::factory()->create(['username' => 'operator1', 'role' => User::ROLE_OPERATOR, 'active' => true]);
        User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true, 'email' => 'boss@example.com']);

        $session = UserSession::create([
            'uuid' => UserSession::newUuid(),
            'user_id' => $operator->id,
            'login_at' => now()->subHours(3),
            'status' => 'active',
        ]);

        Bill::factory()->create([
            'user_id' => $operator->id,
            'billed_at' => now()->subHour(),
            'grand_total' => 40000,
        ]);

        EmailSetting::current()->update([
            'enabled' => true,
            'send_on_logout' => true,
            'recipients' => ['accounts@example.com'],
        ]);
        app(SettingsService::class)->forget();

        $report = app(LogoutReportService::class)->handle($session->fresh(), $operator);

        try {
            $this->assertSame('sent', $report->email_status, 'email_error: '.$report->email_error);
            $this->assertSame(40000.0, (float) ($report->summary['day_billed'] ?? 0));
            $this->assertTrue(str_contains((string) $report->recipients, 'boss@example.com'));
            $this->assertTrue(str_contains((string) $report->recipients, 'accounts@example.com'));

            Mail::assertSent(LogoutReportMail::class, fn (LogoutReportMail $mail) => $mail->hasTo('boss@example.com')
                && $mail->hasTo('accounts@example.com')
                && (float) ($mail->summary['day_billed'] ?? 0) === 40000.0
                && str_contains($mail->envelope()->subject, 'Total Collected: Rs. 40,000.00'));

            // Excel contains sales analytics + sales records only (no audit logs).
            $workbook = IOFactory::load($report->file_path);
            try {
                $this->assertSame(['Summary', 'Transactions', 'Bills'], $workbook->getSheetNames());
            } finally {
                $workbook->disconnectWorksheets();
            }
        } finally {
            if ($report->file_path && file_exists($report->file_path)) {
                unlink($report->file_path);
            }
        }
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
