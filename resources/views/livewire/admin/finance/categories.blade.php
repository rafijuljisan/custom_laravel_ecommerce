<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Expense Categories</h1>
            <p class="text-sm text-gray-500 mt-1">Group your expenses. Direct expenses can be tied to a product; indirect ones support the whole business.</p>
        </div>
        @can('finance_categories.create')
            <button type="button" wire:click="startCreate"
                    class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                Add Category
            </button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">{{ $editingId ? 'Edit Category' : 'New Category' }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Name</label>
                    <input type="text" wire:model="name" placeholder="e.g. Meta Ads"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Parent Category</label>
                    <select wire:model="parent_id" @disabled($editingHasChildren)
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 disabled:bg-gray-50">
                        <option value="">None (top level)</option>
                        @foreach ($parentOptions as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </select>
                    @if ($editingHasChildren)
                        <p class="text-[11px] text-gray-400 mt-1">This category has sub-categories, so it stays top-level.</p>
                    @endif
                    @error('parent_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Default Expense Type</label>
                    <select wire:model="default_expense_type"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @foreach (config('finance.expense_types') as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('default_expense_type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Sort Order</label>
                    <input type="number" min="0" wire:model="sort_order"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('sort_order') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    {{ $editingId ? 'Save Changes' : 'Create Category' }}
                </button>
                <button type="button" wire:click="cancel"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">
                    Cancel
                </button>
            </div>
        </div>
    @endif

    {{-- Tree --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-base font-bold text-gray-900">All Categories</h2>
            <label class="flex items-center gap-2 text-xs font-semibold text-gray-500 cursor-pointer">
                <input type="checkbox" wire:model.live="showArchived" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                Show archived
            </label>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Default Type</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($roots as $root)
                        @foreach ([$root, ...$root->children->all()] as $category)
                            @php $isChild = $category->parent_id !== null; @endphp
                            <tr wire:key="category-{{ $category->id }}" class="hover:bg-gray-50/60 transition-colors {{ $isChild ? '' : 'bg-gray-50/30' }}">
                                <td class="px-6 py-3 text-sm {{ $isChild ? 'pl-12 text-gray-700' : 'font-bold text-gray-900' }}">
                                    {{ $category->name }}
                                </td>
                                <td class="px-6 py-3 text-sm text-gray-600">
                                    {{ config('finance.expense_types.' . $category->default_expense_type, $category->default_expense_type) }}
                                </td>
                                <td class="px-6 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                        {{ $category->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                        {{ $category->is_active ? 'Active' : 'Archived' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right whitespace-nowrap">
                                    @if (! $isChild && $category->is_active)
                                        @can('finance_categories.create')
                                            <button type="button" wire:click="startCreate({{ $category->id }})"
                                                    class="text-xs font-bold text-gray-500 hover:text-primary-600 mr-3">+ Sub-category</button>
                                        @endcan
                                    @endif
                                    @can('finance_categories.edit')
                                        <button type="button" wire:click="edit({{ $category->id }})"
                                                class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Edit</button>
                                    @endcan
                                    @can('finance_categories.archive')
                                        @if ($category->is_active)
                                            <button type="button" wire:click="archive({{ $category->id }})"
                                                    wire:confirm="Archive this category? Existing records keep it."
                                                    class="text-xs font-bold text-red-500 hover:text-red-700">Archive</button>
                                        @else
                                            <button type="button" wire:click="restore({{ $category->id }})"
                                                    class="text-xs font-bold text-emerald-600 hover:text-emerald-800">Restore</button>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-sm text-gray-400">
                                No categories yet. Run the FinanceCategorySeeder or add your own.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
