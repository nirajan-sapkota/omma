<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Services\AuditLogger;
use App\Services\Printing\PrinterService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrintController extends Controller
{
    public function __construct(
        protected PrinterService $printer,
        protected SettingsService $settings,
        protected AuditLogger $audit,
    ) {}

    /**
     * Raw ESC/POS receipt bytes for the browser thermal printer (Web Bluetooth / WebUSB).
     */
    public function escpos(Bill $bill): Response
    {
        $bytes = $this->printer->receiptBytes($bill);

        return response($bytes, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="receipt-'.$bill->invoice_number.'.escpos"',
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'no-store, private',
            'X-Paper-Width' => (string) ($this->settings->printer()->paper_width ?: 80),
        ]);
    }

    /**
     * Raw ESC/POS test receipt for the browser thermal printer.
     */
    public function testBytes(Request $request): Response
    {
        $this->authorizeAdmin($request);

        $bytes = $this->printer->testReceiptBytes();

        return response($bytes, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="printer-test.escpos"',
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Audit a receipt printed from the browser thermal printer.
     */
    public function logBrowserPrint(Bill $bill, Request $request): JsonResponse
    {
        $data = $request->validate([
            'transport' => ['nullable', 'string', 'max:20'],
        ]);

        $transport = trim((string) ($data['transport'] ?? '')) ?: 'browser';

        $this->audit->log(
            'bill.printed',
            'printing',
            'Receipt printed via browser '.$transport.' for '.$bill->invoice_number,
            ['transport' => $transport],
            $bill
        );

        return response()->json(['ok' => true]);
    }

    /**
     * Structured receipt data for the browser-side canvas renderer. The same
     * values feed the HTML receipt page so thermal and browser output match.
     */
    public function receiptData(Bill $bill): JsonResponse
    {
        $printer = $this->settings->printer();
        $company = $this->settings->company();
        $bill->loadMissing(['items', 'user']);

        $dateFormat = $company->date_format ?: 'Y-m-d';
        $currency = $company->currency_symbol ?: 'Rs.';

        $contact = collect([$company->phone, $company->email])->filter()->implode(' | ');

        $ageSex = collect([
            $bill->patient_age !== null ? $bill->patient_age.' yrs' : null,
            $bill->patient_sex,
        ])->filter()->implode(' / ');

        $discountLabel = 'Discount:';

        if ((float) $bill->discount_amount > 0 && $bill->discount_type === 'percent') {
            $discountValue = rtrim(rtrim(number_format((float) $bill->discount_value, 2), '0'), '.');
            $discountLabel = 'Discount ('.$discountValue.'%):';
        }

        return response()->json([
            'paper_width' => (int) ($printer->paper_width ?: 80),
            'bill_target' => $printer->bill_target ?: 'thermal',
            'connection_type' => $printer->connection_type ?: 'browser',
            'label_width_mm' => (int) ($printer->label_width_mm ?: 100),
            'label_media' => $printer->label_media ?: 'continuous',
            'currency' => $currency,
            'company' => [
                'name' => (string) $company->name,
                'logo_url' => $company->logo_path ? route('company.logo') : null,
                'header' => (string) $company->receipt_header,
                'address' => (string) $company->address,
                'contact' => $contact,
                'pan_vat' => (string) $company->pan_vat,
                'website' => (string) $company->website,
                'footer' => $company->receipt_footer ?: 'Thank you for choosing our laboratory.',
            ],
            'bill' => [
                'invoice' => $bill->invoice_number,
                'date' => $bill->billed_at?->format($dateFormat.' H:i') ?? '',
                'patient' => (string) $bill->patient_name,
                'phone' => (string) $bill->patient_phone,
                'age_sex' => $ageSex,
                'address' => (string) $bill->patient_address,
                'operator' => $bill->user?->name ?? 'N/A',
                'voided' => $bill->isVoided(),
                'subtotal' => number_format((float) $bill->subtotal, 2),
                'discount_label' => $discountLabel,
                'discount' => number_format((float) $bill->discount_amount, 2),
                'grand_total' => number_format((float) $bill->grand_total, 2),
                'payment' => strtoupper((string) $bill->payment_method).' / '.strtoupper((string) $bill->payment_status),
                'billed_count' => $bill->items->where('is_billed', true)->count(),
                'performed_count' => $bill->items->where('performed', true)->count(),
                'verified_count' => $bill->items->where('verified', true)->count(),
            ],
            'items' => $bill->items->map(fn ($item): array => [
                'name' => $item->test_name,
                'code' => $item->test_code ?: 'LAB',
                'performed' => (bool) $item->performed,
                'verified' => (bool) $item->verified,
                'is_billed' => (bool) $item->is_billed,
                'price' => number_format((float) $item->unit_price, 2),
            ])->values()->all(),
            'printed_at' => now()->format($dateFormat.' H:i'),
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Print pre-rendered raster bytes (ESC/POS or TSPL) through the server.
     * Used when the selected bill printer is a Windows queue, LAN printer or
     * label printer, so the browser does not need to stay connected.
     */
    public function raster(Bill $bill, Request $request): JsonResponse
    {
        $bytes = $request->getContent();
        $protocol = strtolower(trim((string) $request->header('X-Print-Protocol', 'escpos')));

        abort_if($bytes === '', 422, 'The print job was empty.');
        abort_if(strlen($bytes) > 3_000_000, 422, 'The print job is too large.');
        abort_unless(in_array($protocol, ['escpos', 'tspl'], true), 422, 'Unsupported print protocol.');

        $printer = $this->settings->printer();
        $target = $protocol === 'tspl'
            ? $this->printer->labelPrinter($printer)
            : $printer;

        if (! $target) {
            abort(422, 'Choose a label printer in Configuration → Thermal Printer first.');
        }

        if ($protocol === 'tspl' && ($printer->bill_target ?: 'thermal') !== 'label') {
            abort(422, 'Bills are set to the thermal printer. Select the label printer in Configuration → Thermal Printer.');
        }

        if ($protocol === 'escpos' && $printer->connection_type === 'browser') {
            abort(422, 'This printer is set to Browser (BLE/USB). Keep it connected in the browser or choose an installed printer in Configuration.');
        }

        if ($protocol === 'escpos' && $printer->connection_type === 'windows' && trim((string) $printer->printer_name) === '') {
            abort(422, 'Choose the Windows printer queue in Configuration → Thermal Printer.');
        }

        if ($protocol === 'escpos' && $printer->connection_type === 'network' && trim((string) $printer->ip_address) === '') {
            abort(422, 'Enter the printer IP address in Configuration → Thermal Printer.');
        }

        if ($protocol === 'escpos' && $printer->connection_type === 'serial' && trim((string) $printer->serial_port) === '') {
            abort(422, 'Enter the COM port in Configuration → Thermal Printer.');
        }

        $result = $this->printer->dispatch($bytes, $target);

        $this->audit->log(
            $result['ok'] ? 'bill.printed' : 'bill.print_failed',
            'printing',
            ($result['ok'] ? 'Receipt printed via ' : 'Print failed via ').$result['mode'].' for '.$bill->invoice_number,
            ['message' => $result['message'], 'protocol' => $protocol, 'bytes' => strlen($bytes)],
            $bill
        );

        return response()->json($result);
    }

    public function raw(Bill $bill): JsonResponse
    {
        $result = $this->printer->printBill($bill);

        $this->audit->log(
            $result['ok'] ? 'bill.printed' : 'bill.print_failed',
            'printing',
            ($result['ok'] ? 'Receipt printed via ' : 'Print failed via ').$result['mode'].' for '.$bill->invoice_number,
            ['message' => $result['message']],
            $bill
        );

        return response()->json($result + [
            'browser_url' => $this->printer->browserPrintUrl($bill),
        ]);
    }

    public function test(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $result = $this->printer->testPrint();

        $this->audit->log(
            $result['ok'] ? 'printer.test_printed' : 'printer.test_failed',
            'printing',
            'Test print '.($result['ok'] ? 'succeeded' : 'failed').' via '.$result['mode'],
            ['message' => $result['message']]
        );

        return response()->json($result);
    }

    public function bridge(): JsonResponse
    {
        return response()->json($this->printer->bridgeStatus());
    }

    /**
     * Print a label built by the label designer page (TSPL, ZPL or CPCL).
     */
    public function label(Request $request): JsonResponse
    {
        $data = $request->validate([
            'commands' => ['required', 'string', 'max:65535'],
            'mode' => ['required', 'in:windows,network'],
            'printer' => ['nullable', 'string', 'max:160'],
            'ip' => ['nullable', 'string', 'max:60'],
            'port' => ['nullable', 'integer', 'between:1,65535'],
        ]);

        $commands = $data['commands'];

        if (! str_ends_with($commands, "\r\n")) {
            $commands = rtrim($commands, "\r\n")."\r\n";
        }

        $result = $data['mode'] === 'network'
            ? $this->printer->sendToNetworkPrinter($commands, (string) ($data['ip'] ?? ''), (int) ($data['port'] ?? 9100))
            : $this->printer->sendToWindowsPrinter($commands, (string) ($data['printer'] ?? ''), 'Label');

        $this->audit->log(
            $result['ok'] ? 'label.printed' : 'label.print_failed',
            'printing',
            'Label '.($result['ok'] ? 'printed' : 'print failed').' via '.$result['mode'],
            ['message' => $result['message'], 'bytes' => strlen($commands)]
        );

        return response()->json($result);
    }

    public function printers(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'printers' => $this->printer->windowsPrinters(),
        ]);
    }

    protected function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Administrator access required.');
    }
}
