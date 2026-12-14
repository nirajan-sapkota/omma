@php
    $currency = $company->currency_symbol ?: 'Rs.';
    $paperWidth = (int) ($printer->paper_width ?: 80);
    $dateFormat = $company->date_format ?: 'Y-m-d';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt {{ $bill->invoice_number }}</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e5e7eb;
            font-family: "Consolas", "Courier New", ui-monospace, monospace;
            color: #111;
            font-size: 11px;
            line-height: 1.45;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            padding: 10px;
            background: rgba(250, 250, 252, .82);
            border-bottom: 1px solid rgba(0, 0, 0, .08);
            backdrop-filter: blur(20px) saturate(170%);
            -webkit-backdrop-filter: blur(20px) saturate(170%);
        }
        .toolbar button, .toolbar a {
            border: 1px solid rgba(0, 0, 0, .12);
            border-radius: 8px;
            padding: 8px 14px;
            font: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print { background: linear-gradient(180deg, #1a8cff, #0071e3); border-color: rgba(0, 40, 90, .18); color: #fff; box-shadow: inset 0 1px 0 rgba(255, 255, 255, .35), 0 1px 2px rgba(0, 60, 120, .22); }
        .btn-close { background: linear-gradient(180deg, #fff, #f4f4f7); color: #1d1d1f; box-shadow: inset 0 1px 0 #fff, 0 1px 2px rgba(0, 0, 0, .07); }
        .receipt-wrap { padding: 18px 8px 40px; display: flex; justify-content: center; }
        .receipt {
            width: {{ $paperWidth === 58 ? '54mm' : '76mm' }};
            min-height: 60mm;
            background: #fff;
            padding: 3mm 3mm 5mm;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .18);
        }
        .center { text-align: center; }
        .logo { max-width: 34mm; max-height: 18mm; object-fit: contain; margin: 0 auto 2mm; display: block; filter: grayscale(1) contrast(1.2); }
        .company { font-size: 15px; font-weight: 900; text-transform: uppercase; letter-spacing: .5px; }
        .muted { color: #333; }
        .small { font-size: 9.5px; }
        .hr { border-top: 1px dashed #111; margin: 2mm 0; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .row .label { color: #333; }
        .row .value { text-align: right; }
        .items { width: 100%; border-collapse: collapse; }
        .items td { vertical-align: top; padding: 0.4mm 0; }
        .items .name { padding-right: 2mm; }
        .items .amt { text-align: right; white-space: nowrap; }
        .status { font-size: 9px; color: #333; }
        .discount { color: #047857; }
        .total-row { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 1mm; }
        .total-label { font-size: 14px; font-weight: 900; }
        .total-value { font-size: 19px; font-weight: 900; }
        .footer { text-align: center; font-size: 9.5px; margin-top: 3mm; white-space: pre-line; }
        .void { border: 2px solid #000; padding: 1mm; text-align: center; font-weight: 900; margin: 2mm 0; letter-spacing: 1px; }
        @media print {
            @page { size: {{ $paperWidth }}mm auto; margin: 2mm; }
            body { background: #fff; font-size: 10.5px; }
            .toolbar { display: none !important; }
            .receipt-wrap { padding: 0; display: block; }
            .receipt { width: 100%; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn-print" onclick="window.print()">🖨 Print receipt</button>
        <a class="btn-close" href="{{ route('bills.show', $bill) }}">View bill</a>
        <button type="button" class="btn-close" onclick="window.close()">Close</button>
    </div>

    <div class="receipt-wrap">
        <div class="receipt">
            <div class="center">
                @if ($company->logo_path)
                    <img src="{{ route('company.logo') }}" alt="Logo" class="logo">
                @endif
                <div class="company">{{ $company->name }}</div>
                @if ($company->receipt_header)
                    <div class="small" style="white-space: pre-line;">{{ $company->receipt_header }}</div>
                @endif
                @if ($company->address)
                    <div class="small muted">{{ $company->address }}</div>
                @endif
                @if ($company->phone || $company->email)
                    <div class="small muted">{{ collect([$company->phone, $company->email])->filter()->implode(' | ') }}</div>
                @endif
                @if ($company->pan_vat)
                    <div class="small muted">PAN/VAT: {{ $company->pan_vat }}</div>
                @endif
                @if ($company->website)
                    <div class="small muted">{{ $company->website }}</div>
                @endif
            </div>

            <div class="hr"></div>

            @if ($bill->isVoided())
                <div class="void">*** VOID / CANCELLED ***</div>
            @endif

            <div class="row"><span class="label">Invoice:</span><span class="value">{{ $bill->invoice_number }}</span></div>
            <div class="row"><span class="label">Date:</span><span class="value">{{ $bill->billed_at?->format($dateFormat.' H:i') }}</span></div>
            <div class="row"><span class="label">Patient:</span><span class="value">{{ $bill->patient_name }}</span></div>
            @if ($bill->patient_phone)
                <div class="row"><span class="label">Phone:</span><span class="value">{{ $bill->patient_phone }}</span></div>
            @endif
            @if ($bill->patient_age !== null || $bill->patient_sex)
                <div class="row"><span class="label">Age/Sex:</span><span class="value">{{ $bill->patient_age !== null ? $bill->patient_age.' yrs' : '' }}{{ $bill->patient_age !== null && $bill->patient_sex ? ' / ' : '' }}{{ $bill->patient_sex }}</span></div>
            @endif
            @if ($bill->patient_address)
                <div class="row"><span class="label">Address:</span><span class="value">{{ $bill->patient_address }}</span></div>
            @endif
            <div class="row"><span class="label">Operator:</span><span class="value">{{ $bill->user?->name ?? 'N/A' }}</span></div>

            <div class="hr"></div>

            <table class="items">
                <tbody>
                    @foreach ($bill->items as $item)
                        <tr>
                            <td class="name" colspan="2">
                                <strong>{{ $item->test_name }}</strong>@if (! $item->is_billed) <span class="small">(not billed)</span>@endif
                                <div class="status">
                                    {{ $item->test_code ?: 'LAB' }} &middot; Performed: {{ $item->performed ? 'Yes' : 'No' }}
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="small muted">&nbsp;</td>
                            <td class="amt {{ $item->is_billed ? '' : 'muted' }}">{{ number_format((float) $item->unit_price, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="hr"></div>

            <div class="row"><span class="label">Subtotal:</span><span class="value">{{ number_format((float) $bill->subtotal, 2) }}</span></div>
            @if ((float) $bill->discount_amount > 0)
                <div class="row discount">
                    <span class="label">Discount{{ $bill->discount_type === 'percent' ? ' ('.$bill->discount_value.'%)' : '' }}:</span>
                    <span class="value">-{{ number_format((float) $bill->discount_amount, 2) }}</span>
                </div>
            @endif
            <div class="hr"></div>
            <div class="total-row">
                <span class="total-label">{{ $currency }} TOTAL</span>
                <span class="total-value">{{ number_format((float) $bill->grand_total, 2) }}</span>
            </div>
            <div class="row"><span class="label">Payment:</span><span class="value">{{ strtoupper($bill->payment_method) }} / {{ strtoupper($bill->payment_status) }}</span></div>
            <div class="row"><span class="label">Tests billed:</span><span class="value">{{ $bill->items->where('is_billed', true)->count() }}</span></div>
            <div class="row"><span class="label">Performed:</span><span class="value">{{ $bill->items->where('performed', true)->count() }}</span></div>

            <div class="hr"></div>

            <div class="footer">
                {{ $company->receipt_footer ?: 'Thank you for choosing our laboratory.' }}
            </div>
            <div class="footer small">Thank you. Get well soon!</div>
            <div class="center small" style="margin-top: 3mm;">Printed {{ now()->format($dateFormat.' H:i') }}</div>
        </div>
    </div>

    @if ($autoprint)
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 450);
            });
        </script>
    @endif
</body>
</html>
