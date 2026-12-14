<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-700">Administration</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Tests &amp; pricing</h2>
            <p class="text-sm text-slate-500">All billing prices come from this list. Older bills keep their price snapshot forever.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.categories') }}" class="btn-secondary"><x-icon name="tags" class="h-4 w-4" /> Categories</a>
            <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add test</button>
        </div>
    </div>

    @if ($errors->has('delete'))
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first('delete') }}</div>
    @endif

    <div class="card">
        <div class="grid gap-2 border-b border-slate-200 p-4 lg:grid-cols-[1fr_180px_150px_120px]">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input type="search" class="input pl-9" wire:model.live.debounce.300ms="search" placeholder="Search by name, code or description...">
            </div>
            <select class="select" wire:model.live="categoryFilter">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <select class="select" wire:model.live="activeFilter">
                <option value="all">All statuses</option>
                <option value="active">Active only</option>
                <option value="inactive">Inactive only</option>
            </select>
            <select class="select" wire:model.live="perPage">
                <option value="25">25 / page</option>
                <option value="50">50 / page</option>
                <option value="100">100 / page</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th class="w-16">Order</th>
                        <th>Test</th>
                        <th>Category</th>
                        <th class="text-right">Price</th>
                        <th class="text-center">Usage</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tests as $test)
                        <tr wire:key="admin-test-{{ $test->id }}" class="{{ $test->active ? '' : 'bg-slate-50/80' }}">
                            <td>
                                <div class="flex flex-col gap-1">
                                    <button type="button" class="rounded border border-slate-200 p-0.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30" wire:click="move({{ $test->id }}, 'up')" wire:loading.attr="disabled" title="Move up">
                                        <x-icon name="arrow-up" class="h-3.5 w-3.5" />
                                    </button>
                                    <button type="button" class="rounded border border-slate-200 p-0.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30" wire:click="move({{ $test->id }}, 'down')" wire:loading.attr="disabled" title="Move down">
                                        <x-icon name="arrow-down" class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                            <td>
                                <p class="font-semibold text-slate-800">{{ $test->name }}</p>
                                <p class="text-xs text-slate-500">
                                    @if ($test->code)<span class="font-mono font-semibold">{{ $test->code }}</span> &middot; @endif
                                    {{ $test->description ? Str::limit($test->description, 60) : 'No description' }}
                                </p>
                            </td>
                            <td class="text-xs text-slate-600">{{ $test->category?->name ?? 'Uncategorised' }}</td>
                            <td class="whitespace-nowrap text-right font-bold text-slate-900">{{ $currency }} {{ number_format((float) $test->price, 2) }}</td>
                            <td class="text-center text-xs text-slate-500">{{ $test->bill_items_count }} bills</td>
                            <td>
                                @if ($test->active)
                                    <span class="badge-green">Active</span>
                                @else
                                    <span class="badge-slate">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="edit({{ $test->id }})" class="btn-ghost btn-sm" title="Edit">
                                        <x-icon name="edit" class="h-4 w-4" />
                                    </button>
                                    <button type="button" wire:click="toggleActive({{ $test->id }})" class="btn-ghost btn-sm {{ $test->active ? 'text-amber-700' : 'text-emerald-700' }}" title="{{ $test->active ? 'Deactivate' : 'Activate' }}">
                                        <x-icon name="{{ $test->active ? 'x' : 'check' }}" class="h-4 w-4" />
                                    </button>
                                    <button type="button" wire:click="delete({{ $test->id }})" wire:confirm="Delete {{ $test->name }}? Tests used on bills cannot be deleted." class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50" title="Delete">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-sm text-slate-500">No tests found. Add your first test to start billing.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between border-t border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">{{ $tests->total() }} tests</p>
            {{ $tests->links() }}
        </div>
    </div>

    @if ($showForm)
        <div class="modal-backdrop" wire:click="cancelForm"></div>
        <div class="modal-panel max-w-2xl" role="dialog" aria-modal="true">
            <form wire:submit="save">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">{{ $editingId ? 'Edit test' : 'Add laboratory test' }}</h3>
                        <p class="text-sm text-slate-500">Prices are snapshotted on every bill, so edits never alter old receipts.</p>
                    </div>
                    <button type="button" class="rounded p-1 text-slate-400 hover:bg-slate-100" wire:click="cancelForm"><x-icon name="x" class="h-5 w-5" /></button>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label" for="test_name">Test name <span class="text-rose-500">*</span></label>
                        <input id="test_name" type="text" class="input" wire:model="name" placeholder="e.g. Complete Blood Count (CBC)" required>
                        @error('name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="test_code">Test code</label>
                        <input id="test_code" type="text" class="input font-mono uppercase" wire:model="code" placeholder="CBC">
                        @error('code') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="test_price">Price ({{ $currency }}) <span class="text-rose-500">*</span></label>
                        <input id="test_price" type="number" step="0.01" min="0" class="input" wire:model="price" required>
                        @error('price') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="test_category">Category</label>
                        <select id="test_category" class="select" wire:model="test_category_id">
                            <option value="">Uncategorised</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('test_category_id') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="test_order">Sort order</label>
                        <input id="test_order" type="number" min="0" class="input" wire:model="sort_order">
                        @error('sort_order') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="test_description">Description</label>
                        <textarea id="test_description" rows="2" class="input" wire:model="description" placeholder="Sample type, preparation, or reference range (optional)"></textarea>
                        @error('description') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-700" wire:model="active">
                        Active (visible on billing screen)
                    </label>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" wire:click="cancelForm">Cancel</button>
                    <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="save">{{ $editingId ? 'Save changes' : 'Create test' }}</span>
                        <span wire:loading wire:target="save">Saving...</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
