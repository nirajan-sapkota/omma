<?php

namespace App\Mail;

use App\Models\User;
use App\Models\UserSession;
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

        return new Envelope(
            from: $from,
            subject: 'Operator Logout Audit - '.$this->user->name.' - '.$this->session->logout_at?->format('Y-m-d H:i'),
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
