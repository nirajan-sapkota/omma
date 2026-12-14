<?php

namespace App\Services;

use App\Models\InvoiceCounter;
use Illuminate\Support\Carbon;

class InvoiceNumberService
{
    /**
     * Generate the next sequential invoice number for a given day.
     * Must be called inside the same database transaction that saves the bill.
     */
    public function next(Carbon $date): string
    {
        $key = $date->toDateString();

        $counter = InvoiceCounter::query()->lockForUpdate()->find($key);

        if (! $counter) {
            try {
                $counter = InvoiceCounter::create([
                    'invoice_date' => $key,
                    'last_number' => 0,
                ]);
                $counter = InvoiceCounter::query()->lockForUpdate()->find($key);
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                $counter = InvoiceCounter::query()->lockForUpdate()->findOrFail($key);
            }
        }

        $counter->last_number++;
        $counter->save();

        return sprintf('INV-%s-%04d', $date->format('Ymd'), $counter->last_number);
    }
}
