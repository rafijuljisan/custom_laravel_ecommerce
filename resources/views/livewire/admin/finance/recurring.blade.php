<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Recurring Expenses</h1>
            <p class="text-sm text-gray-500 mt-1">Rent, hosting, salaries. Each due date creates a <b>pending</b> expense for an approver to confirm.</p>
        </div>
        <div class="flex items-center gap-3">
            @can('finance_recurring.edit')
                <button type="button" wire:click="generateNow"
                        class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition shadow-sm">
                    Generate due now
                </button>
            @endcan
            @can('finance_recurring.create')
                <button type="button" wire:click="startCreate"
                        class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    Add Recurring
                </button>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">{{ $editingId ? 'Edit Recurring Expense' : 'New Recurring Expense' }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Name</label>
                    <input type="text" wire:model="name" placeholder="e.g. Office rent"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" wire:model="amount"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Category</label>
                    <select wire:model.live="expense_category_id"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select category</option>
                        @foreach ($categoryOptions as $option)
                            <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    @error('expense_category_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Type</label>
                    <select wire:model="expense_type"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @foreach (config('finance.expense_types') as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('expense_type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Paid From (Account)</label>
                    <select wire:model="financial_account_id"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select account</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('financial_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Vendor</label>
                    <select wire:model="vendor_id"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">No vendor</option>
                        @foreach ($vendors as $vendor)
                            <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                        @endforeach
                    </select>
                    @error('vendor_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Product (optional)</label>
                    <select wire:model="product_id"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Not product-specific</option>
                        @foreach ($productOptions as $option)
                            <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    @error('product_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Repeats</label>
                    <select wire:model="frequency" @disabled($hasHistory)
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 disabled:bg-gray-50">
                        @foreach (config('finance.recurring_frequencies') as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('frequency') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">First Due Date</label>
                    <input type="date" wire:model="start_date" @disabled($hasHistory)
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 disabled:bg-gray-50">
                    @error('start_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">End Date (optional)</label>
                    <input type="date" wire:model="end_date"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('end_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Description</label>
                    <textarea wire:model="description" rows="2"
                              class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <p class="text-[11px] text-gray-400 mt-4">
                @if ($hasHistory)
                    The first due date and frequency are locked because expenses were already generated. Pause this one and create a new template to change them.
                @else
                    If the first due date is in the past, missed occurrences (up to 24) are generated as pending on the next run.
                @endif
            </p>

            <div class="flex items-center gap-3 mt-5">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    {{ $editingId ? 'Save Changes' : 'Create' }}
                </button>
                <button type="button" wire:click="cancel"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Repeats</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Next Due</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($templates as $t)
                        <tr wire:key="recurring-{{ $t->id }}" class="hover:bg-gray-50/60 transition-colors {{ $t->is_active ? '' : 'opacity-60' }}">
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-gray-900">{{ $t->name }}</p>
                                <p class="text-[11px] text-gray-400">{{ $t->account?->name }}{{ $t->vendor ? ' · ' . $t->vendor->name : '' }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $t->category?->parent ? $t->category->parent->name . ' › ' : '' }}{{ $t->category?->name }}
                            </td>
                            <td class="px-6 py-4 text-sm font-black text-right text-gray-900">{{ $symbol }}{{ number_format((float) $t->amount, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $t->frequency_label }}
                                <p class="text-[11px] text-gray-400">{{ $t->occurrences_generated }} generated</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">
                                {{ $t->next_due_date ? $t->next_due_date->format('M j, Y') : '—' }}
                            </td>
                            <td class="px-6 py-4">
                                @if (! $t->next_due_date && $t->is_active)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-gray-200 text-gray-600">Finished</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                        {{ $t->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ $t->is_active ? 'Active' : 'Paused' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @can('finance_recurring.edit')
                                    <button type="button" wire:click="edit({{ $t->id }})"
                                            class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Edit</button>
                                    <button type="button" wire:click="togglePause({{ $t->id }})"
                                            class="text-xs font-bold {{ $t->is_active ? 'text-amber-600 hover:text-amber-800' : 'text-emerald-600 hover:text-emerald-800' }}">
                                        {{ $t->is_active ? 'Pause' : 'Resume' }}
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-sm text-gray-400">No recurring expenses yet. Add rent, hosting or salaries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
