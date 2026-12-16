<?php

namespace App\Services;

use App\Mail\LogoutReportMail;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\EmailSetting;
use App\Models\LogoutReport;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Excel\ExcelExportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class LogoutReportService
{
    public function __construct(
        protected ExcelExportService $excel,
        protected AuditLogger $audit,
        protected SettingsService $settings,
        protected MailConfigurator $mailConfigurator,
    ) {}

    /**
     * Close the operator session and generate / email the audit workbook.
     * Safe to call more than once per session: a unique report row and the
     * session logout timestamp prevent duplicate reports.
     */
    public function handle(UserSession $session, User $user): ?LogoutReport
    {
        $report = DB::transaction(function () use ($session, $user) {
            $locked = UserSession::query()->lockForUpdate()->find($session->id);

            if (! $locked || $locked->logout_at !== null) {
                return $locked?->report;
            }

            $logoutAt = Carbon::now();
            $duration = max(0, $locked->login_at->diffInSeconds($logoutAt));

            $locked->update([
                'logout_at' => $logoutAt,
                'duration_seconds' => $duration,
                'status' => 'closed',
            ]);

            return LogoutReport::create([
                'user_session_id' => $locked->id,
                'user_id' => $user->id,
                'file_path' => '',
                'generated_at' => $logoutAt,
                'email_status' => 'pending',
            ]);
        });

        if (! $report) {
            return null;
        }

        $session->refresh();

        if ($report->file_path !== '') {
            return $report;
        }

        // Wait for any in-flight billing transaction of this operator to
        // finish before reading the data for the audit workbook.
        $lock = Cache::lock('billing:user:'.$user->id, 60);
        try {
            $lock->block(10);
        } catch (\Throwable) {
            // Continue; SQLite's busy timeout still protects consistency.
        }

        try {
            $summary = $this->buildSummary($session, $user);
            $bills = $this->sessionBills($session, $user);
            $auditLogs = AuditLog::query()
                ->where('user_id', $user->id)
                ->whereBetween('created_at', [$session->login_at, $session->logout_at])
                ->orderBy('created_at')
                ->get();

            $this->excel->setCurrency($this->settings->company()->currency ?: 'NPR');
            $path = $this->excel->logoutReport($session, $user, $summary, $bills, $auditLogs);

            $report->update([
                'file_path' => $path,
                'summary' => $summary,
            ]);
        } catch (\Throwable $e) {
            Log::error('Logout report generation failed: '.$e->getMessage(), ['exception' => $e]);
            $report->update([
                'email_status' => 'generation_failed',
                'email_error' => $e->getMessage(),
            ]);

            return $report;
        } finally {
            try {
                $lock->release();
            } catch (\Throwable) {
                // lock may not have been acquired
            }
        }

        $this->sendReport($report, $session, $user, $summary);

        $this->audit->log('logout.report.generated', 'audit', 'Logout report generated for '.$user->name, [
            'session_id' => $session->uuid,
            'file' => basename($report->file_path),
            'email_status' => $report->email_status,
        ], $report);

        return $report->refresh();
    }

    protected function sendReport(LogoutReport $report, UserSession $session, User $user, array $summary): void
    {
        /** @var EmailSetting $email */
        $email = $this->settings->email();
        $recipients = $this->recipientsFor($email);

        if (! $email->enabled || ! $email->send_on_logout) {
            $report->update(['email_status' => 'disabled']);
            $report->update(['recipients' => implode(', ', $recipients) ?: null]);

            return;
        }

        if ($recipients === []) {
            $report->update([
                'email_status' => 'no_recipients',
                'email_error' => 'No valid recipient or active admin email addresses are configured.',
                'recipients' => null,
            ]);

            return;
        }

        $report->update(['recipients' => implode(', ', $recipients)]);

        try {
            if (! $this->mailConfigurator->apply()) {
                throw new \RuntimeException('SMTP is not configured in .env (MAIL_HOST / MAIL_MAILER).');
            }

            Mail::to($recipients)->send(new LogoutReportMail(
                $session,
                $user,
                $summary,
                $report->file_path,
                config('mail.from.address'),
                config('mail.from.name'),
            ));

            $report->update([
                'email_status' => 'sent',
                'emailed_at' => Carbon::now(),
                'email_error' => null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Logout report email failed: '.$e->getMessage());
            $report->update([
                'email_status' => 'failed',
                'email_error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Configured report recipients plus every active admin user's
     * deliverable email address, de-duplicated (case-insensitive).
     * `.local` addresses are skipped: they are not routable via SMTP.
     *
     * @return array<int, string>
     */
    public function recipientsFor(EmailSetting $email): array
    {
        $adminEmails = User::query()
            ->admins()
            ->active()
            ->pluck('email')
            ->filter(fn ($address) => is_string($address)
                && filter_var(trim($address), FILTER_VALIDATE_EMAIL)
                && ! str_ends_with(strtolower(trim($address)), '.local'))
            ->map(fn ($address) => trim($address))
            ->values()
            ->all();

        return collect([...$email->recipientList(), ...$adminEmails])
            ->unique(fn ($address) => strtolower($address))
            ->values()
            ->all();
    }

    public function buildSummary(UserSession $session, User $user): array
    {
        $bills = Bill::query()
            ->where('user_id', $user->id)
            ->whereBetween('billed_at', [$session->login_at, $session->logout_at ?? Carbon::now()])
            ->with('items')
            ->get();

        $completed = $bills->where('status', Bill::STATUS_COMPLETED);
        $voided = Bill::query()
            ->where('voided_by', $user->id)
            ->whereBetween('voided_at', [$session->login_at, $session->logout_at ?? Carbon::now()]);

        // Whole-lab total for the calendar day of logout (all operators),
        // e.g. "today collected Rs. 40,000.00".
        $logoutAt = $session->logout_at ?? Carbon::now();
        $dayBills = Bill::query()
            ->completed()
            ->between($logoutAt->copy()->startOfDay(), $logoutAt->copy()->endOfDay());

        return [
            'patients' => $bills->pluck('patient_id')->unique()->count(),
            'bills' => $bills->count(),
            'performed' => $bills->sum(fn (Bill $bill) => $bill->items->where('performed', true)->count()),
            'verified' => $bills->sum(fn (Bill $bill) => $bill->items->where('verified', true)->count()),
            'billed' => round((float) $completed->sum('grand_total'), 2),
            'discounts' => round((float) $completed->sum('discount_amount'), 2),
            'voided' => $voided->count(),
            'voided_amount' => round((float) $voided->sum('grand_total'), 2),
            'day_billed' => round((float) (clone $dayBills)->sum('grand_total'), 2),
            'day_bills' => (clone $dayBills)->count(),
            'day_date' => $logoutAt->toDateString(),
        ];
    }

    protected function sessionBills(UserSession $session, User $user)
    {
        return Bill::query()
            ->where('user_id', $user->id)
            ->whereBetween('billed_at', [$session->login_at, $session->logout_at ?? Carbon::now()])
            ->with(['items', 'user'])
            ->orderBy('billed_at')
            ->get();
    }
}
