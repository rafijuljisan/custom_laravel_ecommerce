<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Purchases</h1>
            <p class="text-sm text-gray-500 mt-1">Stock you buy from vendors. Stock and cost update on entry. Pay now or later.</p>
        </div>
        @can('finance_purchases.create')
            <button type="button" wire:click="startCreate"
                    class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                New Purchase
            </button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Payable summary --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 flex items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold text-gray-500">Owed to vendors</p>
            <p class="text-2xl font-black {{ $totalDue > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $symbol }}{{ number_format($totalDue, 2) }}</p>
            <p class="text-[11px] text-gray-400">{{ $openCount }} unpaid or part-paid {{ \Illuminate\Support\Str::plural('purchase', $openCount) }}</p>
        </div>
        @if ($openCount > 0)
            <button type="button" wire:click="$set('paymentStatus', 'unpaid')" class="text-xs font-bold text-primary-600 hover:text-primary-800">Show unpaid →</button>
        @endif
    </div>

    {{-- New purchase form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">New Purchase</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Vendor</label>
                    <select wire:model="vendor_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select vendor</option>
                        @foreach ($vendors->where('is_active', true) as $vendor)
                            <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                        @endforeach
                    </select>
                    @error('vendor_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @if ($vendors->where('is_active', true)->isEmpty())
                        <p class="text-[11px] text-amber-600 mt-1">Add a vendor first in Vendors.</p>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                    <input type="date" wire:model="purchase_date" max="{{ now()->toDateString() }}"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('purchase_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Bill / Reference No.</label>
                    <input type="text" wire:model="reference_no"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('reference_no') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <h3 class="text-xs font-bold text-gray-600 uppercase tracking-wider mt-6 mb-3">Items</h3>

            <div class="space-y-3">
                @foreach ($lines as $i => $line)
                    <div wire:key="line-{{ $i }}" class="grid grid-cols-12 gap-3 items-start">
                        <div class="col-span-12 md:col-span-6">
                            <select wire:model="lines.{{ $i }}.product_id"
                                    class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="">Select product</option>
                                @foreach ($productOptions as $option)
                                    <option value="{{ $option->id }}">{{ \Illuminate\Support\Str::limit($option->name, 60) }}</option>
                                @endforeach
                            </select>
                            @error('lines.' . $i . '.product_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="col-span-4 md:col-span-2">
                            <input type="number" min="1" placeholder="Qty" wire:model.live.debounce.400ms="lines.{{ $i }}.quantity"
                                   class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @error('lines.' . $i . '.quantity') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="col-span-5 md:col-span-2">
                            <input type="number" step="0.01" min="0" placeholder="Unit cost" wire:model.live.debounce.400ms="lines.{{ $i }}.unit_cost"
                                   class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @error('lines.' . $i . '.unit_cost') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="col-span-3 md:col-span-2 pt-2 text-right text-sm font-bold text-gray-700 whitespace-nowrap">
                            {{ $symbol }}{{ number_format((int) $line['quantity'] * (float) $line['unit_cost'], 2) }}
                            <button type="button" wire:click="removeLine({{ $i }})" class="ml-2 text-gray-400 hover:text-red-500 text-lg leading-none align-middle">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>

            @error('lines') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror

            <button type="button" wire:click="addLine" class="mt-3 text-xs font-bold text-primary-600 hover:text-primary-800">+ Add item</button>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Extra charges ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="extra_cost"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <p class="text-[11px] text-gray-400 mt-1">Freight or handling billed on this purchase. It is added to the stock cost.</p>
                    @error('extra_cost') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <input type="text" wire:model="notes"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-5 p-4 rounded-2xl bg-gray-50 flex items-center justify-between">
                <span class="text-xs text-gray-500">Subtotal {{ $symbol }}{{ number_format($formSubtotal, 2) }}</span>
                <span class="text-sm font-black text-gray-900">Total {{ $symbol }}{{ number_format($formTotal, 2) }}</span>
            </div>

            @can('finance_purchases.pay')
                <div class="mt-5">
                    <label class="flex items-center gap-2 text-sm font-bold text-gray-700 cursor-pointer">
                        <input type="checkbox" wire:model.live="pay_now" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        Pay the vendor now
                    </label>

                    @if ($pay_now)
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-3">
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                                <input type="number" step="0.01" min="0" wire:model="pay_amount"
                                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                @error('pay_amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Paid from</label>
                                <select wire:model="pay_account_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                    <option value="">Select account</option>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                                    @endforeach
                                </select>
                                @error('pay_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Payment reference</label>
                                <input type="text" wire:model="pay_reference"
                                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                @error('pay_reference') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif
                </div>
            @endcan

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-60">
                    Record Purchase
                </button>
                <button type="button" wire:click="cancel"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">From</label>
                <input type="date" wire:model.live="dateFrom" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">To</label>
                <input type="date" wire:model.live="dateTo" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Vendor</label>
                <select wire:model.live="vendorId" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All vendors</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Payment</label>
                <select wire:model.live="paymentStatus" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All</option>
                    @foreach (config('finance.payment_statuses') as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Reference</label>
                <input type="text" wire:model.live.debounce.400ms="search" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
        </div>
        <div class="text-right mt-3">
            <button type="button" wire:click="clearFilters" class="text-xs font-bold text-gray-500 hover:text-primary-600">Clear filters</button>
        </div>
    </div>

    {{-- List --}}
    @php
        $pill = ['unpaid' => 'bg-red-100 text-red-700', 'partial' => 'bg-amber-100 text-amber-700', 'paid' => 'bg-emerald-100 text-emerald-700'];
    @endphp

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Purchase</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Vendor</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Paid</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Balance</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($purchases as $purchase)
                        <tr wire:key="purchase-{{ $purchase->id }}" class="hover:bg-gray-50/60 transition-colors {{ $purchase->isReceived() ? '' : 'opacity-60' }}">
                            <td class="px-6 py-3">
                                <p class="text-sm font-bold text-gray-900">{{ $purchase->number }}</p>
                                <p class="text-[11px] text-gray-400">{{ $purchase->purchase_date->format('M j, Y') }}{{ $purchase->reference_no ? ' · ' . $purchase->reference_no : '' }}</p>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-700">
                                {{ $purchase->vendor?->name }}
                                <p class="text-[11px] text-gray-400">{{ $purchase->items_count }} {{ \Illuminate\Support\Str::plural('item', $purchase->items_count) }}</p>
                            </td>
                            <td class="px-6 py-3 text-sm font-black text-right text-gray-900 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $purchase->total, 2) }}</td>
                            <td class="px-6 py-3 text-sm text-right text-gray-600 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $purchase->paid_amount, 2) }}</td>
                            <td class="px-6 py-3 text-sm font-bold text-right whitespace-nowrap {{ $purchase->balance_due > 0 ? 'text-amber-600' : 'text-gray-400' }}">
                                {{ $symbol }}{{ number_format($purchase->balance_due, 2) }}
                            </td>
                            <td class="px-6 py-3">
                                @if ($purchase->isReceived())
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $pill[$purchase->payment_status] ?? 'bg-gray-100 text-gray-600' }}">
                                        {{ config('finance.payment_statuses.' . $purchase->payment_status, $purchase->payment_status) }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-gray-200 text-gray-600">Voided</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                <button type="button" wire:click="view({{ $purchase->id }})" class="text-xs font-bold text-primary-600 hover:text-primary-800">View</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-sm text-gray-400">No purchases yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($purchases->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $purchases->links() }}</div>
        @endif
    </div>

    {{-- Details modal --}}
    @if ($viewing)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">{{ $viewing->number }} · {{ $viewing->vendor?->name }}</h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ $viewing->purchase_date->format('M j, Y') }}{{ $viewing->reference_no ? ' · Ref ' . $viewing->reference_no : '' }}
                            @if (! $viewing->isReceived()) · <span class="font-bold text-gray-500">Voided</span> @endif
                        </p>
                    </div>
                    <button type="button" wire:click="closeView" class="text-gray-400 hover:text-gray-700 text-xl leading-none">&times;</button>
                </div>

                @if (! $viewing->isReceived() && $viewing->void_reason)
                    <p class="mt-3 p-2.5 rounded-xl bg-gray-50 text-xs text-gray-600">Void reason: {{ $viewing->void_reason }}</p>
                @endif

                <table class="min-w-full mt-5 divide-y divide-gray-50">
                    <thead>
                        <tr>
                            <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Item</th>
                            <th class="py-2 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Qty</th>
                            <th class="py-2 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Unit</th>
                            <th class="py-2 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Landed</th>
                            <th class="py-2 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach ($viewing->items as $item)
                            <tr>
                                <td class="py-2 text-sm text-gray-800">{{ \Illuminate\Support\Str::limit($item->product_name, 45) }}</td>
                                <td class="py-2 text-sm text-right text-gray-600">{{ number_format($item->quantity) }}</td>
                                <td class="py-2 text-sm text-right text-gray-600">{{ number_format((float) $item->unit_cost, 2) }}</td>
                                <td class="py-2 text-sm text-right text-gray-600">{{ number_format((float) $item->landed_unit_cost, 2) }}</td>
                                <td class="py-2 text-sm font-bold text-right text-gray-900">{{ number_format((float) $item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-3 text-right text-xs text-gray-500 space-y-0.5">
                    <p>Subtotal {{ $symbol }}{{ number_format((float) $viewing->subtotal, 2) }}</p>
                    @if ((float) $viewing->extra_cost > 0)
                        <p>Extra charges {{ $symbol }}{{ number_format((float) $viewing->extra_cost, 2) }}</p>
                    @endif
                    <p class="text-sm font-black text-gray-900">Total {{ $symbol }}{{ number_format((float) $viewing->total, 2) }}</p>
                    <p>Paid {{ $symbol }}{{ number_format((float) $viewing->paid_amount, 2) }} · Balance <b class="{{ $viewing->balance_due > 0 ? 'text-amber-600' : '' }}">{{ $symbol }}{{ number_format($viewing->balance_due, 2) }}</b></p>
                </div>

                <h4 class="text-xs font-bold text-gray-600 uppercase tracking-wider mt-6 mb-2">Payments</h4>
                <div class="divide-y divide-gray-50">
                    @forelse ($viewing->payments as $payment)
                        <div class="flex items-center justify-between py-2.5 {{ $payment->isPosted() ? '' : 'opacity-60' }}">
                            <div>
                                <p class="text-sm font-semibold text-gray-800">{{ $symbol }}{{ number_format((float) $payment->amount, 2) }} from {{ $payment->account?->name }}</p>
                                <p class="text-[11px] text-gray-400">
                                    {{ $payment->payment_date->format('M j, Y') }}{{ $payment->reference ? ' · ' . $payment->reference : '' }}
                                    @unless ($payment->isPosted()) · Reversed: {{ $payment->reverse_reason }} @endunless
                                </p>
                            </div>
                            @can('finance_purchases.void')
                                @if ($payment->isPosted())
                                    <button type="button" wire:click="startReversePayment({{ $payment->id }})" class="text-xs font-bold text-amber-600 hover:text-amber-800">Reverse</button>
                                @endif
                            @endcan
                        </div>
                    @empty
                        <p class="py-2 text-sm text-gray-400">No payments recorded.</p>
                    @endforelse
                </div>

                @if ($viewing->isReceived())
                    <div class="flex items-center justify-end gap-3 mt-6">
                        @can('finance_purchases.void')
                            <button type="button" wire:click="startVoid({{ $viewing->id }})" class="px-4 py-2.5 bg-white border border-red-200 text-red-600 text-sm font-bold rounded-xl hover:bg-red-50 transition">Void purchase</button>
                        @endcan
                        @can('finance_purchases.pay')
                            @if ($viewing->balance_due > 0)
                                <button type="button" wire:click="startPay({{ $viewing->id }})" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Record payment</button>
                            @endif
                        @endcan
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Payment modal --}}
    @if ($payingPurchase)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Pay {{ $payingPurchase->vendor?->name }}</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">{{ $payingPurchase->number }} · balance {{ $symbol }}{{ number_format($payingPurchase->balance_due, 2) }}</p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                        <input type="number" step="0.01" min="0" wire:model="pm_amount"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('pm_amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Paid from</label>
                        <select wire:model="pm_account_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Select account</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('pm_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                            <input type="date" wire:model="pm_date" max="{{ now()->toDateString() }}"
                                   class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @error('pm_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Reference</label>
                            <input type="text" wire:model="pm_reference"
                                   class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @error('pm_reference') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelPay" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="savePayment" wire:loading.attr="disabled" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Record Payment</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Reverse payment modal --}}
    @if ($reversingPaymentId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reverse this payment?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">The money goes back to the account through a reversal entry, and the purchase shows the balance as owed again.</p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Reversal date</label>
                <input type="date" wire:model="rp_date" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @error('rp_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <label class="block text-xs font-bold text-gray-600 mb-1 mt-4">Reason</label>
                <textarea wire:model="rp_reason" rows="3" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('rp_reason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelReversePayment" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Back</button>
                    <button type="button" wire:click="confirmReversePayment" wire:loading.attr="disabled" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-xl transition">Reverse Payment</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Void modal --}}
    @if ($voidingPurchase)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Void {{ $voidingPurchase->number }}?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    Its stock is taken back out at the original cost. This is refused if any of it has been sold or used, or while payments are still active.
                </p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Reason</label>
                <textarea wire:model="voidReason" rows="3" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('voidReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelVoid" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Back</button>
                    <button type="button" wire:click="confirmVoid" wire:loading.attr="disabled" class="px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-bold rounded-xl transition">Void Purchase</button>
                </div>
            </div>
        </div>
    @endif
</div>
