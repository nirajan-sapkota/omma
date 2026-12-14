<?php

namespace App\Services\Printing;

use App\Models\Bill;
use App\Models\PrinterSetting;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class PrinterService
{
    public function __construct(
        protected SettingsService $settings,
        protected ReceiptService $receipts,
    ) {}

    /**
     * Send a bill to the configured printer. Returns a structured result so
     * the UI can explain failures and offer the browser print fallback.
     */
    public function printBill(Bill $bill, ?PrinterSetting $printer = null): array
    {
        $printer = $printer ?: $this->settings->printer();
        $bytes = $this->receipts->build($bill, $printer);

        return $this->dispatch($bytes, $printer);
    }

    public function testPrint(?PrinterSetting $printer = null): array
    {
        $printer = $printer ?: $this->settings->printer();
        $bytes = $this->receipts->buildTestPrint($printer);

        return $this->dispatch($bytes, $printer);
    }

    /**
     * ESC/POS bytes for a bill. Used by the browser thermal printer, which
     * streams the exact same receipt over Web Bluetooth or WebUSB.
     */
    public function receiptBytes(Bill $bill, ?PrinterSetting $printer = null): string
    {
        return $this->receipts->build($bill, $printer ?: $this->settings->printer());
    }

    public function testReceiptBytes(?PrinterSetting $printer = null): string
    {
        return $this->receipts->buildTestPrint($printer ?: $this->settings->printer());
    }

    /**
     * Build a printer profile for the saved label queue. Bills rendered for a
     * label printer are sent as TSPL raster commands to that Windows queue.
     */
    public function labelPrinter(PrinterSetting $printer): ?PrinterSetting
    {
        $name = trim((string) $printer->label_printer_name);

        if ($name === '') {
            return null;
        }

        return new PrinterSetting([
            'connection_type' => 'windows',
            'printer_name' => $name,
            'paper_width' => 100,
            'encoding' => 'CP437',
            'density' => (int) ($printer->density ?: 8),
        ]);
    }

    public function dispatch(string $bytes, PrinterSetting $printer): array
    {
        if ($printer->connection_type === 'browser') {
            return [
                'ok' => false,
                'mode' => 'browser',
                'message' => 'This printer is set to Browser (Bluetooth / USB). Print from the billing screen so the browser can send the job directly.',
            ];
        }

        if ($printer->connection_type === 'network') {
            $tcp = $this->sendTcp($bytes, (string) $printer->ip_address, (int) $printer->port);
            if ($tcp['ok']) {
                return $tcp;
            }

            $bridge = $this->sendViaBridge($bytes, $printer);
            if ($bridge['ok']) {
                return $bridge;
            }

            return [
                'ok' => false,
                'mode' => 'network',
                'message' => 'Network printer unreachable ('.$tcp['message'].'). '.$bridge['message'],
            ];
        }

        if (in_array($printer->connection_type, ['windows', 'usb', 'shared'], true) && $printer->printer_name) {
            $raw = $this->sendToWindowsPrinter($bytes, (string) $printer->printer_name);

            if ($raw['ok']) {
                return $raw;
            }

            $bridge = $this->sendViaBridge($bytes, $printer);

            return $bridge['ok'] ? $bridge : [
                'ok' => false,
                'mode' => 'windows',
                'message' => $raw['message'].' '.$bridge['message'],
            ];
        }

        return $this->sendViaBridge($bytes, $printer);
    }

    /**
     * Send raw printer commands (TSPL, ZPL, CPCL or ESC/POS) to an installed
     * Windows printer queue. Uses PowerShell so it still works on machines
     * where application control blocks unsigned helper executables.
     *
     * @return array{ok: bool, mode: string, message: string}
     */
    public function sendToWindowsPrinter(string $bytes, string $printerName, string $jobName = 'Label'): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return ['ok' => false, 'mode' => 'windows', 'message' => 'Windows printer queues are only available on Windows.'];
        }

        if (trim($printerName) === '') {
            return ['ok' => false, 'mode' => 'windows', 'message' => 'No Windows printer name configured.'];
        }

        if ($bytes === '') {
            return ['ok' => false, 'mode' => 'windows', 'message' => 'The print job is empty.'];
        }

        $script = base_path('tools/rawprint.ps1');

        if (! is_file($script)) {
            return ['ok' => false, 'mode' => 'windows', 'message' => 'Raw print helper tools/rawprint.ps1 is missing.'];
        }

        $temp = tempnam(sys_get_temp_dir(), 'label');

        if ($temp === false) {
            return ['ok' => false, 'mode' => 'windows', 'message' => 'Could not create a temporary print file.'];
        }

        try {
            if (file_put_contents($temp, $bytes) === false) {
                return ['ok' => false, 'mode' => 'windows', 'message' => 'Could not write the print job to disk.'];
            }

            $process = new Process([
                'powershell.exe',
                '-NoProfile',
                '-NonInteractive',
                '-ExecutionPolicy', 'Bypass',
                '-File', $script,
                '-Printer', $printerName,
                '-Path', $temp,
                '-Job', $jobName,
            ], null, $this->windowsEnvironment());

            $process->setTimeout(30);
            $process->run();

            $json = json_decode(trim($process->getOutput()), true);

            if (! is_array($json)) {
                $error = trim($process->getErrorOutput());

                return ['ok' => false, 'mode' => 'windows', 'message' => $error !== '' ? $error : 'The raw print helper returned no response.'];
            }

            return [
                'ok' => (bool) ($json['ok'] ?? false),
                'mode' => 'windows',
                'message' => (string) ($json['message'] ?? $json['error'] ?? 'Unknown print error.'),
            ];
        } catch (\Throwable $e) {
            Log::warning('Raw Windows print failed: '.$e->getMessage());

            return ['ok' => false, 'mode' => 'windows', 'message' => $e->getMessage()];
        } finally {
            @unlink($temp);
        }
    }

    /**
     * List the printer queues installed on this Windows machine.
     *
     * @return array<int, array{name: string, offline: bool}>
     */
    public function windowsPrinters(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [];
        }

        $script = base_path('tools/rawprint.ps1');

        if (! is_file($script)) {
            return [];
        }

        try {
            $process = new Process([
                'powershell.exe',
                '-NoProfile',
                '-NonInteractive',
                '-ExecutionPolicy', 'Bypass',
                '-File', $script,
                '-List',
            ], null, $this->windowsEnvironment());

            $process->setTimeout(15);
            $process->run();

            $json = json_decode(trim($process->getOutput()), true);
        } catch (\Throwable) {
            return [];
        }

        $printers = [];

        foreach ((array) ($json['printers'] ?? []) as $printer) {
            if (is_array($printer) && isset($printer['name']) && is_string($printer['name'])) {
                $printers[] = ['name' => $printer['name'], 'offline' => (bool) ($printer['offline'] ?? false)];
            } elseif (is_string($printer)) {
                $printers[] = ['name' => $printer, 'offline' => false];
            }
        }

        return $printers;
    }

    /**
     * Send raw printer commands to a network printer over TCP (usually 9100).
     *
     * @return array{ok: bool, mode: string, message: string}
     */
    public function sendToNetworkPrinter(string $bytes, string $host, int $port = 9100): array
    {
        $host = trim($host);

        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            return ['ok' => false, 'mode' => 'tcp', 'message' => 'Enter the printer IPv4 address, for example 192.168.1.50.'];
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
            return ['ok' => false, 'mode' => 'tcp', 'message' => 'Only private or local network addresses are allowed.'];
        }

        return $this->sendTcp($bytes, $host, $port);
    }

    /**
     * Build an environment for Windows helper processes.
     *
     * `php artisan serve` starts its PHP child with an almost empty
     * environment on Windows, which makes PowerShell fail to initialise.
     * Fill in the essentials that CreateProcess and .NET expect.
     *
     * @return array<string, string>
     */
    protected function windowsEnvironment(): array
    {
        $temp = sys_get_temp_dir();

        $defaults = [
            'SystemRoot' => 'C:\\Windows',
            'windir' => 'C:\\Windows',
            'ComSpec' => 'C:\\Windows\\System32\\cmd.exe',
            'PATHEXT' => '.COM;.EXE;.BAT;.CMD',
            'PATH' => 'C:\\Windows\\System32;C:\\Windows;C:\\Windows\\System32\\Wbem;C:\\Windows\\System32\\WindowsPowerShell\\v1.0',
            'TEMP' => $temp,
            'TMP' => $temp,
            'PSModulePath' => 'C:\\Windows\\system32\\WindowsPowerShell\\v1.0\\Modules',
        ];

        $environment = [];

        foreach ($defaults as $key => $fallback) {
            $current = getenv($key);
            $environment[$key] = is_string($current) && $current !== '' ? $current : $fallback;
        }

        return $environment;
    }

    protected function sendTcp(string $bytes, string $host, int $port): array
    {
        if ($host === '') {
            return ['ok' => false, 'mode' => 'tcp', 'message' => 'No network printer IP configured.'];
        }

        $socket = @fsockopen($host, $port, $errno, $errstr, 3);

        if (! $socket) {
            return ['ok' => false, 'mode' => 'tcp', 'message' => trim($errstr ?: 'Connection failed')];
        }

        stream_set_timeout($socket, 5);
        $written = @fwrite($socket, $bytes);
        fclose($socket);

        if ($written === false) {
            return ['ok' => false, 'mode' => 'tcp', 'message' => 'Could not write to the printer socket.'];
        }

        return ['ok' => true, 'mode' => 'tcp', 'message' => 'Receipt sent to '.$host.':'.$port.'.'];
    }

    protected function sendViaBridge(string $bytes, PrinterSetting $printer): array
    {
        $url = rtrim((string) config('printing.bridge_url'), '/');

        try {
            $response = Http::withBody($bytes, 'application/octet-stream')
                ->withHeaders([
                    'X-Connection' => $printer->connection_type,
                    'X-Printer' => $printer->printer_name ?: '',
                    'X-Ip' => $printer->ip_address ?: '',
                    'X-Port' => (string) ($printer->port ?: 9100),
                    'X-Serial' => $printer->serial_port ?: '',
                    'X-Baud' => (string) ($printer->baud_rate ?: 9600),
                    'X-Job' => 'Laboratory POS',
                ])
                ->timeout((int) config('printing.bridge_timeout', 8))
                ->post($url.'/print');

            $json = $response->json();

            if ($response->successful() && ($json['ok'] ?? false)) {
                return ['ok' => true, 'mode' => 'bridge', 'message' => $json['message'] ?? 'Receipt sent to printer.'];
            }

            return [
                'ok' => false,
                'mode' => 'bridge',
                'message' => $json['error'] ?? 'Print bridge returned an error.',
            ];
        } catch (\Throwable $e) {
            Log::warning('Print bridge unavailable: '.$e->getMessage());

            return [
                'ok' => false,
                'mode' => 'bridge',
                'message' => 'Print bridge is not running. Start LaboratoryPOS.exe and try again, or use browser printing.',
            ];
        }
    }

    public function bridgeStatus(): array
    {
        $url = rtrim((string) config('printing.bridge_url'), '/');

        try {
            $response = Http::timeout(2)->get($url.'/health');
            if ($response->successful()) {
                return $response->json() + ['online' => true];
            }
        } catch (\Throwable) {
            // bridge offline
        }

        return ['online' => false, 'printers' => []];
    }

    public function browserPrintUrl(Bill $bill): string
    {
        return route('bills.receipt', ['bill' => $bill->invoice_number, 'autoprint' => 1]);
    }
}
