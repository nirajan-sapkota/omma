<?php

namespace App\Http\Controllers;

use App\Models\Bill;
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

    public function printStatus(Bill $bill, PrinterService $printer)
    {
        $bridge = $printer->bridgeStatus();

        return response()->json([
            'bridge_online' => $bridge['online'] ?? false,
            'printers' => $bridge['printers'] ?? [],
        ]);
    }
}
