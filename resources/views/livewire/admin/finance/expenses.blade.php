<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Expenses</h1>
            <p class="text-sm text-gray-500 mt-1">
                Expenses of {{ $symbol }}{{ number_format($threshold, 2) }} or more wait for approval before they touch the ledger.
            </p>
        </div>
        @can('finance_expenses.create')
            <button type="button" wire:click="startCreate"
                    class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                Add Expense
            </button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    @if ($pendingCount > 0)
        <div class="p-3 rounded-xl bg-amber-50 border border-amber-100 text-sm font-semibold text-amber-700 flex items-center justify-between gap-3">
            <span>{{ $pendingCount }} pending {{ \Illuminate\Support\Str::plural('expense', $pendingCount) }} worth {{ $symbol }}{{ number_format($pendingTotal, 2) }} awaiting approval.</span>
            <button type="button" wire:click="$set('status', 'pending')" class="text-xs font-bold underline">Show</button>
        </div>
    @endif

    {{-- Form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">{{ $editingId ? 'Edit Pending Expense' : 'New Expense' }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                    <input type="date" wire:model="expense_date" max="{{ now()->toDateString() }}"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('expense_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" wire:model="amount"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Paid From (Account)</label>
                    <select wire:model="financial_account_id"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select account</option>
                        @foreach ($accounts->where('is_active', true) as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('financial_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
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
                    <label class="block text-xs font-bold text-gray-600 mb-1">Vendor</label>
                    <select wire:model="vendor_id"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">No vendor</option>
                        @foreach ($vendors->where('is_active', true) as $vendor)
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
                    <label class="block text-xs font-bold text-gray-600 mb-1">Reference / Invoice No.</label>
                    <input type="text" wire:model="reference_no"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('reference_no') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Description</label>
                    <textarea wire:model="description" rows="2"
                              class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Receipt (JPG, PNG, WebP or PDF, max {{ (int) (config('finance.attachments.max_kb') / 1024) }} MB)</label>

                    @if ($existingAttachment)
                        <div class="flex items-center gap-3 mb-2 text-xs text-gray-600">
                            <span>Current: <b>{{ $existingAttachment }}</b></span>
                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" wire:model="removeAttachment" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                Remove it
                            </label>
                        </div>
                    @endif

                    <input type="file" wire:model="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf"
                           class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                    <div wire:loading wire:target="attachment" class="text-[11px] text-gray-400 mt-1">Uploading…</div>
                    @error('attachment') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-60">
                    {{ $editingId ? 'Save Changes' : 'Submit Expense' }}
                </button>
                <button type="button" wire:click="cancel"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">From</label>
                <input type="date" wire:model.live="dateFrom"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">To</label>
                <input type="date" wire:model.live="dateTo"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Status</label>
                <select wire:model.live="status"
                        class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All statuses</option>
                    @foreach (config('finance.expense_statuses') as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Category</label>
                <select wire:model.live="categoryId"
                        class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All categories</option>
                    @foreach ($categoryOptions as $option)
                        <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Account</label>
                <select wire:model.live="accountId"
                        class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All accounts</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Vendor</label>
                <select wire:model.live="vendorId"
                        class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All vendors</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Search</label>
                <input type="text" wire:model.live.debounce.400ms="search" placeholder="Description or reference no."
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-4 border-t border-gray-50">
            <span class="text-xs text-gray-500">Paid total (filtered): <b class="text-gray-800">{{ $symbol }}{{ number_format($paidTotal, 2) }}</b></span>
            <button type="button" wire:click="clearFilters" class="text-xs font-bold text-gray-500 hover:text-primary-600">Clear filters</button>
        </div>
    </div>

    {{-- Table --}}
    @php
        $pill = [
            'pending'   => 'bg-amber-100 text-amber-700',
            'paid'      => 'bg-emerald-100 text-emerald-700',
            'rejected'  => 'bg-red-100 text-red-700',
            'cancelled' => 'bg-gray-200 text-gray-600',
            'voided'    => 'bg-purple-100 text-purple-700',
        ];
    @endphp

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Details</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Account</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($expenses as $expense)
                        @php $ownExpense = (int) $expense->created_by === (int) auth()->id(); @endphp
                        <tr wire:key="expense-{{ $expense->id }}" class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-3 text-xs font-medium text-gray-500 whitespace-nowrap">
                                {{ $expense->expense_date->format('M j, Y') }}
                                <p class="text-[10px] text-gray-300">#{{ $expense->id }}</p>
                            </td>
                            <td class="px-6 py-3">
                                <p class="text-sm font-semibold text-gray-700">
                                    {{ $expense->category?->parent ? $expense->category->parent->name . ' › ' : '' }}{{ $expense->category?->name }}
                                </p>
                                <p class="text-[10px] uppercase tracking-wider text-gray-400">{{ config('finance.expense_types.' . $expense->expense_type, $expense->expense_type) }}</p>
                            </td>
                            <td class="px-6 py-3">
                                <p class="text-xs text-gray-600">{{ \Illuminate\Support\Str::limit($expense->description, 80) ?: '—' }}</p>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    @if ($expense->vendor)
                                        <span class="px-2 py-0.5 rounded-md bg-gray-100 text-[10px] font-semibold text-gray-500">{{ $expense->vendor->name }}</span>
                                    @endif
                                    @if ($expense->product)
                                        <span class="px-2 py-0.5 rounded-md bg-gray-100 text-[10px] font-semibold text-gray-500">{{ \Illuminate\Support\Str::limit($expense->product->name, 28) }}</span>
                                    @endif
                                    @if ($expense->reference_no)
                                        <span class="px-2 py-0.5 rounded-md bg-gray-100 text-[10px] font-semibold text-gray-500">Ref {{ $expense->reference_no }}</span>
                                    @endif
                                    @if ($expense->recurring_expense_id)
                                        <span class="px-2 py-0.5 rounded-md bg-primary-50 text-[10px] font-bold text-primary-700">Recurring</span>
                                    @endif
                                    @if ($expense->attachment_path)
                                        <a href="{{ route('admin.finance.expenses.attachment', $expense) }}" target="_blank"
                                           class="px-2 py-0.5 rounded-md bg-sky-50 text-[10px] font-bold text-sky-700 hover:bg-sky-100">Receipt</a>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-600">{{ $expense->account?->name }}</td>
                            <td class="px-6 py-3 text-sm font-black text-right text-gray-900 whitespace-nowrap">
                                {{ $symbol }}{{ number_format((float) $expense->amount, 2) }}
                            </td>
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $pill[$expense->status] ?? 'bg-gray-100 text-gray-600' }}">
                                    {{ $expense->status_label }}
                                </span>
                                @if ($expense->decision_note && in_array($expense->status, ['rejected', 'cancelled'], true))
                                    <p class="text-[10px] text-gray-400 mt-1 max-w-[180px]">{{ $expense->decision_note }}</p>
                                @endif
                                @if ($expense->status === 'voided' && $expense->void_reason)
                                    <p class="text-[10px] text-gray-400 mt-1 max-w-[180px]">{{ $expense->void_reason }}</p>
                                @endif
                                @if ($expense->creator)
                                    <p class="text-[10px] text-gray-300 mt-1">by {{ $expense->creator->name }}</p>
                                @elseif ($expense->recurring_expense_id)
                                    <p class="text-[10px] text-gray-300 mt-1">auto-generated</p>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                @if ($expense->isPending())
                                    @can('finance_expenses.approve')
                                        @if ($ownExpense && ! $allowSelfApproval)
                                            <span class="text-[11px] text-gray-400 mr-3">Needs another approver</span>
                                        @else
                                            <button type="button" wire:click="approve({{ $expense->id }})"
                                                    wire:confirm="Approve and post this expense to the ledger?"
                                                    class="text-xs font-bold text-emerald-600 hover:text-emerald-800 mr-3">Approve</button>
                                        @endif
                                        <button type="button" wire:click="startReject({{ $expense->id }})"
                                                class="text-xs font-bold text-red-500 hover:text-red-700 mr-3">Reject</button>
                                    @endcan
                                    @can('finance_expenses.edit')
                                        <button type="button" wire:click="edit({{ $expense->id }})"
                                                class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Edit</button>
                                        <button type="button" wire:click="cancelExpense({{ $expense->id }})"
                                                wire:confirm="Cancel this pending expense?"
                                                class="text-xs font-bold text-gray-500 hover:text-gray-700">Cancel</button>
                                    @endcan
                                @elseif ($expense->isPaid())
                                    @can('finance_expenses.void')
                                        <button type="button" wire:click="startVoid({{ $expense->id }})"
                                                class="text-xs font-bold text-amber-600 hover:text-amber-800">Void</button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm text-gray-400">No expenses match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($expenses->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $expenses->links() }}</div>
        @endif
    </div>

    {{-- Reject modal --}}
    @if ($rejectingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reject expense #{{ $rejectingId }}?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Nothing is posted to the ledger. The creator can see your reason.</p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Reason</label>
                <textarea wire:model="rejectReason" rows="3"
                          class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('rejectReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelReject"
                            class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Back</button>
                    <button type="button" wire:click="confirmReject" wire:loading.attr="disabled"
                            class="px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-bold rounded-xl transition">Reject Expense</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Void modal --}}
    @if ($voidingExpense)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Void expense #{{ $voidingExpense->id }}?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    {{ $symbol }}{{ number_format((float) $voidingExpense->amount, 2) }} is returned to
                    <b>{{ $voidingExpense->account?->name }}</b> through a reversal entry dated today. The original stays visible in the ledger.
                </p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Reason</label>
                <textarea wire:model="voidReason" rows="3"
                          class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('voidReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelVoid"
                            class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Back</button>
                    <button type="button" wire:click="confirmVoid" wire:loading.attr="disabled"
                            class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-xl transition">Void Expense</button>
                </div>
            </div>
        </div>
    @endif
</div>
