<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-700">Administration</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Test categories</h2>
            <p class="text-sm text-slate-500">Group tests for faster searching and tidier receipts.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.tests') }}" class="btn-secondary"><x-icon name="beaker" class="h-4 w-4" /> Tests &amp; prices</a>
            <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add category</button>
        </div>
    </div>

    @if ($errors->has('delete'))
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first('delete') }}</div>
    @endif

    <div class="card overflow-hidden">
        <table class="table-base">
            <thead>
                <tr>
                    <th class="w-20">Order</th>
                    <th>Category</th>
                    <th>Tests</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category->id }}">
                        <td>
                            <div class="flex items-center gap-1">
                                <button type="button" class="rounded border border-slate-200 p-1 text-slate-500 hover:bg-slate-100" wire:click="move({{ $category->id }}, 'up')"><x-icon name="arrow-up" class="h-3.5 w-3.5" /></button>
                                <button type="button" class="rounded border border-slate-200 p-1 text-slate-500 hover:bg-slate-100" wire:click="move({{ $category->id }}, 'down')"><x-icon name="arrow-down" class="h-3.5 w-3.5" /></button>
                            </div>
                        </td>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $category->name }}</p>
                            <p class="font-mono text-[11px] text-slate-400">{{ $category->slug }}</p>
                        </td>
                        <td class="text-sm text-slate-600">{{ $category->tests_count }} total &middot; {{ $category->active_tests_count }} active</td>
                        <td>
                            @if ($category->active)
                                <span class="badge-green">Active</span>
                            @else
                                <span class="badge-slate">Inactive</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-1">
                                <button type="button" wire:click="edit({{ $category->id }})" class="btn-ghost btn-sm"><x-icon name="edit" class="h-4 w-4" /></button>
                                <button type="button" wire:click="toggleActive({{ $category->id }})" class="btn-ghost btn-sm {{ $category->active ? 'text-amber-700' : 'text-emerald-700' }}" title="{{ $category->active ? 'Deactivate' : 'Activate' }}">
                                    <x-icon name="{{ $category->active ? 'x' : 'check' }}" class="h-4 w-4" />
                                </button>
                                <button type="button" wire:click="delete({{ $category->id }})" wire:confirm="Delete this category?" class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="h-4 w-4" /></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-12 text-center text-sm text-slate-500">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showForm)
        <div class="modal-backdrop" wire:click="cancelForm"></div>
        <div class="modal-panel max-w-md" role="dialog" aria-modal="true">
            <form wire:submit="save">
                <div class="flex items-start justify-between">
                    <h3 class="text-lg font-semibold text-slate-900">{{ $editingId ? 'Edit category' : 'Add category' }}</h3>
                    <button type="button" class="rounded p-1 text-slate-400 hover:bg-slate-100" wire:click="cancelForm"><x-icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="mt-5 space-y-4">
                    <div>
                        <label class="label" for="category_name">Category name <span class="text-rose-500">*</span></label>
                        <input id="category_name" type="text" class="input" wire:model="name" placeholder="e.g. Haematology" required>
                        @error('name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-700" wire:model="active"> Active
                    </label>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" wire:click="cancelForm">Cancel</button>
                    <button type="submit" class="btn-primary">Save category</button>
                </div>
            </form>
        </div>
    @endif
</div>
