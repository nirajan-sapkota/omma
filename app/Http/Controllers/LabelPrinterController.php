<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;
use Illuminate\Contracts\View\View;

class LabelPrinterController extends Controller
{
    /**
     * Show the label designer / printer page.
     */
    public function __invoke(SettingsService $settings): View
    {
        $printer = $settings->printer();

        return view('label-printer', [
            'defaultPrinter' => $printer->printer_name ?: 'LABEL',
        ]);
    }
}
