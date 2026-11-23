<div class="space-y-5">

    {{-- ============================================================
         Header
    ============================================================ --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Order Confirmations</h1>
            <p class="text-xs text-slate-500 mt-1">
                Who moved orders from Pending, On Hold or Scheduled into Processing, and how those orders ended up.
                Showing <span class="font-bold text-slate-700">{{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }}</span>
                to <span class="font-bold text-slate-700">{{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</span>
                ({{ $days }} {{ \Illuminate\Support\Str::plural('day', $days) }}, Dhaka time).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="exportSummary" wire:loading.attr="disabled" wire:target="exportSummary"
                class="inline-flex items-center gap-1 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition disabled:opacity-60">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                <span wire:loading.remove wire:target="exportSummary">Export Summary</span>
                <span wire:loading wire:target="exportSummary">Exporting…</span>
            </button>
            <button type="button" wire:click="exportDetails" wire:loading.attr="disabled" wire:target="exportDetails"
                class="inline-flex items-center gap-1 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition disabled:opacity-60">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                <span wire:loading.remove wire:target="exportDetails">Export Orders</span>
                <span wire:loading wire:target="exportDetails">Exporting…</span>
            </button>
            <a href="{{ route('admin.orders') }}"
               class="inline-flex items-center gap-1 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition">
                ← Back to Orders
            </a>
        </div>
    </div>

    {{-- ============================================================
         Period + grouping
    ============================================================ --}}
    @php
        $selectClass = 'w-full h-10 px-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
        $labelClass  = 'block text-[11px] font-bold text-slate-500 mb-1';
    @endphp

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-4">

        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ($ranges as $key => $label)
                <button type="button" wire:key="range-{{ $key }}" wire:click="setRange('{{ $key }}')"
                    class="h-9 px-3 rounded-lg border text-xs font-bold transition
                           {{ $range === $key ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    {{ $label }}
                </button>
            @endforeach

            <div class="flex items-center gap-2 sm:ml-auto">
                <input type="date" wire:model.live="dateFrom"
                    class="h-9 px-3 rounded-lg border text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500
                           {{ $range === 'custom' ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 bg-white' }}">
                <span class="text-xs text-slate-400">to</span>
                <input type="date" wire:model.live="dateTo"
                    class="h-9 px-3 rounded-lg border text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500
                           {{ $range === 'custom' ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 bg-white' }}">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Group by</span>
            <div class="inline-flex gap-1 bg-slate-50 rounded-xl border border-slate-200 p-1">
                @foreach ($groups as $key => $label)
                    <button type="button" wire:key="group-{{ $key }}" wire:click="setGroup('{{ $key }}')"
                        class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $group === $key ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-500 hover:bg-white' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @if ($activeFilters > 0)
                <button type="button" wire:click="resetFilters"
                    class="ml-auto text-xs font-bold text-red-500 hover:text-red-700 transition">
                    Clear {{ $activeFilters }} {{ \Illuminate\Support\Str::plural('filter', $activeFilters) }}
                </button>
            @endif
        </div>

        {{-- Filters --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3 border-t border-slate-100">
            <div>
                <label class="{{ $labelClass }}">Staff</label>
                <select wire:model.live="staffId" class="{{ $selectClass }}">
                    <option value="">All staff</option>
                    @foreach ($staffOptions as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Confirmed from</label>
                <select wire:model.live="fromStatus" class="{{ $selectClass }}">
                    <option value="">Any status</option>
                    @foreach (\App\Models\Order::CONFIRMABLE_FROM as $s)
                        <option value="{{ $s }}">{{ \App\Models\Order::STATUS_META[$s]['label'] ?? $s }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Order outcome (current status)</label>
                <select wire:model.live="outcome" class="{{ $selectClass }}">
                    <option value="">Any outcome</option>
                    @foreach ($outcomes as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Courier</label>
                <select wire:model.live="courierFilter" class="{{ $selectClass }}">
                    <option value="">All couriers</option>
                    @foreach ($couriers as $c)
                        <option value="{{ $c }}">{{ $c === 'direct' ? 'Direct delivery' : ucfirst($c) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Payment method</label>
                <select wire:model.live="paymentMethod" class="{{ $selectClass }}">
                    <option value="">All methods</option>
                    @foreach ($methodOptions as $m)
                        <option value="{{ $m }}">{{ ucfirst($m) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Sales channel</label>
                <select wire:model.live="channel" class="{{ $selectClass }}">
                    <option value="">All channels</option>
                    @foreach ($channels as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Traffic source</label>
                <select wire:model.live="source" class="{{ $selectClass }}">
                    <option value="">All sources</option>
                    @foreach ($sources as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
                    @endforeach
                    <option value="unknown">Unknown (not tracked)</option>
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Shipping zone</label>
                <select wire:model.live="zone" class="{{ $selectClass }}">
                    <option value="">All zones</option>
                    @foreach ($zoneOptions as $z)
                        <option value="{{ $z->id }}">{{ $z->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Min amount (৳)</label>
                <input type="number" min="0" step="1" wire:model.live.debounce.500ms="minAmount" placeholder="0" class="{{ $selectClass }}">
            </div>

            <div>
                <label class="{{ $labelClass }}">Max amount (৳)</label>
                <input type="number" min="0" step="1" wire:model.live.debounce.500ms="maxAmount" placeholder="No limit" class="{{ $selectClass }}">
            </div>

            <div class="sm:col-span-2">
                <label class="{{ $labelClass }}">Search (order no, name, phone)</label>
                <input type="text" wire:model.live.debounce.400ms="search" placeholder="Search confirmed orders…" autocomplete="off" class="{{ $selectClass }}">
            </div>
        </div>
    </div>

    {{-- ============================================================
         Summary cards
    ============================================================ --}}
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Orders confirmed</p>
            <div class="flex items-baseline gap-2 mt-1">
                <p class="text-2xl font-extrabold text-slate-900">{{ number_format($totals['count']) }}</p>
                @if ($previous && $previous['delta_pct'] !== null)
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $previous['delta_pct'] >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                        {{ $previous['delta_pct'] >= 0 ? '↑' : '↓' }} {{ abs($previous['delta_pct']) }}%
                    </span>
                @endif
            </div>
            <p class="text-[10px] text-slate-400 mt-1">
                @if ($previous)
                    vs {{ number_format($previous['count']) }} ({{ $previous['label'] }})
                @else
                    All time
                @endif
            </p>
        </div>

        <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Confirmed value</p>
            <p class="text-2xl font-extrabold text-primary-700 mt-1">৳ {{ number_format($totals['amount'], 0) }}</p>
            <p class="text-[10px] text-slate-400 mt-1">
                @if ($previous)
                    vs ৳ {{ number_format($previous['amount'], 0) }} before
                @else
                    Total order value
                @endif
            </p>
        </div>

        <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Average per day</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totals['avg_per_day'] ?? '—' }}</p>
            <p class="text-[10px] text-slate-400 mt-1">{{ count($staff) }} {{ \Illuminate\Support\Str::plural('staff member', count($staff)) }} confirmed orders</p>
        </div>

        <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Avg. time to confirm</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $this->formatMinutes($totals['avg_wait']) }}</p>
            <p class="text-[10px] text-slate-400 mt-1">Order placed → confirmed</p>
        </div>

        <div class="bg-white rounded-xl p-3.5 border border-emerald-200 shadow-sm">
            <p class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider">Delivered</p>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($totals['delivered']) }}</p>
            <p class="text-[10px] text-slate-400 mt-1">Success {{ $totals['success_pct'] !== null ? $totals['success_pct'] . '%' : '—' }}</p>
        </div>

        <div class="bg-white rounded-xl p-3.5 border border-orange-200 shadow-sm">
            <p class="text-[10px] font-bold text-orange-700 uppercase tracking-wider">Returned / RTO</p>
            <p class="text-2xl font-extrabold text-orange-700 mt-1">{{ number_format($totals['returned']) }}</p>
            <p class="text-[10px] text-slate-400 mt-1">RTO {{ $totals['rto_pct'] !== null ? $totals['rto_pct'] . '%' : '—' }}</p>
        </div>

        <div class="bg-white rounded-xl p-3.5 border border-rose-200 shadow-sm">
            <p class="text-[10px] font-bold text-rose-700 uppercase tracking-wider">Cancelled / Lost</p>
            <p class="text-2xl font-extrabold text-rose-700 mt-1">{{ number_format($totals['cancelled']) }}</p>
            <p class="text-[10px] text-slate-400 mt-1">After being confirmed</p>
        </div>

        <div class="bg-white rounded-xl p-3.5 border border-blue-200 shadow-sm">
            <p class="text-[10px] font-bold text-blue-700 uppercase tracking-wider">Still in progress</p>
            <p class="text-2xl font-extrabold text-blue-700 mt-1">{{ number_format($totals['active']) }}</p>
            <p class="text-[10px] text-slate-400 mt-1">Not delivered, returned or cancelled yet</p>
        </div>
    </section>

    {{-- ============================================================
         Period table (daily / weekly / monthly / yearly)
    ============================================================ --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-black text-gray-900">{{ $groupLabel }} report</h2>
            <span class="text-[11px] text-gray-400">{{ count($trend) }} {{ \Illuminate\Support\Str::plural('row', count($trend)) }}</span>
        </div>

        <div class="overflow-x-auto max-h-[28rem] overflow-y-auto">
            <table class="min-w-full text-xs">
                <thead class="sticky top-0 bg-gray-50 z-10">
                    <tr class="text-gray-500 uppercase tracking-wider text-[10px]">
                        <th class="px-4 py-2.5 text-left font-bold">Period</th>
                        <th class="px-3 py-2.5 text-left font-bold w-40">Volume</th>
                        <th class="px-3 py-2.5 text-right font-bold">Confirmed</th>
                        <th class="px-3 py-2.5 text-right font-bold">Delivered</th>
                        <th class="px-3 py-2.5 text-right font-bold">Returned</th>
                        <th class="px-3 py-2.5 text-right font-bold">Cancelled</th>
                        <th class="px-3 py-2.5 text-right font-bold">In progress</th>
                        <th class="px-3 py-2.5 text-right font-bold">Success</th>
                        <th class="px-3 py-2.5 text-right font-bold">RTO %</th>
                        <th class="px-3 py-2.5 text-right font-bold">Avg. confirm</th>
                        <th class="px-4 py-2.5 text-right font-bold">Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($trend as $row)
                        @php $empty = $row['count'] === 0; @endphp
                        <tr wire:key="trend-{{ $row['key'] }}" class="{{ $empty ? 'text-gray-300' : 'hover:bg-gray-50' }} transition-colors">
                            <td class="px-4 py-2.5 font-bold whitespace-nowrap {{ $empty ? '' : 'text-gray-800' }}">{{ $row['label'] }}</td>
                            <td class="px-3 py-2.5">
                                <div class="h-1.5 w-32 rounded-full bg-gray-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ round($row['count'] / $trendMax * 100) }}%"></div>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-right font-black {{ $empty ? '' : 'text-gray-900' }}">{{ number_format($row['count']) }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold {{ $empty ? '' : 'text-emerald-700' }}">{{ number_format($row['delivered']) }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold {{ $empty ? '' : 'text-orange-700' }}">{{ number_format($row['returned']) }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold {{ $empty ? '' : 'text-rose-700' }}">{{ number_format($row['cancelled']) }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold {{ $empty ? '' : 'text-blue-700' }}">{{ number_format($row['active']) }}</td>
                            <td class="px-3 py-2.5 text-right font-bold {{ $empty ? '' : 'text-gray-700' }}">{{ $row['success_pct'] !== null ? $row['success_pct'] . '%' : '—' }}</td>
                            <td class="px-3 py-2.5 text-right font-bold {{ ($row['rto_pct'] ?? 0) >= 30 ? 'text-red-600' : ($empty ? '' : 'text-gray-700') }}">{{ $row['rto_pct'] !== null ? $row['rto_pct'] . '%' : '—' }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold {{ $empty ? '' : 'text-gray-700' }}">{{ $this->formatMinutes($row['avg_wait']) }}</td>
                            <td class="px-4 py-2.5 text-right font-black font-mono {{ $empty ? '' : 'text-gray-900' }}">৳{{ number_format($row['amount'], 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="px-6 py-14 text-center text-gray-500 font-medium">No confirmations match these filters.</td></tr>
                    @endforelse
                </tbody>
                @if (count($trend) > 0)
                    <tfoot class="bg-gray-50 border-t border-gray-200">
                        <tr class="font-black text-gray-900">
                            <td class="px-4 py-2.5">Total</td>
                            <td></td>
                            <td class="px-3 py-2.5 text-right">{{ number_format($totals['count']) }}</td>
                            <td class="px-3 py-2.5 text-right text-emerald-700">{{ number_format($totals['delivered']) }}</td>
                            <td class="px-3 py-2.5 text-right text-orange-700">{{ number_format($totals['returned']) }}</td>
                            <td class="px-3 py-2.5 text-right text-rose-700">{{ number_format($totals['cancelled']) }}</td>
                            <td class="px-3 py-2.5 text-right text-blue-700">{{ number_format($totals['active']) }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $totals['success_pct'] !== null ? $totals['success_pct'] . '%' : '—' }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $totals['rto_pct'] !== null ? $totals['rto_pct'] . '%' : '—' }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $this->formatMinutes($totals['avg_wait']) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">৳{{ number_format($totals['amount'], 0) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- ============================================================
         Staff leaderboard
    ============================================================ --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100">
            <h2 class="text-sm font-black text-gray-900">Staff report</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead>
                    <tr class="bg-gray-50 text-gray-500 uppercase tracking-wider text-[10px]">
                        <th class="px-4 py-2.5 text-left font-bold">#</th>
                        <th class="px-3 py-2.5 text-left font-bold">Staff</th>
                        <th class="px-3 py-2.5 text-right font-bold">Confirmed</th>
                        <th class="px-3 py-2.5 text-right font-bold">Share</th>
                        <th class="px-3 py-2.5 text-right font-bold">Active days</th>
                        <th class="px-3 py-2.5 text-right font-bold">Avg / day</th>
                        <th class="px-3 py-2.5 text-right font-bold">Delivered</th>
                        <th class="px-3 py-2.5 text-right font-bold">Returned</th>
                        <th class="px-3 py-2.5 text-right font-bold">Cancelled</th>
                        <th class="px-3 py-2.5 text-right font-bold">In progress</th>
                        <th class="px-3 py-2.5 text-right font-bold">Success</th>
                        <th class="px-3 py-2.5 text-right font-bold">RTO %</th>
                        <th class="px-3 py-2.5 text-right font-bold">Avg. confirm</th>
                        <th class="px-4 py-2.5 text-right font-bold">Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($staff as $row)
                        @php
                            $link = $row['id']
                                ? route('admin.orders', array_filter(['confirmed' => $row['id'], 'cfrom' => $from, 'cto' => $to]))
                                : null;
                            $initials = strtoupper(substr($row['name'], 0, 1)) . strtoupper(substr(strrchr($row['name'], ' ') ?: '', 1, 1));
                            $share = $totals['count'] > 0 ? round($row['count'] / $totals['count'] * 100, 1) : 0;
                        @endphp
                        <tr wire:key="staff-{{ $row['id'] }}" class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-3 text-gray-400 font-bold">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-full bg-primary-100 text-primary-700 font-bold flex items-center justify-center text-[11px] shrink-0">{{ $initials }}</span>
                                    <div class="min-w-0">
                                        @if ($row['id'])
                                            <button type="button" wire:click="$set('staffId', '{{ $row['id'] }}')"
                                                class="font-bold text-gray-800 hover:text-primary-600 hover:underline text-left" title="Filter this report by {{ $row['name'] }}">{{ $row['name'] }}</button>
                                        @else
                                            <span class="font-bold text-gray-500">{{ $row['name'] }}</span>
                                        @endif
                                        @if ($link)
                                            <a href="{{ $link }}" class="block text-[10px] font-semibold text-primary-600 hover:underline">Open orders ↗</a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-right font-black text-gray-900">{{ number_format($row['count']) }}</td>
                            <td class="px-3 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <div class="h-1.5 w-14 rounded-full bg-gray-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-primary-500" style="width: {{ min(100, $share) }}%"></div>
                                    </div>
                                    <span class="font-semibold text-gray-600 w-10">{{ $share }}%</span>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-right font-semibold text-gray-700">{{ number_format($row['days']) }}</td>
                            <td class="px-3 py-3 text-right font-semibold text-gray-700">{{ $row['per_day'] ?? '—' }}</td>
                            <td class="px-3 py-3 text-right font-semibold text-emerald-700">{{ number_format($row['delivered']) }}</td>
                            <td class="px-3 py-3 text-right font-semibold text-orange-700">{{ number_format($row['returned']) }}</td>
                            <td class="px-3 py-3 text-right font-semibold text-rose-700">{{ number_format($row['cancelled']) }}</td>
                            <td class="px-3 py-3 text-right font-semibold text-blue-700">{{ number_format($row['active']) }}</td>
                            <td class="px-3 py-3 text-right font-bold text-gray-700">{{ $row['success_pct'] !== null ? $row['success_pct'] . '%' : '—' }}</td>
                            <td class="px-3 py-3 text-right font-black {{ ($row['rto_pct'] ?? 0) >= 30 ? 'text-red-600' : 'text-gray-700' }}">{{ $row['rto_pct'] !== null ? $row['rto_pct'] . '%' : '—' }}</td>
                            <td class="px-3 py-3 text-right font-semibold text-gray-700">{{ $this->formatMinutes($row['avg_wait']) }}</td>
                            <td class="px-4 py-3 text-right font-black font-mono text-gray-900">৳{{ number_format($row['amount'], 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="14" class="px-6 py-14 text-center text-gray-500 font-medium">No confirmations match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="px-4 py-2 text-[10px] text-gray-400">
            Click a name to filter this report. Success = delivered ÷ (delivered + returned + cancelled). RTO is red at 30% or more.
            Active days = days with at least one confirmation. Outcome uses each order's current status.
        </p>
    </div>

    {{-- ============================================================
         Staff × period matrix
    ============================================================ --}}
    @if ($matrix)
        @php
            $colTotals = [];
            foreach ($matrix['keys'] as $k) {
                $colTotals[$k] = 0;
                foreach ($matrix['cells'] as $cells) { $colTotals[$k] += $cells[$k] ?? 0; }
            }
            $cellMax = max(1, ...array_merge(...array_map('array_values', $matrix['cells'])));
        @endphp
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100">
                <h2 class="text-sm font-black text-gray-900">Who confirmed how many, per {{ strtolower(rtrim($groupLabel, 'ly')) === 'dai' ? 'day' : ($group === 'week' ? 'week' : ($group === 'month' ? 'month' : 'year')) }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 text-[10px] uppercase tracking-wider">
                            <th class="px-4 py-2.5 text-left font-bold sticky left-0 bg-gray-50 z-10">Staff</th>
                            @foreach ($matrix['keys'] as $k)
                                <th class="px-2 py-2.5 text-center font-bold whitespace-nowrap" title="{{ $this->bucketLabel($k) }}">
                                    @if ($group === 'day') {{ substr($k, 8, 2) }}/{{ substr($k, 5, 2) }}
                                    @elseif ($group === 'week') {{ substr($k, 5) }}
                                    @elseif ($group === 'month') {{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $k)->format('M y') }}
                                    @else {{ $k }}
                                    @endif
                                </th>
                            @endforeach
                            <th class="px-3 py-2.5 text-right font-bold">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($staff as $row)
                            @php $cells = $matrix['cells'][$row['id']] ?? []; @endphp
                            <tr wire:key="matrix-{{ $row['id'] }}">
                                <td class="px-4 py-2 font-bold text-gray-800 whitespace-nowrap sticky left-0 bg-white">{{ $row['name'] }}</td>
                                @foreach ($matrix['keys'] as $k)
                                    @php $v = $cells[$k] ?? 0; @endphp
                                    <td class="px-2 py-2 text-center font-semibold {{ $v === 0 ? 'text-gray-300' : 'text-gray-800' }}"
                                        @if ($v > 0) style="background-color: rgba(16, 185, 129, {{ round(0.08 + 0.32 * $v / $cellMax, 2) }})" @endif>
                                        {{ $v }}
                                    </td>
                                @endforeach
                                <td class="px-3 py-2 text-right font-black text-gray-900">{{ number_format($row['count']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 border-t border-gray-200">
                        <tr class="font-black text-gray-900">
                            <td class="px-4 py-2 sticky left-0 bg-gray-50">Total</td>
                            @foreach ($matrix['keys'] as $k)
                                <td class="px-2 py-2 text-center">{{ $colTotals[$k] }}</td>
                            @endforeach
                            <td class="px-3 py-2 text-right">{{ number_format($totals['count']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @elseif (count($trend) > $matrixMax)
        <p class="text-xs text-gray-400 bg-white rounded-2xl border border-gray-100 px-4 py-3">
            The staff × period grid is hidden because this range has more than {{ $matrixMax }} periods. Choose Weekly, Monthly or Yearly, or a shorter range, to see it.
        </p>
    @endif

    {{-- ============================================================
         Confirmed-from + hour of day
    ============================================================ --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100">
                <h2 class="text-sm font-black text-gray-900">Confirmed from which status</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 uppercase tracking-wider text-[10px]">
                            <th class="px-4 py-2 text-left font-bold">From</th>
                            <th class="px-3 py-2 text-right font-bold">Confirmed</th>
                            <th class="px-3 py-2 text-right font-bold">Delivered</th>
                            <th class="px-3 py-2 text-right font-bold">Returned</th>
                            <th class="px-3 py-2 text-right font-bold">Cancelled</th>
                            <th class="px-3 py-2 text-right font-bold">Success</th>
                            <th class="px-4 py-2 text-right font-bold">Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($fromStatusRows as $row)
                            <tr wire:key="from-{{ $row['key'] }}">
                                <td class="px-4 py-2.5 font-bold text-gray-800">{{ $row['label'] }}</td>
                                <td class="px-3 py-2.5 text-right font-black text-gray-900">{{ number_format($row['count']) }}</td>
                                <td class="px-3 py-2.5 text-right font-semibold text-emerald-700">{{ number_format($row['delivered']) }}</td>
                                <td class="px-3 py-2.5 text-right font-semibold text-orange-700">{{ number_format($row['returned']) }}</td>
                                <td class="px-3 py-2.5 text-right font-semibold text-rose-700">{{ number_format($row['cancelled']) }}</td>
                                <td class="px-3 py-2.5 text-right font-bold text-gray-700">{{ $row['success_pct'] !== null ? $row['success_pct'] . '%' : '—' }}</td>
                                <td class="px-4 py-2.5 text-right font-black font-mono text-gray-900">৳{{ number_format($row['amount'], 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-gray-400">No data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-sm font-black text-gray-900">Confirmations by hour of day</h2>
                @if ($peakHour !== null)
                    <span class="text-[11px] font-semibold text-gray-500">
                        Peak {{ \Illuminate\Support\Carbon::createFromTime($peakHour)->format('h A') }} ({{ $hours[$peakHour] }})
                    </span>
                @endif
            </div>
            <div class="p-4">
                <div class="flex items-end gap-1 h-36">
                    @foreach ($hours as $h => $count)
                        <div class="flex-1 flex flex-col justify-end h-full" title="{{ \Illuminate\Support\Carbon::createFromTime($h)->format('h A') }}: {{ $count }}">
                            <div class="w-full rounded-t {{ $h === $peakHour ? 'bg-emerald-600' : 'bg-emerald-300' }}"
                                 style="height: {{ $count > 0 ? max(4, round($count / $hoursMax * 100)) : 0 }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-1 mt-1.5">
                    @foreach ($hours as $h => $count)
                        <span class="flex-1 text-center text-[9px] text-gray-400">{{ $h % 3 === 0 ? $h : '' }}</span>
                    @endforeach
                </div>
                <p class="text-[10px] text-gray-400 mt-2">Hours are Dhaka time (0 = midnight, 12 = noon).</p>
            </div>
        </div>
    </div>

    {{-- ============================================================
         Order-level detail
    ============================================================ --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-black text-gray-900">Confirmed orders</h2>
            <span class="text-[11px] text-gray-400">{{ number_format($details->total()) }} {{ \Illuminate\Support\Str::plural('order', $details->total()) }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead>
                    <tr class="bg-gray-50 text-gray-500 uppercase tracking-wider text-[10px]">
                        <th class="px-4 py-2.5 text-left font-bold">Invoice</th>
                        <th class="px-3 py-2.5 text-left font-bold">Customer</th>
                        <th class="px-3 py-2.5 text-left font-bold">Confirmed by</th>
                        <th class="px-3 py-2.5 text-left font-bold">Confirmed at</th>
                        <th class="px-3 py-2.5 text-left font-bold">From</th>
                        <th class="px-3 py-2.5 text-right font-bold">Time to confirm</th>
                        <th class="px-3 py-2.5 text-left font-bold">Status</th>
                        <th class="px-4 py-2.5 text-right font-bold">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($details as $o)
                        @php $wait = max(0, intdiv($o->confirmed_at->getTimestamp() - $o->created_at->getTimestamp(), 60)); @endphp
                        <tr wire:key="detail-{{ $o->id }}" class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-2.5">
                                <a href="{{ route('admin.orders.show', $o->id) }}" class="font-black text-gray-900 hover:text-primary-600">
                                    {{ $o->order_number ?? str_pad($o->id, 6, '0', STR_PAD_LEFT) }}
                                </a>
                            </td>
                            <td class="px-3 py-2.5">
                                <p class="font-bold text-gray-800">{{ $o->customer_name }}</p>
                                <p class="text-gray-500 font-mono">{{ $o->customer_phone }}</p>
                            </td>
                            <td class="px-3 py-2.5 font-semibold text-teal-700">{{ $o->confirmedBy?->name ?? 'Unknown' }}</td>
                            <td class="px-3 py-2.5 text-gray-600 whitespace-nowrap">{{ $o->confirmed_at->copy()->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}</td>
                            <td class="px-3 py-2.5 text-gray-600">{{ \App\Models\Order::STATUS_META[$o->confirmed_from]['label'] ?? ($o->confirmed_from ?: '—') }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold text-gray-700">{{ $this->formatMinutes($wait) }}</td>
                            <td class="px-3 py-2.5"><x-admin.status-pill :status="$o->status" /></td>
                            <td class="px-4 py-2.5 text-right font-black font-mono text-gray-900">৳{{ number_format($o->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-14 text-center text-gray-500 font-medium">No confirmed orders match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($details->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">
                {{ $details->links('livewire.admin.partials.pagination') }}
            </div>
        @endif
    </div>
</div>
