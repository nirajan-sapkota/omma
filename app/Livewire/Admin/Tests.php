<?php

namespace App\Livewire\Admin;

use App\Models\Test;
use App\Models\TestCategory;
use App\Services\AuditLogger;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Tests & Pricing')]
class Tests extends Component
{
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $activeFilter = 'all';

    public string $perPage = '25';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $price = '0';

    public string $test_category_id = '';

    public string $description = '';

    public bool $active = true;

    public string $sort_order = '0';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'categoryFilter', 'activeFilter', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->resetForm();
        $this->sort_order = (string) ((int) Test::query()->max('sort_order') + 1);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $test = Test::findOrFail($id);

        $this->editingId = $test->id;
        $this->name = $test->name;
        $this->code = $test->code ?: '';
        $this->price = (string) $test->price;
        $this->test_category_id = (string) ($test->test_category_id ?: '');
        $this->description = $test->description ?: '';
        $this->active = $test->active;
        $this->sort_order = (string) $test->sort_order;
        $this->showForm = true;
    }

    public function save(AuditLogger $audit): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['nullable', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'test_category_id' => ['nullable', 'exists:test_categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'active' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $data['code'] = filled($data['code']) ? strtoupper(trim($data['code'])) : null;
        $data['test_category_id'] = $data['test_category_id'] ?: null;
        $data['price'] = round((float) $data['price'], 2);

        $existingWithCode = Test::query()
            ->where('code', $data['code'])
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->exists();

        if ($data['code'] && $existingWithCode) {
            $this->addError('code', 'This test code is already in use.');

            return;
        }

        if ($this->editingId) {
            $test = Test::findOrFail($this->editingId);
            $oldPrice = (float) $test->price;
            $oldActive = $test->active;
            $test->update($data);

            $changes = [];
            if ($oldPrice !== (float) $test->price) {
                $changes['price'] = ['from' => $oldPrice, 'to' => (float) $test->price];
            }
            if ($oldActive !== $test->active) {
                $changes['active'] = ['from' => $oldActive, 'to' => $test->active];
            }

            $audit->log($oldPrice !== (float) $test->price ? 'test.price_changed' : 'test.updated', 'tests', 'Test "'.$test->name.'" updated', $changes, $test);
            $message = 'Test updated successfully.';
        } else {
            $test = Test::create($data);
            $audit->log('test.created', 'tests', 'Test "'.$test->name.'" created at '.$test->price, [
                'price' => (float) $test->price,
            ], $test);
            $message = 'Test created successfully.';
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', message: $message, type: 'success');
    }

    public function toggleActive(int $id, AuditLogger $audit): void
    {
        $test = Test::findOrFail($id);
        $test->update(['active' => ! $test->active]);

        $audit->log(
            $test->active ? 'test.activated' : 'test.deactivated',
            'tests',
            'Test "'.$test->name.'" '.($test->active ? 'activated' : 'deactivated'),
            [],
            $test
        );

        $this->dispatch('notify', message: 'Test '.($test->active ? 'activated' : 'deactivated').'.', type: 'success');
    }

    public function move(int $id, string $direction, AuditLogger $audit): void
    {
        $tests = Test::query()->ordered()->get();
        $index = $tests->search(fn (Test $test) => $test->id === $id);

        if ($index === false) {
            return;
        }

        $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($tests[$swapWith])) {
            return;
        }

        $current = $tests[$index];
        $other = $tests[$swapWith];

        $currentOrder = $current->sort_order;
        $current->update(['sort_order' => $other->sort_order]);
        $other->update(['sort_order' => $currentOrder]);

        $audit->log('test.reordered', 'tests', 'Test "'.$current->name.'" moved '.$direction, [], $current);
    }

    public function delete(int $id, AuditLogger $audit): void
    {
        $test = Test::withCount('billItems')->findOrFail($id);

        if ($test->bill_items_count > 0) {
            $this->addError('delete', 'This test is used on historical bills and cannot be deleted. Deactivate it instead.');

            return;
        }

        $name = $test->name;
        $test->delete();
        $audit->log('test.deleted', 'tests', 'Test "'.$name.'" deleted');
        $this->dispatch('notify', message: 'Test deleted.', type: 'success');
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'code', 'price', 'test_category_id', 'description', 'active', 'sort_order']);
        $this->price = '0';
        $this->active = true;
        $this->sort_order = '0';
        $this->resetErrorBag();
    }

    public function render()
    {
        $tests = Test::query()
            ->with('category')
            ->withCount('billItems')
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('test_category_id', $this->categoryFilter))
            ->when($this->activeFilter === 'active', fn ($q) => $q->where('active', true))
            ->when($this->activeFilter === 'inactive', fn ($q) => $q->where('active', false))
            ->ordered()
            ->paginate((int) $this->perPage);

        return view('livewire.admin.tests', [
            'tests' => $tests,
            'categories' => TestCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
            'currency' => app(\App\Services\SettingsService::class)->currencySymbol(),
        ]);
    }
}
