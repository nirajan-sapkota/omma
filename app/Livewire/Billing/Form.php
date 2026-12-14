<?php

namespace App\Livewire\Billing;

use App\Models\Patient;
use App\Models\Test;
use App\Models\TestCategory;
use App\Services\BillingService;
use App\Services\Printing\PrinterService;
use App\Services\SettingsService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('New Bill')]
class Form extends Component
{
    public string $patient_name = '';

    public string $patient_phone = '';

    public string $patient_address = '';

    public $patient_age = '';

    public string $patient_sex = '';

    public string $date = '';

    public string $testSearch = '';

    public $categoryId = '';

    /** @var array<int, int|string> */
    public array $performed = [];

    /** @var array<int, int|string> */
    public array $verified = [];

    public string $discount_type = 'none';

    public $discount_value = 0;

    public string $payment_method = 'cash';

    public string $payment_status = 'paid';

    public $paid_amount = 0;

    public string $payment_reference = '';

    public string $notes = '';

    public ?array $createdBill = null;

    public function mount(): void
    {
        $this->date = Carbon::today()->toDateString();
    }

    public function rules(): array
    {
        return [
            'patient_name' => ['required', 'string', 'max:160'],
            'patient_phone' => ['nullable', 'string', 'max:40'],
            'patient_address' => ['nullable', 'string', 'max:500'],
            'patient_age' => ['nullable', 'integer', 'min:0', 'max:130'],
            'patient_sex' => ['nullable', 'in:Male,Female,Other'],
            'date' => ['required', 'date'],
            'discount_type' => ['required', 'in:none,fixed,percent'],
            'discount_value' => ['numeric', 'min:0', 'max:1000000'],
            'payment_method' => ['required', 'in:cash,card,online,other'],
            'payment_status' => ['required', 'in:paid,unpaid,partial'],
            'paid_amount' => ['numeric', 'min:0', 'max:1000000'],
            'payment_reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'patient_name.required' => 'Patient name is required.',
            'patient_age.integer' => 'Age must be a whole number.',
            'date.required' => 'Bill date is required.',
        ];
    }

