<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyDetail extends Model
{
    protected $fillable = [
        'name',
        'logo_path',
        'favicon_path',
        'address',
        'phone',
        'email',
        'pan_vat',
        'website',
        'receipt_header',
        'receipt_footer',
        'currency',
        'currency_symbol',
        'date_format',
        'timezone',
        'billing_rule',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'name' => 'Laboratory POS',
            'currency' => 'NPR',
            'currency_symbol' => 'Rs.',
            'date_format' => 'Y-m-d',
            'timezone' => 'Asia/Kathmandu',
            'billing_rule' => 'performed',
            'receipt_footer' => 'Thank you for choosing our laboratory.',
        ]);
    }
}
