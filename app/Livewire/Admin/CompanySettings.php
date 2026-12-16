<?php

namespace App\Livewire\Admin;

use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Company & Receipt Settings')]
class CompanySettings extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $address = '';

    public string $phone = '';

    public string $email = '';

    public string $pan_vat = '';

    public string $website = '';

    public string $receipt_header = '';

    public string $receipt_footer = '';

    public string $currency = 'NPR';

    public string $currency_symbol = 'Rs.';

    public string $date_format = 'Y-m-d';

    public string $timezone = 'Asia/Kathmandu';

    public string $billing_rule = 'performed';

    public $logo = null;

    public bool $removeLogo = false;

    public string $logoPath = '';

    public $favicon = null;

    public bool $removeFavicon = false;

    public string $faviconPath = '';

    public function mount(SettingsService $settings): void
    {
        $company = $settings->company();

        $this->name = $company->name;
        $this->address = (string) $company->address;
        $this->phone = (string) $company->phone;
        $this->email = (string) $company->email;
        $this->pan_vat = (string) $company->pan_vat;
        $this->website = (string) $company->website;
        $this->receipt_header = (string) $company->receipt_header;
        $this->receipt_footer = (string) $company->receipt_footer;
        $this->currency = $company->currency ?: 'NPR';
        $this->currency_symbol = $company->currency_symbol ?: 'Rs.';
        $this->date_format = $company->date_format ?: 'Y-m-d';
        $this->timezone = $company->timezone ?: 'Asia/Kathmandu';
        $this->billing_rule = $company->billing_rule ?: 'performed';
        $this->logoPath = (string) $company->logo_path;
        $this->faviconPath = (string) $company->favicon_path;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:120'],
            'pan_vat' => ['nullable', 'string', 'max:60'],
            'website' => ['nullable', 'string', 'max:120'],
            'receipt_header' => ['nullable', 'string', 'max:1000'],
            'receipt_footer' => ['nullable', 'string', 'max:1000'],
            'currency' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'date_format' => ['required', 'string', 'max:30'],
            'timezone' => ['required', 'timezone'],
            'billing_rule' => ['required', 'in:performed,verified,either'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,ico,svg,webp', 'max:1024'],
        ];
    }

    public function save(AuditLogger $audit, SettingsService $settings): void
    {
        $this->validate();
        $company = $settings->company();

        $before = $company->only([
            'name', 'address', 'phone', 'email', 'pan_vat', 'website',
            'receipt_header', 'receipt_footer', 'currency', 'currency_symbol',
            'date_format', 'timezone', 'billing_rule',
        ]);

        $data = [
            'name' => $this->name,
            'address' => $this->address ?: null,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'pan_vat' => $this->pan_vat ?: null,
            'website' => $this->website ?: null,
            'receipt_header' => $this->receipt_header ?: null,
            'receipt_footer' => $this->receipt_footer ?: null,
            'currency' => $this->currency,
            'currency_symbol' => $this->currency_symbol,
            'date_format' => $this->date_format,
            'timezone' => $this->timezone,
            'billing_rule' => $this->billing_rule,
        ];

        if ($this->logo) {
            $newPath = $this->logo->store('branding', 'public');
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }
            $data['logo_path'] = $newPath;
            $this->logoPath = $newPath;
            $this->logo = null;
        } elseif ($this->removeLogo && $company->logo_path) {
            Storage::disk('public')->delete($company->logo_path);
            $data['logo_path'] = null;
            $this->logoPath = '';
            $this->removeLogo = false;
        }

        if ($this->favicon) {
            $newFaviconPath = $this->favicon->store('branding', 'public');
            if ($company->favicon_path) {
                Storage::disk('public')->delete($company->favicon_path);
            }
            $data['favicon_path'] = $newFaviconPath;
            $this->faviconPath = $newFaviconPath;
            $this->favicon = null;
        } elseif ($this->removeFavicon && $company->favicon_path) {
            Storage::disk('public')->delete($company->favicon_path);
            $data['favicon_path'] = null;
            $this->faviconPath = '';
            $this->removeFavicon = false;
        }

        $company->update($data);
        $settings->forget();

        $changed = [];
        foreach ($before as $key => $value) {
            if ((string) $value !== (string) ($data[$key] ?? null)) {
                $changed[$key] = ['from' => $value, 'to' => $data[$key] ?? null];
            }
        }

        $audit->log('company.updated', 'settings', 'Company & receipt settings updated', $changed, $company);

        $this->dispatch('notify', message: 'Company settings saved.', type: 'success');
    }

    public function removeLogoNow(): void
    {
        $this->removeLogo = true;
        $this->logo = null;
    }

    public function removeFaviconNow(): void
    {
        $this->removeFavicon = true;
        $this->favicon = null;
    }

    public function render(SettingsService $settings)
    {
        return view('livewire.admin.company-settings', [
            'timezones' => \DateTimeZone::listIdentifiers(),
            'currencies' => [
                'NPR' => 'Nepalese Rupee (NPR)',
                'INR' => 'Indian Rupee (INR)',
                'USD' => 'US Dollar (USD)',
                'EUR' => 'Euro (EUR)',
                'GBP' => 'British Pound (GBP)',
                'AED' => 'UAE Dirham (AED)',
                'PKR' => 'Pakistani Rupee (PKR)',
                'BDT' => 'Bangladeshi Taka (BDT)',
                'LKR' => 'Sri Lankan Rupee (LKR)',
            ],
            'dateFormats' => [
                'Y-m-d' => '2026-12-31 (Y-m-d)',
                'd/m/Y' => '31/12/2026 (d/m/Y)',
                'm/d/Y' => '12/31/2026 (m/d/Y)',
                'd-m-Y' => '31-12-2026 (d-m-Y)',
                'd M Y' => '31 Dec 2026 (d M Y)',
                'D, d M Y' => 'Thu, 31 Dec 2026',
            ],
            'company' => $settings->company(),
        ]);
    }
}
