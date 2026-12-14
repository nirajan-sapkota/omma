<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Bills & Transactions')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $paymentStatus = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    public int $perPage = 15;

    public ?int $voidingBillId = null;

    public string $void_reason = '';

    public function mount(): void
    {
        $this->dateFrom = Carbon::today()->subDays(30)->toDateString();
        $this->dateTo = Carbon::today()->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'paymentStatus', 'dateFrom', 'dateTo', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->paymentStatus = '';
        $this->dateFrom = Carbon::today()->subDays(30)->toDateString();
        $this->dateTo = Carbon::today()->toDateString();
        $this->resetPage();
    }

    public function openVoid(int $billId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->voidingBillId = $billId;
        $this->void_reason = '';
        $this->resetErrorBag();
    }

    public function closeVoid(): void
    {
        $this->voidingBillId = null;
        $this->void_reason = '';
    }

    public function voidBill(AuditLogger $audit): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->validate([
            'void_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'void_reason.required' => 'A cancellation reason is mandatory.',
            'void_reason.min' => 'Please write a clear reason (at least 5 characters).',
        ]);

        $bill = DB::transaction(function () use ($audit) {
            $bill = Bill::query()->lockForUpdate()->findOrFail($this->voidingBillId);

            if ($bill->isVoided()) {
                return $bill;
            }

            $bill->update([
                'status' => Bill::STATUS_VOIDED,
                'voided_at' => Carbon::now(),
                'voided_by' => auth()->id(),
                'void_reason' => $this->void_reason,
            ]);

            $audit->log('bill.voided', 'billing', 'Bill '.$bill->invoice_number.' cancelled: '.$this->void_reason, [
                'invoice_number' => $bill->invoice_number,
                'amount' => (float) $bill->grand_total,
                'reason' => $this->void_reason,
            ], $bill);

            return $bill;
        });

        $this->closeVoid();
        $this->dispatch('notify', message: 'Bill '.$bill->invoice_number.' has been cancelled.', type: 'success');
    }

    public function render()
    {
        $bills = Bill::query()
            ->with(['user', 'items'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('invoice_number', 'like', $term)
                        ->orWhere('patient_name', 'like', $term)
                        ->orWhere('patient_phone', 'like', $term);
                });
            })
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->paymentStatus !== '', fn ($q) => $q->where('payment_status', $this->paymentStatus))
            ->when($this->dateFrom !== '', fn ($q) => $q->where('billed_at', '>=', Carbon::parse($this->dateFrom)->startOfDay()))
            ->when($this->dateTo !== '', fn ($q) => $q->where('billed_at', '<=', Carbon::parse($this->dateTo)->endOfDay()))
            ->orderByDesc('billed_at')
            ->paginate($this->perPage);

        return view('livewire.bills.index', [
            'bills' => $bills,
            'voidingBill' => $this->voidingBillId ? Bill::find($this->voidingBillId) : null,
            'company' => app(\App\Services\SettingsService::class)->company(),
        ]);
    }
}
