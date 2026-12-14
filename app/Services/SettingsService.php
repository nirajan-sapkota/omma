<?php

namespace App\Services;

use App\Models\CompanyDetail;
use App\Models\EmailSetting;
use App\Models\PrinterSetting;
use Illuminate\Support\Facades\Schema;

class SettingsService
{
    protected static ?CompanyDetail $company = null;

    protected static ?PrinterSetting $printer = null;

    protected static ?EmailSetting $email = null;

    public function company(): CompanyDetail
    {
        if (static::$company === null) {
            try {
                static::$company = CompanyDetail::current();
            } catch (\Throwable) {
                static::$company = new CompanyDetail([
                    'name' => config('app.name', 'Laboratory POS'),
                    'currency' => 'NPR',
                    'currency_symbol' => 'Rs.',
                    'date_format' => 'Y-m-d',
                    'timezone' => config('app.timezone', 'Asia/Kathmandu'),
                ]);
            }
        }

        return static::$company;
    }

    public function printer(): PrinterSetting
    {
        if (static::$printer === null) {
            try {
                static::$printer = PrinterSetting::current();
            } catch (\Throwable) {
                static::$printer = new PrinterSetting;
            }
        }

        return static::$printer;
    }

    public function email(): EmailSetting
    {
        if (static::$email === null) {
            try {
                static::$email = EmailSetting::current();
            } catch (\Throwable) {
                static::$email = new EmailSetting;
            }
        }

        return static::$email;
    }

    public function forget(): void
    {
        static::$company = null;
        static::$printer = null;
        static::$email = null;
    }

    public function ready(): bool
    {
        try {
            return Schema::hasTable('company_details');
        } catch (\Throwable) {
            return false;
        }
    }

    public function applyRuntimeSettings(): void
    {
        if (! $this->ready()) {
            return;
        }

        $company = $this->company();
        if ($company->timezone) {
            config(['app.timezone' => $company->timezone]);
            date_default_timezone_set($company->timezone);
        }

        if ($company->date_format) {
            config(['app.display_date_format' => $company->date_format]);
        }
    }

    public function money(float|int|string $amount): string
    {
        $company = $this->company();

        return $company->currency_symbol.' '.number_format((float) $amount, 2);
    }

    public function currencySymbol(): string
    {
        return $this->company()->currency_symbol ?: 'Rs.';
    }
}
