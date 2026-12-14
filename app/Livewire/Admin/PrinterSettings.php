<?php

namespace App\Livewire\Admin;

use App\Models\PrinterSetting;
use App\Services\AuditLogger;
use App\Services\Printing\PrinterService;
use App\Services\SettingsService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Thermal Printer')]
class PrinterSettings extends Component
{
    public string $brand = 'Generic';

    public string $model = 'Generic ESC/POS (80mm)';

    public string $connection_type = 'browser';

    public string $bill_target = 'thermal';

    public string $printer_name = '';

    public string $label_printer_name = '';

    public string $label_width_mm = '100';

    public string $label_media = 'continuous';

    public string $ip_address = '';

    public string $port = '9100';

    public string $serial_port = '';

    public string $baud_rate = '9600';

    public string $paper_width = '80';

    public string $encoding = 'CP437';

    public string $density = '8';

    public bool $auto_print = false;

    public bool $open_drawer = false;

    public bool $print_logo = false;

    public string $notes = '';

    public array $bridgePrinters = [];

    public bool $bridgeOnline = false;

    public string $testMessage = '';

    public bool $testOk = false;

    public function mount(SettingsService $settings): void
    {
        $printer = $settings->printer();

        $this->brand = $printer->brand ?: 'Generic';
        $this->model = $printer->model ?: 'Generic ESC/POS (80mm)';
        $this->connection_type = $printer->connection_type ?: 'browser';
        $this->bill_target = $printer->bill_target ?: 'thermal';
        $this->printer_name = (string) $printer->printer_name;
        $this->label_printer_name = (string) $printer->label_printer_name;
        $this->label_width_mm = (string) ($printer->label_width_mm ?: 100);
        $this->label_media = $printer->label_media ?: 'continuous';
        $this->ip_address = (string) $printer->ip_address;
        $this->port = (string) ($printer->port ?: 9100);
        $this->serial_port = (string) $printer->serial_port;
        $this->baud_rate = (string) ($printer->baud_rate ?: 9600);
        $this->paper_width = (string) ($printer->paper_width ?: 80);
        $this->encoding = $printer->encoding ?: 'CP437';
        $this->density = (string) ($printer->density ?? 8);
        $this->auto_print = (bool) $printer->auto_print;
        $this->open_drawer = (bool) $printer->open_drawer;
        $this->print_logo = (bool) $printer->print_logo;
        $this->notes = (string) $printer->notes;
    }

