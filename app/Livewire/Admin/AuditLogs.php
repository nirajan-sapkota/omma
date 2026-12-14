<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Audit Logs')]
class AuditLogs extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $userId = '';

    #[Url]
    public string $action = '';

    #[Url]
    public string $module = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    public function mount(): void
    {
        $this->dateFrom = Carbon::today()->subDays(30)->toDateString();
        $this->dateTo = Carbon::today()->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'userId', 'action', 'module', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $logs = AuditLog::query()
            ->with('user')
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('description', 'like', $term)
                        ->orWhere('user_name', 'like', $term)
                        ->orWhere('action', 'like', $term);
                });
            })
            ->when($this->userId !== '', fn ($q) => $q->where('user_id', $this->userId))
            ->when($this->action !== '', fn ($q) => $q->where('action', $this->action))
            ->when($this->module !== '', fn ($q) => $q->where('module', $this->module))
            ->when($this->dateFrom !== '', fn ($q) => $q->where('created_at', '>=', Carbon::parse($this->dateFrom)->startOfDay()))
            ->when($this->dateTo !== '', fn ($q) => $q->where('created_at', '<=', Carbon::parse($this->dateTo)->endOfDay()))
            ->orderByDesc('created_at')
            ->paginate(25);

        return view('livewire.admin.audit-logs', [
            'logs' => $logs,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'modules' => AuditLog::query()->select('module')->distinct()->orderBy('module')->pluck('module'),
        ]);
    }
}
