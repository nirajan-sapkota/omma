<?php

namespace App\Livewire\Admin;

use App\Services\AuditLogger;
use App\Services\SettingsService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Thermal Printer')]
class PrinterSettings extends Component
{
    public string $paper_width = '80';

    public bool $auto_print = false;

    public function mount(SettingsService $settings): void
    {
        $printer = $settings->printer();

        $this->paper_width = (string) (((int) ($printer->paper_width ?: 80)) === 58 ? 58 : 80);
        $this->auto_print = (bool) $printer->auto_print;
    }

    protected function rules(): array
    {
        return [
            'paper_width' => ['required', 'integer', 'in:58,80'],
            'auto_print' => ['boolean'],
        ];
    }

    public function save(AuditLogger $audit, SettingsService $settings): void
    {
        $this->validate();

        // One printer kind only: an ESC/POS thermal receipt printer over USB
        // (browser WebUSB). Label, Windows, network and serial setups were
        // removed from this page in favour of the single USB connection.
        $data = [
            'paper_width' => (int) $this->paper_width,
            'auto_print' => $this->auto_print,
            'connection_type' => 'browser',
            'bill_target' => 'thermal',
        ];

        $printer = $settings->printer();
        $printer->update($data);
        $settings->forget();

        $audit->log('printer.updated', 'settings', 'USB thermal receipt printer settings updated', $data, $printer);

        $this->dispatch('notify', message: 'Printer settings saved.', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.printer-settings');
    }
}
