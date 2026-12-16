@php
    $company = app(\App\Services\SettingsService::class)->company();
    $currency = $company->currency_symbol ?: $company->currency ?: 'Rs.';
    $logoutDate = $session->logout_at ?? now();
    $dayDateLabel = \Illuminate\Support\Carbon::parse($summary['day_date'] ?? $logoutDate->toDateString())->format('l, d F Y');
    $dayTotal = $summary['day_billed'] ?? $summary['billed'] ?? 0;
    $dayBills = $summary['day_bills'] ?? null;
    $money = fn ($amount) => $currency.' '.number_format((float) ($amount ?? 0), 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Billing Summary</title>
</head>
<body style="margin:0;padding:0;background-color:#eef2f5;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">Total collected today: {{ $money($dayTotal) }} ({{ $dayDateLabel }}) — {{ $company->name }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef2f5;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="width:640px;max-width:100%;background-color:#ffffff;border:1px solid #dfe7ee;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(15,42,61,0.08);">

                    {{-- Header --}}
                    <tr>
                        <td style="background-color:#0f2a3d;padding:28px 32px 22px 32px;">
                            <p style="margin:0;font-size:11px;font-weight:bold;letter-spacing:3px;text-transform:uppercase;color:#5eead4;">{{ $company->name }}</p>
                            <h1 style="margin:10px 0 0 0;font-size:24px;line-height:1.25;color:#ffffff;font-weight:bold;">Daily Billing Summary</h1>
                            <p style="margin:6px 0 0 0;font-size:13px;color:#b8c7d4;">{{ $dayDateLabel }}</p>
                        </td>
                    </tr>
                    <tr><td style="height:4px;background-color:#0f766e;line-height:4px;font-size:0;">&nbsp;</td></tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:28px 32px 8px 32px;">
                            <p style="margin:0 0 14px 0;font-size:14px;">Dear Administrator,</p>
                            <p style="margin:0 0 18px 0;font-size:14px;line-height:1.65;color:#334155;">
                                Following the logout of <strong style="color:#0f2a3d;">{{ $user->name }}</strong>, please find below the formal
                                billing summary for <strong style="color:#0f2a3d;">{{ $dayDateLabel }}</strong>. The detailed sales
                                report workbook for this session is attached to this email for your kind reference.
                            </p>

                            {{-- Total collected today --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #99d5c9;border-radius:8px;background-color:#f0fdf9;">
                                <tr>
                                    <td style="padding:18px 20px;">
                                        <p style="margin:0;font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;color:#0f766e;">Total Collected Today</p>
                                        <p style="margin:6px 0 0 0;font-size:30px;line-height:1.15;font-weight:bold;color:#0f2a3d;">{{ $money($dayTotal) }}</p>
                                        <p style="margin:6px 0 0 0;font-size:12px;line-height:1.5;color:#64748b;">
                                            @if($dayBills !== null)
                                                From {{ number_format((int) $dayBills) }} completed bill{{ (int) $dayBills === 1 ? '' : 's' }} issued today across all operators.
                                            @else
                                                Across all operators for today.
                                            @endif
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            {{-- Operator / session --}}
                            <h2 style="margin:26px 0 10px 0;font-size:15px;color:#0f2a3d;border-bottom:2px solid #e2e8f0;padding-bottom:6px;">Operator &amp; Session Details</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;border-collapse:collapse;">
                                <tr><td style="padding:7px 0;color:#64748b;width:42%;">Operator</td><td style="padding:7px 0;text-align:right;font-weight:bold;color:#0f2a3d;">{{ $user->name }} <span style="font-weight:normal;color:#64748b;">({{ $user->username }})</span></td></tr>
                                <tr><td style="padding:7px 0;color:#64748b;border-top:1px solid #eef2f5;">Role</td><td style="padding:7px 0;text-align:right;font-weight:bold;color:#0f2a3d;border-top:1px solid #eef2f5;">{{ ucfirst($user->role) }}</td></tr>
                                <tr><td style="padding:7px 0;color:#64748b;border-top:1px solid #eef2f5;">Login Time</td><td style="padding:7px 0;text-align:right;color:#1e293b;border-top:1px solid #eef2f5;">{{ $session->login_at?->format('d M Y, h:i A') }}</td></tr>
                                <tr><td style="padding:7px 0;color:#64748b;border-top:1px solid #eef2f5;">Logout Time</td><td style="padding:7px 0;text-align:right;color:#1e293b;border-top:1px solid #eef2f5;">{{ $session->logout_at?->format('d M Y, h:i A') }}</td></tr>
                                <tr><td style="padding:7px 0;color:#64748b;border-top:1px solid #eef2f5;">Session Duration</td><td style="padding:7px 0;text-align:right;color:#1e293b;border-top:1px solid #eef2f5;">{{ $session->durationForHumans }}</td></tr>
                            </table>

                            {{-- Session billing --}}
                            <h2 style="margin:26px 0 10px 0;font-size:15px;color:#0f2a3d;border-bottom:2px solid #e2e8f0;padding-bottom:6px;">Billing Summary — This Session</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;border-collapse:collapse;border:1px solid #dfe7ee;border-radius:8px;">
                                <tr style="background-color:#f8fafc;"><td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;color:#334155;">Patients Served</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;color:#0f2a3d;">{{ number_format((int) ($summary['patients'] ?? 0)) }}</td></tr>
                                <tr><td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;color:#334155;">Bills Generated</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;color:#0f2a3d;">{{ number_format((int) ($summary['bills'] ?? 0)) }}</td></tr>
                                <tr style="background-color:#f8fafc;"><td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;color:#334155;">Tests Performed</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;color:#0f2a3d;">{{ number_format((int) ($summary['performed'] ?? 0)) }}</td></tr>
                                <tr><td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;color:#334155;">Tests Verified</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;color:#0f2a3d;">{{ number_format((int) ($summary['verified'] ?? 0)) }}</td></tr>
                                <tr style="background-color:#f0fdf9;"><td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;color:#0f2a3d;font-weight:bold;">Total Billed (This Session)</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #e2e8f0;font-weight:bold;color:#0f766e;">{{ $money($summary['billed'] ?? 0) }}</td></tr>
                                <tr><td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;color:#334155;">Total Discounts Given</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #e2e8f0;color:#1e293b;">{{ $money($summary['discounts'] ?? 0) }}</td></tr>
                                <tr style="background-color:#f8fafc;"><td style="padding:10px 14px;color:#334155;">Cancelled / Voided Bills</td><td style="padding:10px 14px;text-align:right;font-weight:bold;color:#0f2a3d;">{{ number_format((int) ($summary['voided'] ?? 0)) }} <span style="font-weight:normal;color:#64748b;">({{ $money($summary['voided_amount'] ?? 0) }})</span></td></tr>
                            </table>

                            <p style="margin:20px 0 0 0;font-size:12px;line-height:1.65;color:#64748b;">
                                The attached Excel workbook contains the Summary (sales analytics), Transactions, and Bills (sales records) sheets for this session,
                                and is retained locally under <span style="color:#334155;">storage/app/logout-reports</span> even if email delivery fails.
                            </p>
                            <p style="margin:18px 0 0 0;font-size:13px;line-height:1.6;color:#334155;">
                                Thank you for your attention.<br>
                                <span style="color:#0f2a3d;font-weight:bold;">Regards,</span><br>
                                {{ $company->name }}<br>
                                <span style="color:#64748b;">Laboratory POS — Automated Reporting System</span>
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;padding:16px 32px;font-size:11px;line-height:1.6;color:#94a3b8;">
                            Generated on {{ now()->format('d M Y, h:i A') }} &middot; Session ID: <span style="font-family:Courier,monospace;">{{ $session->uuid }}</span><br>
                            @if(filled($company->phone)){{ $company->phone }} &middot; @endif
                            @if(filled($company->email)){{ $company->email }} &middot; @endif
                            @if(filled($company->website)){{ $company->website }} &middot; @endif
                            {{ $company->name }}<br>
                            This is a system-generated email. Please do not reply to this message.
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
