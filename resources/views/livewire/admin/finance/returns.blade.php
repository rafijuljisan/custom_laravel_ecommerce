<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Returns</h1>
        <p class="text-sm text-gray-500 mt-1">Parcels that came back. Mark each unit as Restock (goes back on the shelf) or Damaged (written off as a loss).</p>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Needs attention --}}
    @if ($issues->isNotEmpty())
        <div class="bg-white rounded-3xl border border-amber-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-amber-100 bg-amber-50/50">
                <h2 class="text-sm font-bold text-amber-800">Needs attention ({{ $issues->count() }})</h2>
            </div>
            <div class="divide-y divide-gray-50">
                @foreach ($issues as $issue)
                    <div wire:key="issue-{{ $issue->id }}" class="px-6 py-3 flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <a href="{{ route('admin.orders.show', $issue->order_id) }}" class="text-sm font-bold text-gray-900 hover:text-primary-600">
                                {{ $issue->order?->order_number ?? 'Order #' . $issue->order_id }}
                            </a>
                            <p class="text-xs text-gray-500">{{ $issue->status === 'error' ? 'Costing failed: ' . $issue->error_message : $issue->attention_note }}</p>
                        </div>
                        <div class="whitespace-nowrap">
                            @can('finance_returns.process')
                                @if ($issue->status === 'error')
                                    <button type="button" wire:click="retry({{ $issue->id }})" class="text-xs font-bold text-primary-600 hover:text-primary-800">Retry</button>
                                @else
                                    <button type="button" wire:click="dismissNote({{ $issue->id }})" class="text-xs font-bold text-gray-500 hover:text-gray-700">Dismiss</button>
                                @endif
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Waiting for a decision --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100">
            <h2 class="text-base font-bold text-gray-900">Waiting for a decision</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Order</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Units waiting</th>
                        @if ($canCost)
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Cost</th>
                        @endif
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($pending as $finance)
                        @php $waiting = $finance->items->filter(fn ($i) => $i->pendingUnits() > 0); @endphp
                        <tr wire:key="return-{{ $finance->id }}" class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-3">
                                <a href="{{ route('admin.orders.show', $finance->order_id) }}" class="text-sm font-bold text-gray-900 hover:text-primary-600">
                                    {{ $finance->order?->order_number ?? 'Order #' . $finance->order_id }}
                                </a>
                                <p class="text-[11px] text-gray-400">{{ $finance->order?->customer_name }}{{ $finance->order?->courier ? ' · ' . ucfirst($finance->order->courier) : '' }}</p>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-700">
                                @foreach ($waiting as $item)
                                    <p>{{ $item->pendingUnits() }} × {{ \Illuminate\Support\Str::limit($item->product_name, 50) }}</p>
                                @endforeach
                            </td>
                            @if ($canCost)
                                <td class="px-6 py-3 text-sm text-right text-gray-700 whitespace-nowrap">
                                    {{ $symbol }}{{ number_format($waiting->sum(fn ($i) => $i->pendingUnits() * (float) $i->unit_cost), 2) }}
                                </td>
                            @endif
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                @can('finance_returns.process')
                                    <button type="button" wire:click="restockAll({{ $finance->id }})"
                                            wire:confirm="Return everything to stock as good condition?"
                                            class="text-xs font-bold text-emerald-600 hover:text-emerald-800 mr-3">Restock all</button>
                                    <button type="button" wire:click="startProcess({{ $finance->id }})"
                                            class="text-xs font-bold text-primary-600 hover:text-primary-800">Process…</button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canCost ? 4 : 3 }}" class="px-6 py-12 text-center text-sm text-gray-400">No returns are waiting. Cancelled or returned parcels appear here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pending->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $pending->links() }}</div>
        @endif
    </div>

    {{-- Process modal --}}
    @if ($processing)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6">
                <h3 class="text-base font-bold text-gray-900">Process return: {{ $processing->order?->order_number ?? 'Order #' . $processing->order_id }}</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Split each item between good stock and damaged. Anything you leave at 0 stays waiting.</p>

                @error('decisions') <div class="mb-3 p-2.5 rounded-xl bg-red-50 text-xs font-semibold text-red-700">{{ $message }}</div> @enderror

                <div class="space-y-4">
                    @foreach ($processing->items as $item)
                        @if ($item->pendingUnits() > 0)
                            <div wire:key="proc-{{ $item->id }}" class="p-3 rounded-2xl bg-gray-50">
                                <p class="text-sm font-bold text-gray-900">{{ \Illuminate\Support\Str::limit($item->product_name, 55) }}</p>
                                <p class="text-[11px] text-gray-400 mb-2">{{ $item->pendingUnits() }} waiting</p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-600 mb-1">Restock (good)</label>
                                        <input type="number" min="0" max="{{ $item->pendingUnits() }}" wire:model="decisions.{{ $item->id }}.restock"
                                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                        @error('decisions.' . $item->id . '.restock') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-600 mb-1">Damaged (loss)</label>
                                        <input type="number" min="0" max="{{ $item->pendingUnits() }}" wire:model="decisions.{{ $item->id }}.damaged"
                                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                        @error('decisions.' . $item->id . '.damaged') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelProcess" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveReturn" wire:loading.attr="disabled" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Save Decision</button>
                </div>
            </div>
        </div>
    @endif
</div>
