<?php

namespace App\Services;

use App\Models\EmailSetting;

class MailConfigurator
{
    public function apply(EmailSetting $settings): bool
    {
        if (! $settings->smtp_host) {
            return false;
        }

        $scheme = match ($settings->smtp_encryption) {
            'ssl' => 'smtps',
            'tls' => 'smtp',
            default => 'smtp',
        };

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.host' => $settings->smtp_host,
            'mail.mailers.smtp.port' => $settings->smtp_port ?: 587,
            'mail.mailers.smtp.username' => $settings->smtp_username,
            'mail.mailers.smtp.password' => $settings->smtp_password,
            'mail.mailers.smtp.timeout' => 15,
            'mail.from.address' => $settings->from_address ?: config('mail.from.address'),
            'mail.from.name' => $settings->from_name ?: config('app.name'),
        ]);

        return true;
    }
}
