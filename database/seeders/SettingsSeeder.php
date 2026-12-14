<?php

namespace Database\Seeders;

use App\Models\CompanyDetail;
use App\Models\EmailSetting;
use App\Models\PrinterSetting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (! CompanyDetail::query()->exists()) {
            CompanyDetail::create([
                'name' => 'City Diagnostic Laboratory',
                'address' => "Kathmandu, Nepal\nNear Main Road",
                'phone' => '01-4123456',
                'email' => 'info@citylab.local',
                'pan_vat' => 'PAN 601234567',
                'website' => 'www.citylab.local',
                'receipt_header' => 'Accurate reports. Caring service.',
                'receipt_footer' => "Thank you for choosing City Diagnostic Laboratory.\nPlease keep this receipt for your records.",
                'currency' => 'NPR',
                'currency_symbol' => 'Rs.',
                'date_format' => 'Y-m-d',
                'timezone' => 'Asia/Kathmandu',
                'billing_rule' => 'performed',
            ]);
        }

        if (! PrinterSetting::query()->exists()) {
            PrinterSetting::create([
                'brand' => 'Generic',
                'model' => 'Generic ESC/POS (80mm)',
                'connection_type' => 'browser',
                'bill_target' => 'thermal',
                'paper_width' => 80,
                'label_width_mm' => 100,
                'label_media' => 'continuous',
                'encoding' => 'CP437',
                'density' => 8,
                'auto_print' => false,
                'open_drawer' => false,
                'print_logo' => false,
            ]);
        }

        if (! EmailSetting::query()->exists()) {
            EmailSetting::create([
                'enabled' => false,
                'send_on_logout' => true,
                'recipients' => ['admin@labpos.local'],
                'from_address' => 'no-reply@labpos.local',
                'from_name' => 'Laboratory POS',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
            ]);
        }
    }
}
