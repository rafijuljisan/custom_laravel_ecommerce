<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Stock Incidents</h1>
            <p class="text-sm text-gray-500 mt-1">Lost or damaged parcels, goods lost or damaged by us, and free samples. Every case keeps its cost, reason and history.</p>
        </div>
        @can('stock-incidents.create')
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="startCreate('order')"
                        class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Courier lost / damaged</button>
                <button type="button" wire:click="startCreate('stock')"
                        class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Lost / damaged by us · Sample</button>
            </div>
        @endcan
    </div>

    <x-admin.flash-toast />

    {{-- Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
            <p class="text-xs font-bold text-gray-500">Loss written off</p>
            <p class="text-2xl font-black text-gray-900">{{ $stats['loss'] !== null ? $symbol . number_format($stats['loss'], 2) : '—' }}</p>
            <p class="text-[11px] text-gray-400">Lost + damaged, current filters</p>
        </div>
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
            <p class="text-xs font-bold text-gray-500">Free samples (cost)</p>
            <p class="text-2xl font-black text-gray-900">{{ $stats['samples'] !== null ? $symbol . number_format($stats['samples'], 2) : '—' }}</p>
            <p class="text-[11px] text-gray-400">Current filters</p>
        </div>
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
            <p class="text-xs font-bold text-gray-500">Courier claims outstanding</p>
            <p class="text-2xl font-black {{ $stats['claims'] > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $symbol }}{{ number_format($stats['claims'], 2) }}</p>
            <p class="text-[11px] text-gray-400">Filed, not yet paid</p>
        </div>
    </div>

    {{-- Record form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-5">
            <h2 class="text-base font-bold text-gray-900">{{ $mode === 'order' ? 'Report a lost / damaged parcel' : 'Record lost / damaged stock or a sample' }}</h2>

            @error('form')
                <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-xs font-semibold text-red-700">{{ $message }}</div>
            @enderror

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Type</label>
                    <select wire:model.live="type" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @foreach ($formTypes as $key => $def)
                            <option value="{{ $key }}">{{ $def['label'] }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                    <input type="date" wire:model="incident_date" max="{{ now()->toDateString() }}"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('incident_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Reason {{ $type === 'sample' ? '(optional)' : '' }}</label>
                    <input type="text" wire:model="reason" maxlength="255" placeholder="{{ $mode === 'order' ? 'e.g. Courier confirmed lost' : 'e.g. Dropped during packing' }}"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('reason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($mode === 'order')
                <div class="flex flex-wrap items-end gap-3">
                    <div class="flex-1 min-w-[240px]">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Order no., consignment ID or tracking no.</label>
                        <input type="text" wire:model="orderSearch" wire:keydown.enter="loadOrder"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('orderSearch') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="button" wire:click="loadOrder" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Find order</button>
                </div>

                @error('orderId') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                @if ($orderId && count($orderLines))
                    <div class="p-4 rounded-2xl bg-gray-50 space-y-3">
                        <p class="text-sm font-bold text-gray-900">Order {{ $orderNumber }}</p>
                        <p class="text-[11px] text-gray-500">Enter how many units of each item were {{ $type === 'courier_lost' ? 'lost' : 'damaged' }}. Leave the others empty.</p>
                        @foreach ($orderLines as $i => $line)
                            <div class="flex items-center gap-3" wire:key="ol-{{ $line['id'] }}">
                                <span class="text-sm text-gray-700 flex-1">{{ \Illuminate\Support\Str::limit($line['name'], 60) }} <span class="text-gray-400">(up to {{ $line['pending'] }})</span></span>
                                <input type="number" min="0" max="{{ $line['pending'] }}" wire:model="orderLines.{{ $i }}.qty"
                                       class="w-24 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            </div>
                            @error('orderLines.' . $i . '.qty') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @endforeach
                        <p class="text-[11px] text-gray-400">If every unit is written off, the order becomes <b>Lost / Damaged</b>. Otherwise its status does not change.</p>
                    </div>
                @endif
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Product</label>
                        <select wire:model="product_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Select product</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                        @error('product_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Quantity</label>
                        <input type="number" min="1" wire:model="quantity"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('quantity') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    @if ($type === 'sample')
                        <div class="md:col-span-3">
                            <label class="block text-xs font-bold text-gray-600 mb-1">Given to</label>
                            <input type="text" wire:model="recipient_name" maxlength="150" placeholder="Name of the person / influencer"
                                   class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @error('recipient_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Notes (optional)</label>
                <input type="text" wire:model="note" maxlength="1000"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>

            <div class="flex items-center gap-3">
                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-60">
                    <span wire:loading.remove wire:target="save">Record incident</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
                <button type="button" wire:click="cancel" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Search</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Incident, order, product, recipient"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Type</label>
                <select wire:model.live="typeFilter" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All types</option>
                    @foreach ($types as $key => $def)
                        <option value="{{ $key }}">{{ $def['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Claim</label>
                <select wire:model.live="claimFilter" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">Any</option>
                    @foreach (['none' => 'No claim', 'filed' => 'Filed', 'partial' => 'Partly paid', 'paid' => 'Paid', 'rejected' => 'Rejected'] as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">From</label>
                <input type="date" wire:model.live="dateFrom" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">To</label>
                <input type="date" wire:model.live="dateTo" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
        </div>
        <div class="flex items-center justify-between mt-3">
            <select wire:model.live="statusFilter" class="rounded-xl border-gray-200 text-xs focus:border-primary-500 focus:ring-primary-500">
                <option value="">Posted + reversed</option>
                <option value="posted">Posted only</option>
                <option value="reversed">Reversed only</option>
            </select>
            <button type="button" wire:click="clearFilters" class="text-xs font-bold text-gray-500 hover:text-primary-600">Clear filters</button>
        </div>
    </div>

    {{-- List --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Incident</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Product</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Qty</th>
                        @if ($canCost)
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Cost</th>
                        @endif
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Claim</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($incidents as $inc)
                        <tr wire:key="inc-{{ $inc->id }}" class="hover:bg-gray-50/60 transition-colors {{ $inc->isPosted() ? '' : 'opacity-60' }}">
                            <td class="px-6 py-3">
                                <p class="text-sm font-bold text-gray-900">{{ $inc->number }} · {{ $inc->type_label }}</p>
                                <p class="text-[11px] text-gray-400">
                                    {{ $inc->incident_date->format('M j, Y') }}
                                    @if ($inc->order_id) · <a href="{{ route('admin.orders.show', $inc->order_id) }}" class="text-primary-600 hover:underline">Order {{ $inc->order_number }}</a> @endif
                                    @if ($inc->courier) · {{ ucfirst($inc->courier) }} @endif
                                    @if ($inc->recipient_name) · to {{ $inc->recipient_name }} @endif
                                </p>
                                @if ($inc->reason) <p class="text-[11px] text-gray-500 mt-0.5">{{ $inc->reason }}</p> @endif
                                @if ($inc->cost_missing) <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-amber-100 text-[10px] font-bold text-amber-700">Cost unknown: nothing posted to the ledger</span> @endif
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ \Illuminate\Support\Str::limit($inc->product_name, 40) }}</td>
                            <td class="px-6 py-3 text-sm text-right text-gray-600">{{ $inc->quantity }}</td>
                            @if ($canCost)
                                <td class="px-6 py-3 text-sm font-bold text-right text-gray-900 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $inc->total_cost, 2) }}</td>
                            @endif
                            <td class="px-6 py-3 text-xs">
                                @if ($inc->claim_status === 'none')
                                    <span class="text-gray-400">{{ $inc->is_claimable ? '—' : 'n/a' }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                        {{ match ($inc->claim_status) { 'paid' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-gray-200 text-gray-600', default => 'bg-amber-100 text-amber-700' } }}">{{ $inc->claim_status }}</span>
                                    <p class="text-[11px] text-gray-400 mt-1">{{ $symbol }}{{ number_format((float) $inc->claim_received, 2) }} / {{ $symbol }}{{ number_format((float) $inc->claim_amount, 2) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $inc->isPosted() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ $inc->status }}</span>
                                @if (! $inc->isPosted() && $inc->reverse_reason)
                                    <p class="text-[11px] text-gray-400 mt-1 max-w-[180px]">{{ $inc->reverse_reason }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap space-x-2">
                                @if ($inc->is_claimable)
                                    @can('stock-incidents.claim')
                                        @if (in_array($inc->claim_status, ['none', 'rejected'], true))
                                            <button type="button" wire:click="startClaim({{ $inc->id }}, 'file')" class="text-xs font-bold text-primary-600 hover:text-primary-800">File claim</button>
                                        @elseif (in_array($inc->claim_status, ['filed', 'partial'], true))
                                            <button type="button" wire:click="startClaim({{ $inc->id }}, 'pay')" class="text-xs font-bold text-emerald-700 hover:text-emerald-900">Record payment</button>
                                            <button type="button" wire:click="rejectClaim({{ $inc->id }})" wire:confirm="Mark this claim as rejected? The loss stays written off." class="text-xs font-bold text-gray-500 hover:text-gray-800">Rejected</button>
                                        @endif
                                    @endcan
                                @endif
                                @if ($inc->isPosted())
                                    @can('stock-incidents.reverse')
                                        <button type="button" wire:click="startReverse({{ $inc->id }})" class="text-xs font-bold text-amber-700 hover:text-amber-900">Reverse</button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canCost ? 7 : 6 }}" class="px-6 py-12 text-center text-sm text-gray-400">No incidents recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($incidents->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $incidents->links('livewire.admin.partials.pagination') }}</div>
        @endif
    </div>

    {{-- Claim modal --}}
    @if ($claiming)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">{{ $claimAction === 'file' ? 'File a courier claim' : 'Record compensation received' }}</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">{{ $claiming->number }} · {{ $claiming->product_name }} × {{ $claiming->quantity }} · {{ ucfirst((string) $claiming->courier) }}</p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                <input type="number" step="0.01" min="0" wire:model="claim_amount" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @error('claim_amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                @if ($claimAction === 'pay')
                    <label class="block text-xs font-bold text-gray-600 mb-1 mt-4">Received in account</label>
                    <select wire:model="claim_account_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select account</option>
                        @foreach ($accounts as $a) <option value="{{ $a->id }}">{{ $a->name }}</option> @endforeach
                    </select>
                    @error('claim_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                    <div class="grid grid-cols-2 gap-3 mt-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                            <input type="date" wire:model="claim_date" max="{{ now()->toDateString() }}" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @error('claim_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Reference</label>
                            <input type="text" wire:model="claim_ref" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        </div>
                    </div>
                @endif

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelClaim" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveClaim" wire:loading.attr="disabled" wire:target="saveClaim" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition disabled:opacity-60">Save</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Reverse modal --}}
    @if ($reversing)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reverse {{ $reversing->number }}?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    Use this when the parcel or product was found, or the incident was entered by mistake. Stock, the ledger entries (including any claim payments) and the order status are restored.
                </p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Reversal date</label>
                <input type="date" wire:model="reverseDate" max="{{ now()->toDateString() }}" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @error('reverseDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <label class="block text-xs font-bold text-gray-600 mb-1 mt-4">Reason</label>
                <textarea wire:model="reverseReason" rows="3" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('reverseReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelReverse" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Back</button>
                    <button type="button" wire:click="confirmReverse" wire:loading.attr="disabled" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-xl transition">Reverse incident</button>
                </div>
            </div>
        </div>
    @endif
</div>
