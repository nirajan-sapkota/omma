<?php

namespace App\Livewire\Admin;

use App\Models\TestCategory;
use App\Services\AuditLogger;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Test Categories')]
class Categories extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public bool $active = true;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $category = TestCategory::findOrFail($id);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->active = $category->active;
        $this->showForm = true;
    }

    public function save(AuditLogger $audit): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'active' => ['boolean'],
        ]);

        $data['slug'] = Str::slug($data['name']);

        $duplicate = TestCategory::query()
            ->where(fn ($q) => $q->where('name', $data['name'])->orWhere('slug', $data['slug']))
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->exists();

        if ($duplicate) {
            $this->addError('name', 'A category with this name already exists.');

            return;
        }

        if ($this->editingId) {
            $category = TestCategory::findOrFail($this->editingId);
            $category->update($data);
            $audit->log('category.updated', 'tests', 'Category "'.$category->name.'" updated', [], $category);
            $message = 'Category updated.';
        } else {
            $data['sort_order'] = (int) (TestCategory::query()->max('sort_order') + 1);
            $category = TestCategory::create($data);
            $audit->log('category.created', 'tests', 'Category "'.$category->name.'" created', [], $category);
            $message = 'Category created.';
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', message: $message, type: 'success');
    }

    public function toggleActive(int $id, AuditLogger $audit): void
    {
        $category = TestCategory::findOrFail($id);
        $category->update(['active' => ! $category->active]);
        $audit->log('category.updated', 'tests', 'Category "'.$category->name.'" '.($category->active ? 'activated' : 'deactivated'), [], $category);
    }

    public function move(int $id, string $direction): void
    {
        $categories = TestCategory::query()->orderBy('sort_order')->orderBy('name')->get();
        $index = $categories->search(fn (TestCategory $category) => $category->id === $id);

        if ($index === false) {
            return;
        }

        $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($categories[$swapWith])) {
            return;
        }

        $current = $categories[$index];
        $other = $categories[$swapWith];
        $order = $current->sort_order;
        $current->update(['sort_order' => $other->sort_order]);
        $other->update(['sort_order' => $order]);
    }

    public function delete(int $id, AuditLogger $audit): void
    {
        $category = TestCategory::withCount('tests')->findOrFail($id);

        if ($category->tests_count > 0) {
            $this->addError('delete', 'This category still contains tests. Move or delete those tests first.');

            return;
        }

        $name = $category->name;
        $category->delete();
        $audit->log('category.deleted', 'tests', 'Category "'.$name.'" deleted');
        $this->dispatch('notify', message: 'Category deleted.', type: 'success');
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name']);
        $this->active = true;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.categories', [
            'categories' => TestCategory::query()->withCount(['tests', 'tests as active_tests_count' => fn ($q) => $q->where('active', true)])
                ->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
