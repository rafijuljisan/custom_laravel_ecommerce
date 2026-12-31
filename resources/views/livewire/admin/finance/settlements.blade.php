<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Courier Settlements</h1>
            <p class="text-sm text-gray-500 mt-1">Enter each courier payout statement. Revenue, cost of goods and courier charges are recognised here.</p>
        </div>
        @can('finance_settlements.create')
            <button type="button" wire:click="startCreate"
                    class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                New Settlement
            </button>
        @endcan
    </div>

    <x-admin.flash-toast />

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
            <p class="text-xs font-bold text-gray-500">Steadfast current balance</p>
            @if ($steadfastBalance !== null)
                <p class="text-2xl font-black text-emerald-700">{{ $symbol }}{{ number_format($steadfastBalance, 2) }}</p>
                <p class="text-[11px] text-gray-400">Live balance from Steadfast, after its fees.</p>
            @else
                <p class="text-sm font-bold text-red-600">Balance unavailable</p>
                <p class="text-[11px] text-red-500">{{ $steadfastBalanceError }}</p>
            @endif
        </div>
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
            <p class="text-xs font-bold text-gray-500">Local delivered parcels awaiting settlement</p>
            <p class="text-2xl font-black {{ $amountOwed > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $symbol }}{{ number_format($amountOwed, 2) }}</p>
            <p class="text-[11px] text-gray-400">Gross order total for {{ $parcelsOwed }} delivered parcel(s) not on a posted settlement.</p>
        </div>
    </div>
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-sm font-bold text-gray-900">Recent Steadfast payouts</h2>
            <p class="text-[11px] text-gray-500 mt-1">First page from Steadfast (10 payments). Import a paid payout to reconcile its parcels.</p>
        </div>
        @if ($steadfastPaymentsError)
            <p class="px-5 py-4 text-xs text-red-600">Payments unavailable: {{ $steadfastPaymentsError }}</p>
        @elseif (count($steadfastPayments))
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-50">
                    <thead class="bg-gray-50/50"><tr>
                        <th class="px-5 py-3 text-left text-[11px] font-bold text-gray-400 uppercase">Payment</th>
                        <th class="px-5 py-3 text-right text-[11px] font-bold text-gray-400 uppercase">Total</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold text-gray-400 uppercase">Status</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold text-gray-400 uppercase">Paid at</th>
                        <th class="px-5 py-3"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach ($steadfastPayments as $payment)
                            <tr wire:key="steadfast-payment-{{ $payment['payment_id'] ?? $loop->index }}">
                                <td class="px-5 py-3 text-sm font-semibold text-gray-800">{{ $payment['payment_id'] ?? '—' }}</td>
                                <td class="px-5 py-3 text-sm text-right">{{ $symbol }}{{ number_format((float) ($payment['total'] ?? $payment['amount'] ?? 0), 2) }}</td>
                                <td class="px-5 py-3 text-sm">{{ $payment['status_label'] ?? '—' }}</td>
                                <td class="px-5 py-3 text-xs text-gray-500">{{ $payment['paid_at'] ?? '—' }}</td>
                                <td class="px-5 py-3 text-right">
                                    @if (strtolower((string) ($payment['status_label'] ?? '')) === 'paid')
                                        <button type="button" wire:click="importSteadfastPayout('{{ addslashes((string) ($payment['payment_id'] ?? '')) }}')" wire:loading.attr="disabled" class="text-xs font-bold text-primary-600 hover:text-primary-800">Reconcile</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="px-5 py-4 text-xs text-gray-500">No payout records returned.</p>
        @endif
    </div>
    @if ($paymentRequests->isNotEmpty())
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100">
                <h2 class="text-sm font-bold text-gray-900">Steadfast payout requests</h2>
                <p class="text-[11px] text-gray-500 mt-1">The latest 10 requests received by webhook.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-50">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="px-5 py-3 text-left text-[11px] font-bold text-gray-400 uppercase">Request</th>
                            <th class="px-5 py-3 text-right text-[11px] font-bold text-gray-400 uppercase">Amount</th>
                            <th class="px-5 py-3 text-left text-[11px] font-bold text-gray-400 uppercase">Method</th>
                            <th class="px-5 py-3 text-left text-[11px] font-bold text-gray-400 uppercase">Status</th>
                            <th class="px-5 py-3 text-left text-[11px] font-bold text-gray-400 uppercase">Note</th>
                            <th class="px-5 py-3 text-left text-[11px] font-bold text-gray-400 uppercase">Updated</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach ($paymentRequests as $request)
                            <tr wire:key="payment-request-{{ $request->id }}">
                                <td class="px-5 py-3 text-sm font-semibold text-gray-800">{{ $request->payment_request_id }}</td>
                                <td class="px-5 py-3 text-sm text-right whitespace-nowrap">{{ $request->amount !== null ? $symbol . number_format((float) $request->amount, 2) : '—' }}</td>
                                <td class="px-5 py-3 text-sm">{{ $request->method ?: '—' }}</td>
                                <td class="px-5 py-3 text-sm">{{ $request->status ?: '—' }}</td>
                                <td class="px-5 py-3 text-xs text-gray-500">{{ $request->note ?: '—' }}</td>
                                <td class="px-5 py-3 text-xs text-gray-500 whitespace-nowrap">{{ $request->updated_at->format('M j, Y h:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @unless ($showForm)
        @include('livewire.admin.finance.partials.settlement-alerts')
    @endunless

    <livewire:admin.finance.payout-reconciliation />

    {{-- New settlement form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">New Settlement</h2>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Courier</label>
                    <select wire:model.live="courier" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @foreach (config('finance.couriers') as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('courier') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Payout date</label>
                    <input type="date" wire:model="settlement_date" max="{{ now()->toDateString() }}"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('settlement_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Received in account</label>
                    <select wire:model="account_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select account</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Statement / payment ref.</label>
                    <input type="text" wire:model="statement_ref"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('statement_ref') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex flex-wrap items-end gap-3 mt-6">
                <div class="flex-1 min-w-[240px]">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Add a parcel (order no., consignment ID or tracking no.)</label>
                    <input type="text" wire:model="orderSearch" wire:keydown.enter="addOrder"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('orderSearch') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <button type="button" wire:click="addOrder" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Add parcel</button>
                <button type="button" wire:click="loadUnsettled" class="px-4 py-2.5 bg-white border border-primary-200 text-primary-700 text-sm font-bold rounded-xl hover:bg-primary-50 transition">Load all unpaid delivered parcels</button>
            </div>

            @if ($courier === 'steadfast')
                <div class="mt-4 p-4 rounded-2xl bg-primary-50/40 border border-primary-100">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="flex-1 min-w-[240px]">
                            <label class="block text-xs font-bold text-gray-600 mb-1">Import a Steadfast payout (payment ID)</label>
                            <input type="text" wire:model="payoutId" wire:keydown.enter="importSteadfastPayout" placeholder="e.g. SFC-32295295"
                                   class="w-full rounded-xl border-gray-200 text-sm font-mono focus:border-primary-500 focus:ring-primary-500">
                            @error('payoutId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <button type="button" wire:click="importSteadfastPayout" wire:loading.attr="disabled" wire:target="importSteadfastPayout"
                                class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-60">
                            <span wire:loading.remove wire:target="importSteadfastPayout">Import payout</span>
                            <span wire:loading wire:target="importSteadfastPayout">Importing…</span>
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-2">
                        Imports each parcel’s invoice and COD amount. Steadfast reports delivery and collection charges on the payout, so those actual aggregate deductions are recorded once at settlement level and checked against the payout total. No charges are invented or split across parcels.
                    </p>
                </div>
            @endif

            @error('lines') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror

            @if (count($lines))
                <div class="overflow-x-auto mt-5">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead>
                            <tr>
                                <th class="py-2 pr-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Parcel</th>
                                <th class="py-2 px-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Outcome</th>
                                <th class="py-2 px-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Collected</th>
                                <th class="py-2 px-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Delivery fee</th>
                                <th class="py-2 px-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">COD fee</th>
                                <th class="py-2 px-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Return fee</th>
                                <th class="py-2 pl-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach ($lines as $i => $line)
                                <tr wire:key="sline-{{ $line['order_id'] }}">
                                    <td class="py-3 pr-3 align-top">
                                        <p class="text-sm font-bold text-gray-900">{{ $line['order_number'] }}</p>
                                        <p class="text-[11px] text-gray-400">{{ $line['customer'] }} · {{ $symbol }}{{ number_format($line['total'], 2) }} · {{ $line['status'] }}</p>
                                        @if ($line['consignment'])
                                            <p class="text-[11px] text-gray-400">CN {{ $line['consignment'] }}</p>
                                        @endif
                                        @if ($line['legacy'])
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-amber-100 text-[10px] font-bold text-amber-700">Legacy: cost estimated, stock not deducted</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 align-top">
                                        <select wire:model.live="lines.{{ $i }}.outcome" class="w-36 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                            @foreach (config('finance.settlement_outcomes') as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-3 px-3 align-top">
                                        <input type="number" step="0.01" min="0" wire:model.live.debounce.500ms="lines.{{ $i }}.collected_amount"
                                               class="w-28 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                        @error('lines.' . $i . '.collected_amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </td>
                                    <td class="py-3 px-3 align-top">
                                        <input type="number" step="0.01" min="0" wire:model.live.debounce.500ms="lines.{{ $i }}.delivery_charge"
                                               class="w-24 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                    </td>
                                    <td class="py-3 px-3 align-top">
                                        <input type="number" step="0.01" min="0" wire:model.live.debounce.500ms="lines.{{ $i }}.cod_fee"
                                               class="w-24 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                    </td>
                                    <td class="py-3 px-3 align-top">
                                        <input type="number" step="0.01" min="0" wire:model.live.debounce.500ms="lines.{{ $i }}.return_charge"
                                               class="w-24 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                    </td>
                                    <td class="py-3 pl-3 align-top text-right">
                                        <button type="button" wire:click="removeLine({{ $i }})" class="text-gray-400 hover:text-red-500 text-lg leading-none">&times;</button>
                                    </td>
                                </tr>

                                @if ($line['outcome'] === 'partial')
                                    <tr wire:key="sline-items-{{ $line['order_id'] }}">
                                        <td colspan="7" class="pb-3">
                                            <div class="p-3 rounded-xl bg-gray-50 space-y-2">
                                                <p class="text-[11px] font-bold text-gray-500">How many of each item were delivered? The rest are treated as returned. Enter 0 if the whole parcel came back and only the courier charge was collected.</p>
                                                @foreach ($line['items'] as $j => $item)
                                                    <div class="flex items-center gap-3" wire:key="sline-item-{{ $line['order_id'] }}-{{ $j }}">
                                                        <span class="text-xs text-gray-700 flex-1">{{ \Illuminate\Support\Str::limit($item['name'], 60) }} (sent {{ $item['qty'] }})</span>
                                                        <input type="number" min="0" max="{{ $item['qty'] }}" wire:model="lines.{{ $i }}.items.{{ $j }}.delivered"
                                                               class="w-20 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                                    </div>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mt-5 p-4 rounded-xl bg-gray-50 text-sm text-gray-500">No parcels yet. Search for one above, or load all unpaid delivered parcels and remove any that are not on the statement.</p>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Payout-level deductions ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" wire:model.live.debounce.500ms="other_charge"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <p class="text-[11px] text-gray-400 mt-1">Steadfast due_bills plus charges; kept at payout level because the API does not provide parcel-level charges.</p>
                    @error('other_charge') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <input type="text" wire:model="notes"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($totals)
                <div class="mt-5 p-4 rounded-2xl bg-gray-50 flex flex-wrap items-center justify-between gap-3 text-xs text-gray-500">
                    <span>Collected <b class="text-gray-800">{{ $symbol }}{{ number_format($totals['collected'], 2) }}</b></span>
                    <span>Charges <b class="text-gray-800">{{ $symbol }}{{ number_format($totals['charges'], 2) }}</b></span>
                    <span>Other <b class="text-gray-800">{{ $symbol }}{{ number_format($totals['other'], 2) }}</b></span>
                    <span class="text-sm font-black {{ $totals['net'] < 0 ? 'text-red-600' : 'text-gray-900' }}">Net payout {{ $symbol }}{{ number_format($totals['net'], 2) }}</span>
                </div>
                <p class="text-[11px] text-gray-400 mt-2">Check that the net payout matches the amount the courier actually paid you.</p>
            @endif

            @include('livewire.admin.finance.partials.settlement-alerts')

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-60">
                    Post Settlement
                </button>
                <button type="button" wire:click="cancel"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Courier</label>
                <select wire:model.live="courierFilter" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All couriers</option>
                    @foreach (config('finance.couriers') as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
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
            <div class="text-right">
                <button type="button" wire:click="clearFilters" class="text-xs font-bold text-gray-500 hover:text-primary-600">Clear filters</button>
            </div>
        </div>
    </div>

    {{-- List --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Settlement</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Courier</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Parcels</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Collected</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Charges</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Net payout</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($settlements as $s)
                        <tr wire:key="settlement-{{ $s->id }}" class="hover:bg-gray-50/60 transition-colors {{ $s->isPosted() ? '' : 'opacity-60' }}">
                            <td class="px-6 py-3">
                                <p class="text-sm font-bold text-gray-900">{{ $s->number }}</p>
                                <p class="text-[11px] text-gray-400">{{ $s->settlement_date->format('M j, Y') }}{{ $s->statement_ref ? ' · ' . $s->statement_ref : '' }}</p>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ $s->courier_label }}<p class="text-[11px] text-gray-400">{{ $s->account?->name }}</p></td>
                            <td class="px-6 py-3 text-sm text-right text-gray-600">{{ $s->parcel_count }}</td>
                            <td class="px-6 py-3 text-sm text-right text-gray-600 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $s->total_collected, 2) }}</td>
                            <td class="px-6 py-3 text-sm text-right text-gray-600 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $s->total_charges, 2) }}</td>
                            <td class="px-6 py-3 text-sm font-black text-right text-gray-900 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $s->net_payout, 2) }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $s->isPosted() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ $s->status }}</span>
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                <button type="button" wire:click="view({{ $s->id }})" class="text-xs font-bold text-primary-600 hover:text-primary-800">View</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-12 text-center text-sm text-gray-400">No settlements yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($settlements->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $settlements->links('livewire.admin.partials.pagination') }}</div>
        @endif
    </div>

    {{-- Details modal --}}
    @if ($viewing)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-3xl max-h-[90vh] overflow-y-auto p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">{{ $viewing->number }} · {{ $viewing->courier_label }}</h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ $viewing->settlement_date->format('M j, Y') }}{{ $viewing->statement_ref ? ' · ' . $viewing->statement_ref : '' }}
                            · into {{ $viewing->account?->name ?? '—' }}{{ $viewing->creator ? ' · by ' . $viewing->creator->name : '' }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeView" class="text-gray-400 hover:text-gray-700 text-xl leading-none">&times;</button>
                </div>

                @if (! $viewing->isPosted())
                    <p class="mt-3 p-2.5 rounded-xl bg-gray-50 text-xs text-gray-600">Reversed: {{ $viewing->reverse_reason }}</p>
                @endif

                <table class="min-w-full mt-5 divide-y divide-gray-50">
                    <thead>
                        <tr>
                            <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Order</th>
                            <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Outcome</th>
                            <th class="py-2 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Collected</th>
                            <th class="py-2 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Charges</th>
                            <th class="py-2 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Net</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach ($viewing->lines as $line)
                            <tr>
                                <td class="py-2 text-sm font-semibold text-gray-800">{{ $line->order_number }}</td>
                                <td class="py-2 text-sm text-gray-600">{{ config('finance.settlement_outcomes.' . $line->outcome, $line->outcome) }}</td>
                                <td class="py-2 text-sm text-right text-gray-600">{{ number_format((float) $line->collected_amount, 2) }}</td>
                                <td class="py-2 text-sm text-right text-gray-600">{{ number_format($line->charges, 2) }}</td>
                                <td class="py-2 text-sm font-bold text-right text-gray-900">{{ number_format($line->net, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-3 text-right text-xs text-gray-500 space-y-0.5">
                    <p>Collected {{ $symbol }}{{ number_format((float) $viewing->total_collected, 2) }}</p>
                    @if ((float) $viewing->other_charge > 0)
                        <p>Other deductions {{ $symbol }}{{ number_format((float) $viewing->other_charge, 2) }}</p>
                    @endif
                    <p class="text-sm font-black text-gray-900">Net payout {{ $symbol }}{{ number_format((float) $viewing->net_payout, 2) }}</p>
                </div>

                @if ($viewing->isPosted())
                    @can('finance_settlements.reverse')
                        <div class="flex justify-end mt-6">
                            <button type="button" wire:click="startReverse({{ $viewing->id }})" class="px-4 py-2.5 bg-white border border-amber-200 text-amber-700 text-sm font-bold rounded-xl hover:bg-amber-50 transition">Reverse settlement</button>
                        </div>
                    @endcan
                @endif
            </div>
        </div>
    @endif

    {{-- Reverse modal --}}
    @if ($reversing)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reverse {{ $reversing->number }}?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    Every revenue, cost and payout entry is reversed on the date below, and the parcels return to awaiting payout.
                </p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Reversal date</label>
                <input type="date" wire:model="reverseDate" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @error('reverseDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <label class="block text-xs font-bold text-gray-600 mb-1 mt-4">Reason</label>
                <textarea wire:model="reverseReason" rows="3" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('reverseReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelReverse" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Back</button>
                    <button type="button" wire:click="confirmReverse" wire:loading.attr="disabled" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-xl transition">Reverse Settlement</button>
                </div>
            </div>
        </div>
    @endif
</div>