    #[Computed]
    public function tests()
    {
        return Test::query()
            ->active()
            ->with('category')
            ->when($this->testSearch !== '', function ($query) {
                $term = '%'.trim($this->testSearch).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $term));
                });
            })
            ->when($this->categoryId !== '', fn ($q) => $q->where('test_category_id', $this->categoryId))
            ->ordered()
            ->get();
    }

    #[Computed]
    public function categories()
    {
        return TestCategory::query()->active()->orderBy('sort_order')->orderBy('name')->get();
    }

    #[Computed]
    public function selectedIds(): array
    {
        return array_values(array_unique(array_map('intval', array_merge($this->performed, $this->verified))));
    }

    #[Computed]
    public function selectedLines(): array
    {
        if ($this->selectedIds === []) {
            return [];
        }

        $rule = $this->billingRule();

        return Test::query()
            ->with('category')
            ->whereIn('id', $this->selectedIds)
            ->ordered()
            ->get()
            ->map(function (Test $test) use ($rule) {
                $isPerformed = in_array($test->id, array_map('intval', $this->performed), true);
                $isVerified = in_array($test->id, array_map('intval', $this->verified), true);
                $isBilled = match ($rule) {
                    'verified' => $isVerified,
                    'either' => $isPerformed || $isVerified,
                    default => $isPerformed,
                };

                return [
                    'id' => $test->id,
                    'name' => $test->name,
                    'code' => $test->code,
                    'category' => $test->category?->name,
                    'price' => (float) $test->price,
                    'performed' => $isPerformed,
                    'verified' => $isVerified,
                    'is_billed' => $isBilled,
                ];
            })
            ->all();
    }

    #[Computed]
    public function subtotal(): float
    {
        return round(collect($this->selectedLines)->where('is_billed', true)->sum('price'), 2);
    }

    #[Computed]
    public function discountAmount(): float
    {
        [, , $amount] = app(BillingService::class)->resolveDiscount(
            $this->discount_type,
            $this->discount_value,
            $this->subtotal
        );

        return $amount;
    }

    #[Computed]
    public function grandTotal(): float
    {
        return round(max(0, $this->subtotal - $this->discountAmount), 2);
    }

    #[Computed]
    public function billableCount(): int
    {
        return collect($this->selectedLines)->where('is_billed', true)->count();
    }

    #[Computed]
    public function performedCount(): int
    {
        return collect($this->selectedLines)->where('performed', true)->count();
    }

    #[Computed]
    public function verifiedCount(): int
    {
        return collect($this->selectedLines)->where('verified', true)->count();
    }

    public function billingRule(): string
    {
        return app(SettingsService::class)->company()->billing_rule ?: 'performed';
    }

    public function updatedDiscountType(): void
    {
        if ($this->discount_type === 'none') {
            $this->discount_value = 0;
        }
    }

    public function updatedDiscountValue(): void
    {
        if ($this->discount_type === 'percent' && (float) $this->discount_value > 100) {
            $this->discount_value = 100;
        }
    }

    public function togglePerformed(int $testId): void
    {
        $this->performed = in_array($testId, array_map('intval', $this->performed), true)
            ? array_values(array_filter($this->performed, fn ($id) => (int) $id !== $testId))
            : array_values(array_unique([...$this->performed, $testId]));
    }

    public function toggleVerified(int $testId): void
    {
        $this->verified = in_array($testId, array_map('intval', $this->verified), true)
            ? array_values(array_filter($this->verified, fn ($id) => (int) $id !== $testId))
            : array_values(array_unique([...$this->verified, $testId]));
    }

    public function removeTest(int $testId): void
    {
        $this->performed = array_values(array_filter($this->performed, fn ($id) => (int) $id !== $testId));
        $this->verified = array_values(array_filter($this->verified, fn ($id) => (int) $id !== $testId));
    }

    public function clearSelection(): void
    {
        $this->performed = [];
        $this->verified = [];
    }

    public function selectFirstFiltered(): void
    {
        $first = $this->tests->first();

        if ($first) {
            if (! in_array($first->id, array_map('intval', $this->performed), true)) {
                $this->performed = [...$this->performed, $first->id];
            }
            $this->testSearch = '';
        }
    }

    public function lookupPatient(): void
    {
        $phone = trim($this->patient_phone);

        if ($phone === '' || $this->patient_name !== '') {
            return;
        }

        $patient = Patient::query()->where('phone', $phone)->latest('id')->first();

        if ($patient) {
            $this->patient_name = $patient->name;
            $this->patient_address = $patient->address ?: '';
            $this->patient_age = $patient->age ?: '';
            $this->patient_sex = $patient->sex ?: '';
            $this->dispatch('notify', message: 'Existing patient details loaded.', type: 'info');
        }
    }

    public function save(BillingService $billing, PrinterService $printer, SettingsService $settings)
    {
        $this->validate();

        if ($this->selectedIds === []) {
            $this->addError('items', 'Select at least one test using the tick boxes.');

            return;
        }

        $activeCount = Test::query()->active()->whereIn('id', $this->selectedIds)->count();
        if ($activeCount !== count($this->selectedIds)) {
            $this->addError('items', 'One or more selected tests are no longer active. Refresh the list and try again.');

            return;
        }

        $items = collect($this->selectedIds)->map(fn (int $id) => [
            'test_id' => $id,
            'performed' => in_array($id, array_map('intval', $this->performed), true),
            'verified' => in_array($id, array_map('intval', $this->verified), true),
        ])->all();

        try {
            $bill = $billing->create([
                'patient_name' => trim($this->patient_name),
                'patient_phone' => trim($this->patient_phone) ?: null,
                'patient_address' => trim($this->patient_address) ?: null,
                'patient_age' => $this->patient_age === '' ? null : (int) $this->patient_age,
                'patient_sex' => $this->patient_sex ?: null,
                'date' => $this->date,
                'discount_type' => $this->discount_type,
                'discount_value' => $this->discount_value,
                'payment_method' => $this->payment_method,
                'payment_status' => $this->payment_status,
                'paid_amount' => $this->paid_amount,
                'payment_reference' => $this->payment_reference ?: null,
                'notes' => $this->notes ?: null,
                'items' => $items,
            ], auth()->user());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            return;
        }

        $printerSettings = $settings->printer();

        $this->createdBill = [
            'id' => $bill->id,
            'invoice' => $bill->invoice_number,
            'total' => (float) $bill->grand_total,
            'currency' => $settings->currencySymbol(),
            'auto_print' => (bool) $printerSettings->auto_print,
            'direct_print' => in_array($printerSettings->connection_type, ['windows', 'network', 'serial'], true),
            'print_url' => route('bills.print', $bill),
            'bytes_url' => route('bills.escpos', $bill),
            'data_url' => route('bills.receipt-data', $bill),
            'raster_url' => route('bills.print-raster', $bill),
            'log_url' => route('bills.print-log', $bill),
            'browser_url' => $printer->browserPrintUrl($bill),
            'view_url' => route('bills.show', $bill),
        ];

        $this->reset(['patient_name', 'patient_phone', 'patient_address', 'patient_age', 'patient_sex', 'performed', 'verified', 'discount_type', 'discount_value', 'notes', 'paid_amount', 'payment_reference']);
        $this->date = Carbon::today()->toDateString();
        $this->dispatch('focus-patient');
    }

    public function startNew(): void
    {
        $this->createdBill = null;
        $this->date = Carbon::today()->toDateString();
        $this->dispatch('focus-patient');
    }

    public function render()
    {
        return view('livewire.billing.form', [
            'company' => app(SettingsService::class)->company(),
            'currency' => app(SettingsService::class)->currencySymbol(),
        ]);
    }
}
