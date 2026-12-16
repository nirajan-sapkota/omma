<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrinterSetting extends Model
{
    protected $fillable = [
        'brand',
        'model',
        'connection_type',
        'bill_target',
        'printer_name',
        'label_printer_name',
        'label_width_mm',
        'label_media',
        'ip_address',
        'port',
        'serial_port',
        'baud_rate',
        'paper_width',
        'encoding',
        'density',
        'auto_print',
        'open_drawer',
        'print_logo',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'baud_rate' => 'integer',
            'paper_width' => 'integer',
            'label_width_mm' => 'integer',
            'density' => 'integer',
            'auto_print' => 'boolean',
            'open_drawer' => 'boolean',
            'print_logo' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'brand' => 'Generic',
            'model' => 'Generic ESC/POS',
            'connection_type' => 'browser',
            'bill_target' => 'thermal',
            'paper_width' => 80,
            'label_width_mm' => 100,
            'label_media' => 'continuous',
            'encoding' => 'CP437',
            'density' => 8,
            'auto_print' => true,
        ]);
    }
}
