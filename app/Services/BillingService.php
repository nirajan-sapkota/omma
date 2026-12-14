<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Test;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(
        protected InvoiceNumberService $invoices,
        protected AuditLogger $audit,
        protected SettingsService $settings,
    ) {}

    /**
     * Create a bill. All prices are loaded from the database and snapshotted
     * into bill_items so later price changes never alter historical bills.
     *
     * @throws ValidationException
     */
    public function create(array $data, User $user): Bill
    {
        $lock = Cache::lock('billing:user:'.$user->id, 60);

        if (! $lock->block(10)) {
            throw ValidationException::withMessages([
                'billing' => 'Another billing operation is still being saved. Please try again.',
            ]);
        }

        try {
            return DB::transaction(function () use ($data, $user) {
                $billedAt = $this->resolveBilledAt($data['date'] ?? null, $user);

                $rows = collect($data['items'] ?? [])
                    ->filter(fn ($row) => ! empty($row['test_id']))
                    ->groupBy('test_id')
                    ->map(function ($group) {
                        return [
                            'test_id' => (int) $group->first()['test_id'],
                            'performed' => $group->contains(fn ($r) => filter_var($r['performed'] ?? false, FILTER_VALIDATE_BOOL)),
                            'verified' => $group->contains(fn ($r) => filter_var($r['verified'] ?? false, FILTER_VALIDATE_BOOL)),
                        ];
                    })
                    ->values();

                if ($rows->isEmpty()) {
                    throw ValidationException::withMessages([
                        'items' => 'Select at least one test before generating the bill.',
                    ]);
                }

                $tests = Test::query()->whereIn('id', $rows->pluck('test_id'))->get()->keyBy('id');
                $rule = $this->settings->company()->billing_rule ?: 'performed';

                $prepared = [];
                $sort = 0;
                foreach ($rows as $row) {
                    $test = $tests->get($row['test_id']);
                    if (! $test) {
                        continue;
                    }

                    $isBilled = match ($rule) {
                        'verified' => $row['verified'],
                        'either' => $row['performed'] || $row['verified'],
                        default => $row['performed'],
                    };

                    $prepared[] = [
                        'test' => $test,
                        'performed' => $row['performed'],
                        'verified' => $row['verified'],
                        'is_billed' => $isBilled,
                        'unit_price' => round((float) $test->price, 2),
                        'sort_order' => $sort++,
                    ];
                }

                $billable = array_filter($prepared, fn ($row) => $row['is_billed']);
                if (count($billable) === 0) {
                    throw ValidationException::withMessages([
                        'items' => 'None of the selected tests are marked for billing (performed).',
                    ]);
                }

                $subtotal = round(array_sum(array_map(fn ($row) => $row['unit_price'], $billable)), 2);
                [$discountType, $discountValue, $discountAmount] = $this->resolveDiscount(
                    $data['discount_type'] ?? 'none',
                    $data['discount_value'] ?? 0,
                    $subtotal
                );

                $grandTotal = round(max(0, $subtotal - $discountAmount), 2);

                $paymentStatus = in_array($data['payment_status'] ?? 'paid', ['paid', 'unpaid', 'partial'], true)
                    ? $data['payment_status']
                    : 'paid';

                $patient = $this->resolvePatient($data);
                $invoiceNumber = $this->invoices->next($billedAt);

                $bill = Bill::create([
                    'invoice_number' => $invoiceNumber,
                    'patient_id' => $patient->id,
                    'user_id' => $user->id,
                    'patient_name' => $data['patient_name'],
                    'patient_phone' => $data['patient_phone'] ?? null,
                    'patient_address' => $data['patient_address'] ?? null,
                    'patient_age' => $data['patient_age'] ?? null,
                    'patient_sex' => $data['patient_sex'] ?? null,
                    'subtotal' => $subtotal,
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'discount_amount' => $discountAmount,
                    'grand_total' => $grandTotal,
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'payment_status' => $paymentStatus,
                    'status' => Bill::STATUS_COMPLETED,
                    'notes' => $data['notes'] ?? null,
                    'billed_at' => $billedAt,
                ]);

                $bill->items()->createMany(array_map(fn ($row) => [
                    'test_id' => $row['test']->id,
                    'test_name' => $row['test']->name,
                    'test_code' => $row['test']->code,
                    'category' => $row['test']->category?->name,
                    'unit_price' => $row['unit_price'],
                    'performed' => $row['performed'],
                    'verified' => $row['verified'],
                    'is_billed' => $row['is_billed'],
                    'line_total' => $row['is_billed'] ? $row['unit_price'] : 0,
                    'sort_order' => $row['sort_order'],
                ], $prepared));

                if ($paymentStatus === Bill::PAYMENT_PAID) {
                    $paidAmount = $grandTotal;
                } elseif ($paymentStatus === Bill::PAYMENT_PARTIAL) {
                    $paidAmount = round(min($grandTotal, max(0, (float) ($data['paid_amount'] ?? 0))), 2);
                } else {
                    $paidAmount = 0;
                }

                if ($paidAmount > 0) {
                    Payment::create([
                        'bill_id' => $bill->id,
                        'amount' => $paidAmount,
                        'method' => $bill->payment_method,
                        'reference' => $data['payment_reference'] ?? null,
                        'received_by' => $user->id,
                        'paid_at' => $billedAt,
                    ]);
                }

                $this->audit->log('bill.created', 'billing', 'Bill '.$bill->invoice_number.' generated for '.$bill->patient_name, [
                    'invoice_number' => $bill->invoice_number,
                    'subtotal' => $subtotal,
                    'discount' => $discountAmount,
                    'grand_total' => $grandTotal,
                    'tests' => count($prepared),
                ], $bill);

                return $bill->load(['items', 'patient', 'user']);
            });
        } finally {
            $lock->release();
        }
    }

    protected function resolveBilledAt(?string $date, User $user): Carbon
    {
        $now = Carbon::now();

        if (! $user->isAdmin() || blank($date)) {
            return $now;
        }

        try {
            $chosen = Carbon::parse($date, config('app.timezone'));
        } catch (\Throwable) {
            return $now;
        }

        // Keep the current time but honor the administrator's chosen date.
        return $chosen->setTime($now->hour, $now->minute, $now->second);
    }

    protected function resolvePatient(array $data): Patient
    {
        $query = Patient::query()->where('name', $data['patient_name']);

        if (! empty($data['patient_phone'])) {
            $query->where('phone', $data['patient_phone']);
        } else {
            $query->whereNull('phone');
        }

        $patient = $query->first();

        if (! $patient) {
            $patient = Patient::create([
                'name' => $data['patient_name'],
                'phone' => $data['patient_phone'] ?? null,
                'address' => $data['patient_address'] ?? null,
                'age' => $data['patient_age'] ?? null,
                'sex' => $data['patient_sex'] ?? null,
            ]);
        } else {
            $patient->fill(array_filter([
                'address' => $data['patient_address'] ?? null,
                'age' => $data['patient_age'] ?? null,
                'sex' => $data['patient_sex'] ?? null,
            ], fn ($value) => $value !== null && $value !== ''))->save();
        }

        return $patient;
    }

    /**
     * @return array{0: string, 1: float, 2: float}
     */
    public function resolveDiscount(string $type, mixed $value, float $subtotal): array
    {
        $type = in_array($type, ['none', 'fixed', 'percent'], true) ? $type : 'none';
        $value = round(max(0, (float) $value), 2);

        if ($type === 'none' || $value <= 0) {
            return ['none', 0, 0];
        }

        if ($type === 'percent') {
            $value = min(100, $value);
            $amount = round($subtotal * ($value / 100), 2);
        } else {
            $amount = round(min($subtotal, $value), 2);
        }

        return [$type, $value, $amount];
    }
}
