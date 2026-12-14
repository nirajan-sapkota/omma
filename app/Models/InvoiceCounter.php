<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceCounter extends Model
{
    protected $primaryKey = 'invoice_date';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'invoice_date',
        'last_number',
    ];

    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
        ];
    }
}
