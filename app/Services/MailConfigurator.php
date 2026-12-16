<?php

namespace App\Services;

class MailConfigurator
{
    /**
     * Use the SMTP configuration from .env (config/mail.php).
     *
     * SMTP server settings are intentionally not stored in the database
     * or edited in the admin UI; they live in MAIL_* environment values.
     */
    public function apply(): bool
    {
        $host = config('mail.mailers.smtp.host');

        if (! $host) {
            return false;
        }

        if (config('mail.default') !== 'smtp'
            && in_array($host, ['127.0.0.1', 'localhost'], true)) {
            return false;
        }

        $encryption = config('mail.mailers.smtp.encryption')
            ?: (config('mail.mailers.smtp.scheme') === 'smtps' ? 'ssl' : 'tls');

        $scheme = match ($encryption) {
            'ssl' => 'smtps',
            default => 'smtp',
        };

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.encryption' => $encryption === 'none' ? null : $encryption,
            'mail.mailers.smtp.timeout' => 15,
        ]);

        return true;
    }
}
