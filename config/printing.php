<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Local thermal printing bridge
    |--------------------------------------------------------------------------
    |
    | The desktop launcher starts PrintBridge.exe on the local machine. The
    | bridge forwards raw ESC/POS jobs to a Windows printer, serial port or
    | network printer. When the bridge is unavailable the application falls
    | back to browser printing.
    |
    */

    'bridge_url' => env('PRINT_BRIDGE_URL', 'http://127.0.0.1:9101'),

    'bridge_timeout' => (int) env('PRINT_BRIDGE_TIMEOUT', 8),

    'raw_printer_path' => base_path('tools/RawPrinter.exe'),

];
