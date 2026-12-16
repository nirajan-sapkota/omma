<?php

namespace App\Mail;

use App\Models\User;
use App\Models\UserSession;
use App\Services\SettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LogoutReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public UserSession $session,
        public User $user,
        public array $summary,
        public string $filePath,
        public ?string $fromAddress = null,
        public ?string $fromName = null,
    ) {}

    public function envelope(): Envelope
    {
        $from = $this->fromAddress
            ? new Address($this->fromAddress, $this->fromName ?: config('mail.from.name'))
            : null;

        $company = app(SettingsService::class)->company();
        $currency = $company->currency_symbol ?: $company->currency ?: 'Rs.';
        $dayTotal = $this->summary['day_billed'] ?? $this->summary['billed'] ?? 0;
        $dayDate = $this->summary['day_date'] ?? $this->session->logout_at?->toDateString();

        return new Envelope(
            from: $from,
            subject: 'Daily Billing Summary'
                .($dayDate ? ' - '.$dayDate : '')
                .' - Total Collected: '.$currency.' '.number_format((float) $dayTotal, 2)
                .' - '.$this->user->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.logout-report',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromPath($this->filePath)
                ->as(basename($this->filePath))
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ];
    }
}
