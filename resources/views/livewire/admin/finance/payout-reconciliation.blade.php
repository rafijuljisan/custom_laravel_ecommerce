<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-gray-900">Payout Reconciliation</h2>
            <p class="text-[11px] text-gray-500">1. Load payouts. 2. Check them. 3. Fix the problems. 4. Reconcile and post.</p>
        </div>
        @can('finance_settlements.create')
            <div class="flex gap-2">
                <button type="button" wire:click="fetchPayouts" wire:loading.attr="disabled"
                        class="px-4 py-2 text-xs font-bold rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-50 disabled:opacity-60">Load payouts</button>
                <button type="button" wire:click="checkNext" wire:loading.attr="disabled"
                        class="px-4 py-2 text-xs font-bold rounded-xl bg-primary-600 hover:bg-primary-700 text-white disabled:opacity-60">Check next 5</button>
            </div>
        @endcan
    </div>

    <p wire:loading class="text-xs text-gray-500">Working…</p>

    @if ($message !== '')
        @if (\Illuminate\Support\Str::startsWith($message, ['Loaded', 'Checked', 'Parcel ignored', 'The settlement form']))
            <p class="text-xs text-gray-700 bg-gray-50 border border-gray-100 rounded-xl px-3 py-2">{{ $message }}</p>
        @else
            <x-admin.action-alert :problems="[$message]" />
        @endif
    @endif

    @forelse ($checks as $check)
        @php
            $issues   = $check->issues ?? [];
            $blocking = collect($issues)->where('blocking', true)->count();
        @endphp
        <div wire:key="payout-check-{{ $check->id }}" class="border border-gray-100 rounded-2xl p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-sm font-bold text-gray-900">{{ $check->payment_id }} · ৳{{ number_format((float) $check->total, 2) }}</p>
                    <p class="text-[11px] text-gray-400">{{ $check->paid_at ?? '—' }}{{ $check->parcel_count ? ' · ' . $check->parcel_count . ' parcels' : '' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($check->check_error)
                        <span class="px-2 py-1 rounded-full text-[10px] font-bold bg-red-100 text-red-700">Check failed</span>
                    @elseif (! $check->checked_at)
                        <span class="px-2 py-1 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600">Not checked</span>
                    @elseif ($blocking > 0)
                        <span class="px-2 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">{{ $blocking }} to fix</span>
                    @else
                        <span class="px-2 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Ready to post</span>
                    @endif

                    @can('finance_settlements.create')
                        <button type="button" wire:click="check({{ $check->id }})" class="text-xs font-bold text-gray-500 hover:text-gray-900">Check again</button>
                        @if ($check->checked_at && ! $check->check_error && $blocking === 0)
                            <button type="button" wire:click="reconcile({{ $check->id }})" class="text-xs font-bold text-primary-600 hover:text-primary-800">Reconcile</button>
                        @endif
                    @endcan
                </div>
            </div>

            @if ($check->check_error)
                <x-admin.action-alert :problems="[$check->check_error]" />
            @endif

            @foreach ($issues as $issue)
                <div wire:key="issue-{{ $check->id }}-{{ $issue['consignment_id'] }}" class="rounded-xl bg-amber-50 border border-amber-100 p-3 space-y-1 text-xs">
                    <p class="font-black text-red-700 uppercase">{{ $issue['title'] }}</p>
                    <p class="text-gray-700">
                        CN <span class="font-mono">{{ $issue['consignment_id'] ?: '—' }}</span>
                        · Invoice {{ $issue['invoice'] ?: '—' }} · {{ $issue['recipient'] }} · {{ $issue['phone'] }} · COD ৳{{ number_format((float) $issue['cod'], 2) }}
                    </p>
                    <p class="font-bold text-red-700">What to do: {{ $issue['action'] }}</p>

                    @if ($issue['order_id'])
                        <a href="{{ route('admin.orders.show', $issue['order_id']) }}" target="_blank" class="font-bold text-primary-600 hover:underline">Open order #{{ $issue['order_number'] }} ↗</a>
                    @endif

                    @foreach ($issue['candidates'] as $candidate)
                        <a href="{{ route('admin.orders.show', $candidate['id']) }}" target="_blank" class="mr-2 font-bold text-primary-600 hover:underline">Same phone: #{{ $candidate['number'] }} ↗</a>
                    @endforeach

                    @if ($issue['can_ignore'])
                        @can('finance_settlements.create')
                            <div class="flex flex-wrap gap-2 pt-1">
                                <input type="text" wire:model="reasons.{{ $check->id }}" maxlength="200" placeholder="Reason, e.g. own return parcel"
                                       class="flex-1 min-w-[200px] rounded-xl border-gray-200 text-xs">
                                <button type="button" wire:click="ignore({{ $check->id }}, '{{ $issue['consignment_id'] }}')"
                                        class="px-3 py-2 rounded-xl bg-white border border-amber-300 text-amber-800 font-bold">Ignore parcel</button>
                            </div>
                        @endcan
                    @endif
                </div>
            @endforeach
        </div>
    @empty
        <p class="text-xs text-gray-500">No payouts waiting. Press "Load payouts" to fetch them.</p>
    @endforelse
</div>
