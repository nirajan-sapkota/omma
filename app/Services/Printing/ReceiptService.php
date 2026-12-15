<?php

namespace App\Services\Printing;

use App\Models\Bill;
use App\Models\PrinterSetting;
use App\Services\SettingsService;

class ReceiptService
{
    public function __construct(protected SettingsService $settings) {}

    public function build(Bill $bill, ?PrinterSetting $printer = null): string
    {
        $printer = $printer ?: $this->settings->printer();
        $company = $this->settings->company();

        $esc = EscPosBuilder::forPaper((int) $printer->paper_width, $printer->encoding)
            ->initialize()
            // Same init sequence as the proven diagnostic slip: ESC @, cancel
            // Chinese mode (FS .), default line spacing (ESC 2). No density
            // command — the diagnostic raster/text paths don't send one.
            ->raw("\x1c\x2e\x1b\x32");

        if ($printer->print_logo && $company->logo_path) {
            $logo = storage_path('app/public/'.$company->logo_path);
            if (is_file($logo)) {
                $esc->align('center')->image($logo);
            }
        }

        $esc->align('center')
            ->bold()->size(2)->line(strtoupper($company->name))->size(1)->bold(false);

        if ($company->receipt_header) {
            foreach (preg_split('/\r\n|\r|\n/', $company->receipt_header) as $line) {
                if (trim($line) !== '') {
                    $esc->line(trim($line));
                }
            }
        }

        if ($company->address) {
            $esc->wrap($company->address);
        }

        $contact = collect([$company->phone, $company->email])->filter()->implode(' | ');
        if ($contact !== '') {
            $esc->line($contact);
        }

        if ($company->pan_vat) {
            $esc->line('PAN/VAT: '.$company->pan_vat);
        }

        if ($company->website) {
            $esc->line($company->website);
        }

        $esc->separator();

        if ($bill->isVoided()) {
            $esc->bold()->align('center')->line('*** VOID / CANCELLED ***')->bold(false)->align('left');
        }

        $dateFormat = $company->date_format ?: 'Y-m-d';
        $esc->leftRight('Invoice:', $bill->invoice_number)
            ->leftRight('Date:', $bill->billed_at->format($dateFormat.' H:i'))
            ->leftRight('Patient:', $bill->patient_name);

        if ($bill->patient_phone) {
            $esc->leftRight('Phone:', $bill->patient_phone);
        }

        $ageSex = collect([
            $bill->patient_age !== null ? $bill->patient_age.' yrs' : null,
            $bill->patient_sex,
        ])->filter()->implode(' / ');
        if ($ageSex !== '') {
            $esc->leftRight('Age/Sex:', $ageSex);
        }

        if ($bill->patient_address) {
            $esc->wrap('Address: '.$bill->patient_address);
        }

        $esc->leftRight('Operator:', $bill->user?->name ?? 'N/A');
        $esc->separator();

        foreach ($bill->items as $item) {
            $marker = $item->is_billed ? '' : ' (not billed)';
            $esc->bold()->line($item->test_name.$marker)->bold(false);
            $esc->line('  '.($item->test_code ?: 'LAB').' · Performed: '.($item->performed ? 'Yes' : 'No'));
            $esc->leftRight('', number_format((float) $item->unit_price, 2));
        }

        $esc->separator()
            ->leftRight('Subtotal:', number_format((float) $bill->subtotal, 2));

        if ((float) $bill->discount_amount > 0) {
            $discountLabel = $bill->discount_type === 'percent'
                ? 'Discount ('.rtrim(rtrim(number_format((float) $bill->discount_value, 2), '0'), '.').'%):'
                : 'Discount:';
            $esc->leftRight($discountLabel, '-'.number_format((float) $bill->discount_amount, 2));
        }

        $esc->separator()
            ->bold()->size(2)->leftRight($company->currency_symbol.' TOTAL:', number_format((float) $bill->grand_total, 2))->size(1)->bold(false)
            ->leftRight('Payment:', strtoupper((string) $bill->payment_method).' / '.strtoupper((string) $bill->payment_status))
            ->separator();

        $billableCount = $bill->items->where('is_billed', true)->count();
        $performedCount = $bill->items->where('performed', true)->count();

        $esc->leftRight('Tests billed:', (string) $billableCount)
            ->leftRight('Performed:', (string) $performedCount);

        $esc->feed(1)->align('center');

        if ($company->receipt_footer) {
            foreach (preg_split('/\r\n|\r|\n/', $company->receipt_footer) as $line) {
                if (trim($line) !== '') {
                    $esc->wrap(trim($line));
                }
            }
        }

        $esc->line('')
            ->line('Thank you. Get well soon!')
            ->line('Printed '.now()->format($dateFormat.' H:i'))
            ->feed(2);

        if ($printer->open_drawer) {
            $esc->openDrawer();
        }

        $esc->cut();

        return $esc->bytes();
    }

    public function buildTestPrint(?PrinterSetting $printer = null): string
    {
        $printer = $printer ?: $this->settings->printer();
        $company = $this->settings->company();

        $esc = EscPosBuilder::forPaper((int) $printer->paper_width, $printer->encoding)
            ->initialize()
            ->raw("\x1c\x2e\x1b\x32")
            ->align('center')
            ->bold()->size(2)->line($company->name)->size(1)->bold(false)
            ->line('THERMAL PRINTER TEST')
            ->separator()
            ->align('left')
            ->leftRight('Paper width:', $printer->paper_width.'mm')
            ->leftRight('Encoding:', $printer->encoding)
            ->leftRight('Profile:', $printer->brand.' / '.$printer->model)
            ->leftRight('Date:', now()->format('Y-m-d H:i:s'))
            ->separator()
            ->line('ABCDEFGHIJKLMNOPQRSTUVWXYZ')
            ->line('abcdefghijklmnopqrstuvwxyz')
            ->line('0123456789 Rs. 1,250.00')
            ->separator()
            ->align('center')
            ->line('If you can read this, printing works.')
            ->feed(3)
            ->cut();

        return $esc->bytes();
    }
}
