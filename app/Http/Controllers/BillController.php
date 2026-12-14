<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Services\AuditLogger;
use App\Services\Printing\PrinterService;
use App\Services\SettingsService;

class BillController extends Controller
{
    public function show(Bill $bill)
    {
        $bill->load(['items', 'user', 'voidedBy', 'payments']);

        return view('bills.show', [
            'bill' => $bill,
            'company' => app(SettingsService::class)->company(),
        ]);
    }

    public function receipt(Bill $bill, AuditLogger $audit, SettingsService $settings)
    {
        $bill->load(['items', 'user']);

        $audit->log('bill.receipt_viewed', 'billing', 'Receipt opened for '.$bill->invoice_number, [
            'invoice_number' => $bill->invoice_number,
            'autoprint' => request()->boolean('autoprint'),
        ], $bill);

        return view('bills.receipt', [
            'bill' => $bill,
            'company' => $settings->company(),
            'printer' => $settings->printer(),
            'autoprint' => request()->boolean('autoprint'),
        ]);
    }

    public function printStatus(Bill $bill, PrinterService $printer)
    {
        $bridge = $printer->bridgeStatus();

        return response()->json([
            'bridge_online' => $bridge['online'] ?? false,
            'printers' => $bridge['printers'] ?? [],
            'browser_url' => $printer->browserPrintUrl($bill),
        ]);
    }
}
