<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Financial Periods</h1>
            <p class="text-sm text-gray-500 mt-1">Closing a period locks it. Later corrections are posted as adjustments in an open period.</p>
        </div>
        @can('finance_periods.create')
            <button type="button" wire:click="startCreate"
                    class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                Add Period
            </button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Create form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-1">New Period</h2>
            <p class="text-xs text-gray-400 mb-5">Monthly periods are created automatically with the first entry. Use this for custom ranges.</p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Name</label>
                    <input type="text" wire:model="name" placeholder="e.g. Q4 2026"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Starts On</label>
                    <input type="date" wire:model="starts_on"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('starts_on') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Ends On</label>
                    <input type="date" wire:model="ends_on"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('ends_on') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <textarea wire:model="notes" rows="2"
                              class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    Create Period
                </button>
                <button type="button" wire:click="cancel"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">
                    Cancel
                </button>
            </div>
        </div>
    @endif

    {{-- List --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Period</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Range</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Entries</th>
                        @if ($canSeeProfit)
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Net Result</th>
                        @endif
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($periods as $period)
                        @php
                            $row = $summary[$period->id] ?? ['entries' => 0, 'net' => 0];
                        @endphp
                        <tr wire:key="period-{{ $period->id }}" class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-gray-900">{{ $period->name }}</p>
                                @if ($period->notes)
                                    <p class="text-[11px] text-gray-400 mt-0.5">{{ \Illuminate\Support\Str::limit($period->notes, 60) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs font-medium text-gray-500">
                                {{ $period->starts_on->format('M j, Y') }} – {{ $period->ends_on->format('M j, Y') }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">{{ number_format($row['entries']) }}</td>
                            @if ($canSeeProfit)
                                <td class="px-6 py-4 text-sm font-black text-right {{ $row['net'] < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ $symbol }}{{ number_format($row['net'], 2) }}
                                </td>
                            @endif
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                    {{ $period->isOpen() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $period->status }}
                                </span>
                                @if ($period->isClosed() && $period->closed_at)
                                    <p class="text-[10px] text-gray-400 mt-1">
                                        {{ $period->closed_at->format('M j, Y') }}{{ $period->closedBy ? ' by ' . $period->closedBy->name : '' }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @if ($period->isOpen())
                                    @can('finance_periods.close')
                                        @if ($period->ends_on->lte(today()))
                                            <button type="button" wire:click="close({{ $period->id }})"
                                                    wire:confirm="Close and lock {{ $period->name }}? Entries in it can no longer be added."
                                                    class="text-xs font-bold text-primary-600 hover:text-primary-800">Close period</button>
                                        @else
                                            <span class="text-[11px] text-gray-400">Ends {{ $period->ends_on->format('M j') }}</span>
                                        @endif
                                    @endcan
                                @else
                                    @can('finance_periods.reopen')
                                        <button type="button" wire:click="startReopen({{ $period->id }})"
                                                class="text-xs font-bold text-amber-600 hover:text-amber-800">Reopen</button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canSeeProfit ? 6 : 5 }}" class="px-6 py-12 text-center text-sm text-gray-400">
                                No periods yet. The first ledger entry creates its month automatically.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($periods->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $periods->links() }}</div>
        @endif
    </div>

    {{-- Reopen modal --}}
    @if ($reopeningId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reopen this period?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    Reopening lets entries be posted again. Any profit already distributed for this period will not update itself, so use this sparingly.
                </p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Reason</label>
                <textarea wire:model="reopenReason" rows="3"
                          class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('reopenReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelReopen"
                            class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="reopen" wire:loading.attr="disabled"
                            class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-xl transition">Reopen Period</button>
                </div>
            </div>
        </div>
    @endif
</div>
