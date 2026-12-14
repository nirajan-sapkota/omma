@php
    $company = app(\App\Services\SettingsService::class)->company();
    $currency = $company->currency_symbol ?: 'NPR';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Operator logout audit</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <div style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
        <div style="background:#0b1f26;color:#ffffff;padding:24px;">
            <p style="margin:0;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#5eead4;">{{ $company->name }}</p>
            <h1 style="margin:8px 0 0;font-size:22px;">Operator logout audit report</h1>
            <p style="margin:6px 0 0;font-size:13px;color:#94a3b8;">The Excel workbook is attached to this email.</p>
        </div>

        <div style="padding:24px;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <tr><td style="padding:6px 0;color:#64748b;">Operator</td><td style="padding:6px 0;text-align:right;font-weight:bold;">{{ $user->name }} ({{ $user->username }})</td></tr>
                <tr><td style="padding:6px 0;color:#64748b;">Role</td><td style="padding:6px 0;text-align:right;font-weight:bold;">{{ ucfirst($user->role) }}</td></tr>
                <tr><td style="padding:6px 0;color:#64748b;">Login</td><td style="padding:6px 0;text-align:right;">{{ $session->login_at?->format('Y-m-d H:i:s') }}</td></tr>
                <tr><td style="padding:6px 0;color:#64748b;">Logout</td><td style="padding:6px 0;text-align:right;">{{ $session->logout_at?->format('Y-m-d H:i:s') }}</td></tr>
                <tr><td style="padding:6px 0;color:#64748b;">Duration</td><td style="padding:6px 0;text-align:right;">{{ $session->durationForHumans }}</td></tr>
            </table>

            <h2 style="margin:24px 0 8px;font-size:15px;color:#0f766e;">Billing summary</h2>
            <table style="width:100%;border-collapse:collapse;font-size:13px;border:1px solid #e2e8f0;border-radius:8px;">
                <tr style="background:#f8fafc;"><td style="padding:8px 12px;border-bottom:1px solid #e2e8f0;">Patients registered</td><td style="padding:8px 12px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;">{{ $summary['patients'] ?? 0 }}</td></tr>
                <tr><td style="padding:8px 12px;border-bottom:1px solid #e2e8f0;">Bills generated</td><td style="padding:8px 12px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;">{{ $summary['bills'] ?? 0 }}</td></tr>
                <tr style="background:#f8fafc;"><td style="padding:8px 12px;border-bottom:1px solid #e2e8f0;">Tests performed</td><td style="padding:8px 12px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;">{{ $summary['performed'] ?? 0 }}</td></tr>
                <tr><td style="padding:8px 12px;border-bottom:1px solid #e2e8f0;">Tests verified</td><td style="padding:8px 12px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;">{{ $summary['verified'] ?? 0 }}</td></tr>
                <tr style="background:#f8fafc;"><td style="padding:8px 12px;border-bottom:1px solid #e2e8f0;">Total billed</td><td style="padding:8px 12px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;">{{ $currency }} {{ number_format($summary['billed'] ?? 0, 2) }}</td></tr>
                <tr><td style="padding:8px 12px;border-bottom:1px solid #e2e8f0;">Total discounts</td><td style="padding:8px 12px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;">{{ $currency }} {{ number_format($summary['discounts'] ?? 0, 2) }}</td></tr>
                <tr style="background:#f8fafc;"><td style="padding:8px 12px;">Cancelled / voided bills</td><td style="padding:8px 12px;text-align:right;font-weight:bold;">{{ $summary['voided'] ?? 0 }}</td></tr>
            </table>

            <p style="margin:20px 0 0;font-size:12px;line-height:1.6;color:#64748b;">
                The attached workbook contains a Summary sheet, a detailed Transactions sheet, a Bills sheet and an Audit Log sheet.
                This message was generated automatically by Laboratory POS for session <span style="font-family:monospace;">{{ $session->uuid }}</span>.
            </p>
        </div>

        <div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:14px 24px;font-size:11px;color:#94a3b8;">
            Generated {{ now()->format('Y-m-d H:i:s') }} &middot; {{ $company->name }}
        </div>
    </div>
</body>
</html>
