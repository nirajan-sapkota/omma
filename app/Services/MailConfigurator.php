<?php

namespace App\Services;

use App\Models\EmailSetting;

class MailConfigurator
{
    public function apply(EmailSetting $settings): bool
    {
        // DB settings take precedence; empty DB fields fall back to the
        // .env SMTP configuration (config/mail.php), like the per-account
        // fallback in BusinessEmailService::ensureMailer().
        $usingSettingsHost = filled($settings->smtp_host);

        $configuredHost = config('mail.mailers.smtp.host');
        $host = $usingSettingsHost ? $settings->smtp_host : $configuredHost;

        if (! $host) {
            return false;
        }

        if (! $usingSettingsHost && config('mail.default') !== 'smtp'
            && in_array($configuredHost, ['127.0.0.1', 'localhost'], true)) {
            return false;
        }

        $configuredEncryption = config('mail.mailers.smtp.encryption')
            ?: (config('mail.mailers.smtp.scheme') === 'smtps' ? 'ssl' : 'tls');
        $encryption = $usingSettingsHost
            ? ($settings->smtp_encryption ?: $configuredEncryption)
            : $configuredEncryption;

        $scheme = match ($encryption) {
            'ssl' => 'smtps',
            'tls' => 'smtp',
            default => 'smtp',
        };

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => $usingSettingsHost
                ? ($settings->smtp_port ?: 587)
                : (config('mail.mailers.smtp.port') ?: 587),
            'mail.mailers.smtp.encryption' => $encryption === 'none' ? null : $encryption,
            'mail.mailers.smtp.username' => $settings->smtp_username ?: config('mail.mailers.smtp.username'),
            'mail.mailers.smtp.password' => $settings->smtp_password ?: config('mail.mailers.smtp.password'),
            'mail.mailers.smtp.timeout' => 15,
            'mail.from.address' => $settings->from_address ?: config('mail.from.address'),
            'mail.from.name' => $settings->from_name ?: config('mail.from.name'),
        ]);

        return true;
    }
}