    protected function rules(): array
    {
        return [
            'brand' => ['required', 'string', 'max:40'],
            'model' => ['required', 'string', 'max:80'],
            'connection_type' => ['required', 'in:windows,network,serial,browser'],
            'bill_target' => ['required', 'in:thermal,label'],
            'printer_name' => ['nullable', 'string', 'max:160'],
            'label_printer_name' => ['nullable', 'required_if:bill_target,label', 'string', 'max:160'],
            'label_width_mm' => ['required_if:bill_target,label', 'integer', 'min:40', 'max:110'],
            'label_media' => ['required_if:bill_target,label', 'in:continuous,gap'],
            'ip_address' => ['nullable', 'required_if:connection_type,network', 'string', 'max:60'],
            'port' => ['nullable', 'required_if:connection_type,network', 'integer', 'min:1', 'max:65535'],
            'serial_port' => ['nullable', 'required_if:connection_type,serial', 'string', 'max:20'],
            'baud_rate' => ['required', 'integer', 'in:9600,19200,38400,57600,115200'],
            'paper_width' => ['required', 'integer', 'in:58,80'],
            'encoding' => ['required', 'in:CP437,CP850,CP1252,UTF-8'],
            'density' => ['required', 'integer', 'min:0', 'max:15'],
            'auto_print' => ['boolean'],
            'open_drawer' => ['boolean'],
            'print_logo' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function save(AuditLogger $audit, SettingsService $settings): void
    {
        $this->validate();

        $data = [
            'brand' => $this->brand,
            'model' => $this->model,
            'connection_type' => $this->connection_type,
            'bill_target' => $this->bill_target,
            'printer_name' => $this->printer_name ?: null,
            'label_printer_name' => $this->label_printer_name ?: null,
            'label_width_mm' => (int) ($this->label_width_mm ?: 100),
            'label_media' => $this->label_media,
            'ip_address' => $this->ip_address ?: null,
            'port' => (int) ($this->port ?: 9100),
            'serial_port' => $this->serial_port ?: null,
            'baud_rate' => (int) $this->baud_rate,
            'paper_width' => (int) $this->paper_width,
            'encoding' => $this->encoding,
            'density' => (int) $this->density,
            'auto_print' => $this->auto_print,
            'open_drawer' => $this->open_drawer,
            'print_logo' => $this->print_logo,
            'notes' => $this->notes ?: null,
        ];

        $printer = $settings->printer();
        $printer->update($data);
        $settings->forget();

        $audit->log('printer.updated', 'settings', 'Thermal printer configuration updated', $data, $printer);

        $this->dispatch('notify', message: 'Printer settings saved.', type: 'success');
    }

    public function checkBridge(PrinterService $service): void
    {
        $status = $service->bridgeStatus();
        $this->bridgeOnline = (bool) ($status['online'] ?? false);
        $this->bridgePrinters = collect($status['printers'] ?? [])
            ->map(fn ($printer): string => is_array($printer) ? (string) ($printer['name'] ?? '') : (string) $printer)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($this->bridgePrinters === []) {
            $this->bridgePrinters = array_column($service->windowsPrinters(), 'name');
        }
    }

    public function testPrint(PrinterService $service, AuditLogger $audit): void
    {
        $this->validate();

        if ($this->bill_target === 'label') {
            $name = trim($this->label_printer_name);

            if ($name === '') {
                $this->testOk = false;
                $this->testMessage = 'Choose the label printer queue first.';

                return;
            }

            $width = (int) ($this->label_width_mm ?: 100);
            $gap = $this->label_media === 'gap' ? 'GAP 2 mm,0 mm' : 'GAP 0 mm,0 mm';
            $commands = implode("\r\n", [
                "SIZE {$width} mm,40 mm",
                $gap,
                'DENSITY '.(int) ($this->density ?: 8),
                'SPEED 4',
                'DIRECTION 1',
                'CLS',
                'TEXT 20,20,"3",0,1,1,"LABORATORY POS"',
                'TEXT 20,60,"2",0,1,1,"Label printer test"',
                'TEXT 20,95,"1",0,1,1,"'.now()->format('Y-m-d H:i').'"',
                'PRINT 1,1',
                '',
            ]);

            $result = $service->sendToWindowsPrinter($commands, $name, 'Label test');

            $this->testOk = $result['ok'];
            $this->testMessage = $result['message'];

            $audit->log(
                $result['ok'] ? 'printer.test_printed' : 'printer.test_failed',
                'printing',
                'Label test print '.($result['ok'] ? 'succeeded' : 'failed').' via '.$name,
                ['message' => $result['message']]
            );

            return;
        }

        if ($this->connection_type === 'browser') {
            $this->testOk = false;
            $this->testMessage = 'Use the Browser thermal printer panel on this page to send a test receipt over USB or Bluetooth.';

            return;
        }

        $printer = new PrinterSetting([
            'brand' => $this->brand,
            'model' => $this->model,
            'connection_type' => $this->connection_type,
            'bill_target' => $this->bill_target,
            'printer_name' => $this->printer_name ?: null,
            'label_printer_name' => $this->label_printer_name ?: null,
            'label_width_mm' => (int) ($this->label_width_mm ?: 100),
            'label_media' => $this->label_media,
            'ip_address' => $this->ip_address ?: null,
            'port' => (int) ($this->port ?: 9100),
            'serial_port' => $this->serial_port ?: null,
            'baud_rate' => (int) $this->baud_rate,
            'paper_width' => (int) $this->paper_width,
            'encoding' => $this->encoding,
            'density' => (int) $this->density,
            'auto_print' => $this->auto_print,
            'open_drawer' => $this->open_drawer,
            'print_logo' => $this->print_logo,
        ]);

        $result = $service->testPrint($printer);

        $this->testOk = $result['ok'];
        $this->testMessage = $result['message'];

        $audit->log(
            $result['ok'] ? 'printer.test_printed' : 'printer.test_failed',
            'printing',
            'Test print '.($result['ok'] ? 'succeeded' : 'failed').' via '.$result['mode'],
            ['message' => $result['message']]
        );
    }

    public function render()
    {
        return view('livewire.admin.printer-settings', [
            'brands' => config('printers.brands'),
        ]);
    }
}
