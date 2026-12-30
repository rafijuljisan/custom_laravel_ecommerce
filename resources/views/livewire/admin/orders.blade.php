<div class="space-y-3" x-data x-on:open-new-tab.window="window.open($event.detail.url, '_blank')">

    {{-- ============================================================
         Page Header & Global Actions
    ============================================================ --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">Orders Management</h1>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Realtime Sync
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">Monitor incoming multi-channel orders, dispatch logistics, and manage fulfillment health.</p>
        </div>

        <div class="flex items-center gap-2 w-full md:w-auto">
            {{-- Main Tabs (Orders vs Incomplete) --}}
            <div class="flex flex-1 md:flex-none gap-1 bg-white rounded-xl border border-slate-200 shadow-sm p-1 md:mr-2 min-w-0">
                <button type="button" wire:click="$set('mainTab', 'orders')"
                    class="flex-1 md:flex-none px-2.5 sm:px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $mainTab === 'orders' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50' }}">
                    Orders
                </button>
                @can(\App\Livewire\Admin\Orders::INCOMPLETE_PERMISSION)
                    <button type="button" wire:click="$set('mainTab', 'incomplete')"
                        class="flex-1 md:flex-none justify-center px-2.5 sm:px-3 py-1.5 text-xs font-bold rounded-lg transition flex items-center gap-1.5 {{ $mainTab === 'incomplete' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50' }}">
                        Incomplete
                        @if ($stats['incomplete'] > 0)
                            <span class="text-[9px] font-black px-1.5 py-0.5 rounded-full {{ $mainTab === 'incomplete' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700' }}">
                                {{ $stats['incomplete'] }}
                            </span>
                        @endif
                    </button>
                @endcan
            </div>

            @if ($mainTab === 'orders')
                <x-admin.toolbar-button variant="primary" wire:click="downloadAllOrders"
                    wire:loading.attr="disabled" wire:target="downloadAllOrders" title="Download all orders (CSV)">
                    <svg class="w-4 h-4 sm:mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                    <span class="hidden sm:inline">Download All</span>
                </x-admin.toolbar-button>
            @else
                <x-admin.toolbar-button variant="primary" wire:click="downloadIncompleteOrders"
                    wire:loading.attr="disabled" wire:target="downloadIncompleteOrders" title="Download incomplete orders (CSV)">
                    <svg class="w-4 h-4 sm:mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                    <span class="hidden sm:inline">Download All</span>
                </x-admin.toolbar-button>
            @endif

            @if ($mainTab === 'orders')
                @php $pickupDoneToday = (bool) ($pickupOverview['requested_after_nine'] ?? false); @endphp
                <button type="button" wire:click="openPickupModal"
                    wire:loading.attr="disabled" wire:target="openPickupModal"
                    title="{{ $pickupDoneToday ? 'Pickup already requested today after 9 AM' : 'No pickup requested after 9 AM today. Click to request.' }}"
                    class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-2.5 py-2 rounded-xl border text-white text-xs font-bold shadow-sm transition disabled:opacity-60
                           {{ $pickupDoneToday ? 'border-emerald-600 bg-emerald-600 hover:bg-emerald-700' : 'border-red-600 bg-red-600 hover:bg-red-700' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0l-1.5 5H5.5L4 13m16 0H4m4 5a2 2 0 11-4 0 2 2 0 014 0zm12 0a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span class="hidden sm:inline">Pickup</span>
                </button>
            @endif

            <a href="{{ route('admin.order-confirmations') }}" title="Who confirmed how many orders"
                class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-2.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span class="hidden sm:inline">Confirmations</span>
            </a>

            <x-admin.toolbar-button variant="primary" wire:click="openManualOrder" class="shrink-0 whitespace-nowrap">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span class="sm:hidden">New</span>
                <span class="hidden sm:inline">Create Order</span>
            </x-admin.toolbar-button>
        </div>
    </div>

    <x-admin.flash-toast />

    @php $smsOn = app(\App\Services\SmsGatewayService::class)->isEnabled() && auth()->user()->can('orders.edit'); @endphp

    <livewire:admin.pathao-bulk-progress />

        {{-- Returned = solid red with white text. Cancelled = half red with dark text. --}}
    <style>
        .order-row-returned { background-color: #dc2626; border-color: #b91c1c; }
        .order-row-returned:hover { background-color: #b91c1c; }

        .order-row-returned *:not(
            input, select, option, .keep-colors, .keep-colors *,
            .order-row-returned :is([class^="bg-"], [class*=" bg-"]),
            .order-row-returned :is([class^="bg-"], [class*=" bg-"]) *
        ) { color: #fff !important; }

        .order-row-returned td:last-child :is(a, button):hover { background-color: rgba(255, 255, 255, 0.2) !important; }

        .order-row-cancelled { background-color: #fca5a5; border-color: #f87171; }
        .order-row-cancelled:hover { background-color: #f89393; }
        .order-row-cancelled [class*="text-gray-"] { color: #450a0a !important; }

        /* Dropdowns keep readable colors on red rows. */
        :is(.order-row-returned, .order-row-cancelled) :is(select, select option) {
            color: #111827 !important;
            background-color: #fff !important;
        }

        /* Checkbox: dark when ticked, so the white tick stays visible. */
        :is(.order-row-returned, .order-row-cancelled, .order-row-flagged) input[type="checkbox"] {
            color: #111827 !important;
            accent-color: #111827;
            border: 2px solid #111827;
        }
        :is(.order-row-returned, .order-row-cancelled, .order-row-flagged) input[type="checkbox"]:checked {
            background-color: #111827 !important;
        }
    </style>

    {{-- Steadfast pickup status --}}
    @if ($mainTab === 'orders' && $pickupOverview)
        @php
            $po     = $pickupOverview;
            $poReq  = $po['latest']?->requested_at?->copy()->timezone('Asia/Dhaka');
            $poBox  = match ($po['state']) {
                'requested' => 'bg-blue-50 border-blue-200 text-blue-800',
                'needed'    => 'bg-amber-50 border-amber-200 text-amber-800',
                default     => 'bg-gray-50 border-gray-200 text-gray-600',
            };
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5 text-xs font-semibold {{ $poBox }}">
            <div class="min-w-0">
                @include('livewire.admin.partials.pickup-status-message', ['po' => $po])
            </div>
            @if ($po['state'] === 'needed')
                <button type="button" wire:click="openPickupModal"
                    class="shrink-0 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">
                    Request Pickup
                </button>
            @endif
        </div>
    @endif

    {{-- Cancel reason popup (table, quick view, bulk, cancel & flag fraud) --}}
    @if ($showCancelModal)
        <x-admin.cancel-reason-modal :count="count($cancelOrderIds)" :flag-fraud="$cancelMode === 'flag_fraud'" />
    @endif
    @if ($showHoldModal)
        <x-admin.hold-reason-modal :count="count($holdOrderIds)" />
    @endif
    {{-- Steadfast pickup request modal --}}
    @if ($showPickupModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" wire:click="closePickupModal"></div>

            <div class="relative bg-white w-full sm:max-w-md sm:rounded-3xl rounded-t-3xl shadow-2xl overflow-hidden flex flex-col">
                <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center justify-between">
                    <div class="min-w-0">
                        <h2 class="text-base font-black text-gray-900">Request Steadfast Pickup</h2>
                        <p class="text-xs text-gray-500 font-medium">A rider usually arrives within 24 hours.</p>
                    </div>
                    <button type="button" wire:click="closePickupModal" class="text-gray-400 hover:text-gray-900 bg-gray-50 p-2 rounded-full transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    @if ($pickupOverview)
                        @php
                            $poModalBox = match ($pickupOverview['state']) {
                                'requested' => 'bg-blue-50 border-blue-200 text-blue-800',
                                'needed'    => 'bg-amber-50 border-amber-200 text-amber-800',
                                default     => 'bg-gray-50 border-gray-200 text-gray-600',
                            };
                        @endphp
                        <div class="rounded-xl border px-4 py-3 text-xs font-semibold {{ $poModalBox }}">
                            @include('livewire.admin.partials.pickup-status-message', ['po' => $pickupOverview])

                            @if ($pickupOverview['state'] === 'requested')
                                <p class="mt-1.5 font-medium">Steadfast ignores a second request for the same address while one is pending.</p>
                            @endif
                        </div>
                    @endif

                    @error('pickup')
                        <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-xs font-semibold text-red-700">{{ $message }}</div>
                    @enderror

                    <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Pickup from</p>
                        <p class="text-sm font-semibold text-gray-800 break-words">{{ $pickupSummary }}</p>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Parcels waiting (optional)</label>
                        <input type="number" min="1" max="9999" wire:model="pickupQty"
                            class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <p class="text-[11px] text-gray-400 mt-1">Prefilled from Steadfast orders in Processing.</p>
                        @error('pickupQty') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Note for the rider (optional)</label>
                        <textarea wire:model="pickupNote" rows="2" maxlength="500"
                            class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                        @error('pickupNote') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-gray-100 flex gap-2">
                    <button type="button" wire:click="closePickupModal"
                        class="px-4 py-3 text-sm font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition">
                        Cancel
                    </button>
                    <button type="button" wire:click="requestPickup"
                        wire:loading.attr="disabled" wire:target="requestPickup"
                        class="flex-1 py-3 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed rounded-xl transition shadow-sm">
                        <span wire:loading.remove wire:target="requestPickup">Request Pickup</span>
                        <span wire:loading wire:target="requestPickup">Requesting…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($mainTab === 'orders')

    {{-- ============================================================
         Macro Status Tabs (All, Pending, Transit, Exceptions, Delivered)
    ============================================================ --}}
    @php
        // key => [label, active-tab classes, active-badge classes, idle-badge classes]
        $macroTabs = [
            'pending'       => ['Pending Action',   'border-amber-500 text-amber-700',     'bg-amber-500 text-white',   'bg-amber-100 text-amber-700'],
            'processing'    => ['Processing',       'border-blue-500 text-blue-700',       'bg-blue-500 text-white',    'bg-blue-100 text-blue-700'],
            'schedule_hold' => ['Schedule & Hold',  'border-purple-500 text-purple-700',   'bg-purple-500 text-white',  'bg-purple-100 text-purple-700'],
            'transit'       => ['In Transit',       'border-indigo-500 text-indigo-700',   'bg-indigo-500 text-white',  'bg-indigo-100 text-indigo-700'],
            'returns'       => ['Returns & RTO',    'border-orange-500 text-orange-700',   'bg-orange-500 text-white',  'bg-orange-100 text-orange-700'],
            'cancelled'     => ['Cancelled & Lost', 'border-rose-500 text-rose-700',       'bg-rose-500 text-white',    'bg-rose-100 text-rose-700'],
            'delivered'     => ['Delivered',        'border-emerald-500 text-emerald-700', 'bg-emerald-500 text-white', 'bg-emerald-100 text-emerald-700'],
        ];
    @endphp
    <div class="flex items-center justify-between border-b border-slate-200 overflow-x-auto hide-scrollbar">
        <div class="flex items-center gap-2 min-w-max">
            <button type="button" wire:click="toggleMacro('all')"
                class="flex items-center gap-2 px-3 py-2 border-b-2 font-semibold text-sm transition {{ empty($macroFilters) ? 'border-slate-800 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}">
                <span>All Orders</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ empty($macroFilters) ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600' }}">{{ number_format($macroCounts['all']) }}</span>
            </button>

            @foreach ($macroTabs as $key => [$label, $onClass, $badgeOn, $badgeOff])
                @php $isOn = in_array($key, $macroFilters, true); @endphp
                <button type="button" wire:key="macro-tab-{{ $key }}" wire:click="toggleMacro('{{ $key }}')"
                    class="flex items-center gap-2 px-3 py-2 border-b-2 font-semibold text-sm transition {{ $isOn ? $onClass : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}">
                    <span>{{ $label }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $isOn ? $badgeOn : $badgeOff }}">{{ number_format($macroCounts[$key]) }}</span>
                </button>
            @endforeach
        </div>
        <div class="hidden md:flex items-center gap-2 text-xs text-slate-400 pb-2 pr-2">
            <span>Updated {{ now()->format('h:i A') }}</span>
            <button wire:click="$refresh" class="p-1 hover:text-slate-700 transition" title="Refresh data">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </button>
        </div>
    </div>

    {{-- ============================================================
         4 Spacious, Balanced KPI Cards (Optimized Vertical Space)
    ============================================================ --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-2">
        {{-- Card 1: Gross Volume & GMV --}}
        <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-primary-300 flex flex-col justify-between cursor-pointer" wire:click="resetFilters">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Total Volume</span>
                @if ($stats['gmv_trend_pct'] != 0)
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $stats['gmv_trend_pct'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                    {{ $stats['gmv_trend_pct'] > 0 ? '↑' : '↓' }} {{ abs($stats['gmv_trend_pct']) }}%
                </span>
                @endif
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ number_format($stats['total']) }} <span class="text-xs font-semibold text-slate-400">Orders</span></div>
                <div class="text-sm font-extrabold text-primary-700 mt-0.5">৳ {{ number_format($stats['gmv'], 0) }} <span class="text-[10px] font-normal text-slate-500">Gross GMV</span></div>
            </div>
            <div class="pt-2 mt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                <span>Avg Order Value</span>
                <span class="font-bold text-slate-700">৳ {{ number_format($stats['aov'], 2) }}</span>
            </div>
        </div>

        {{-- Card 2: Active Pipeline --}}
        <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-300 flex flex-col justify-between cursor-pointer" wire:click="applyKpiFilter('active')">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Active Pipeline</span>
                <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold">{{ $stats['active_count'] }} Active</span>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $stats['active_count'] }} <span class="text-xs font-semibold text-slate-400">in queue</span></div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 flex overflow-hidden mt-2 gap-px">
                    <div class="bg-amber-400 h-full" style="width: {{ $stats['active_count'] > 0 ? ($stats['active_pending'] / $stats['active_count'] * 100) : 0 }}%"></div>
                    <div class="bg-blue-500 h-full" style="width: {{ $stats['active_count'] > 0 ? ($stats['active_process'] / $stats['active_count'] * 100) : 0 }}%"></div>
                    <div class="bg-slate-400 h-full" style="width: {{ $stats['active_count'] > 0 ? ($stats['active_hold'] / $stats['active_count'] * 100) : 0 }}%"></div>
                    <div class="bg-indigo-500 h-full" style="width: {{ $stats['active_count'] > 0 ? ($stats['active_transit'] / $stats['active_count'] * 100) : 0 }}%"></div>
                    <div class="bg-purple-500 h-full" style="width: {{ $stats['active_count'] > 0 ? ($stats['active_out'] / $stats['active_count'] * 100) : 0 }}%"></div>
                </div>
            </div>
            <div class="pt-2 mt-2 border-t border-slate-100 grid grid-cols-5 gap-1 text-[10px] text-center">
                <div><span class="text-slate-400 block">Pend</span><strong class="text-amber-700">{{ $stats['active_pending'] }}</strong></div>
                <div><span class="text-slate-400 block">Proc</span><strong class="text-blue-700">{{ $stats['active_process'] }}</strong></div>
                <div><span class="text-slate-400 block">Hold</span><strong class="text-slate-600">{{ $stats['active_hold'] }}</strong></div>
                <div><span class="text-slate-400 block">Trns</span><strong class="text-indigo-700">{{ $stats['active_transit'] }}</strong></div>
                <div><span class="text-slate-400 block">Out</span><strong class="text-purple-700">{{ $stats['active_out'] }}</strong></div>
            </div>
        </div>

        {{-- Card 3: Delivery Settlement --}}
        <div class="bg-white rounded-xl p-3.5 border border-slate-200 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-300 flex flex-col justify-between cursor-pointer" wire:click="applyKpiFilter('delivered')">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Delivery Success</span>
                <span class="px-1.5 py-0.5 rounded {{ $stats['delivered_success_pct'] >= 70 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} text-[10px] font-bold">
                    {{ $stats['delivered_success_pct'] >= 70 ? 'Healthy' : 'Needs Focus' }}
                </span>
            </div>
            <div>
                <div class="flex items-baseline justify-between">
                    <div class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $stats['delivered_success_pct'] }}%</div>
                    <div class="text-[10px] font-semibold text-slate-400">{{ $stats['delivered'] }} / {{ $stats['completed_base'] }} Completed</div>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden mt-2">
                    <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $stats['delivered_success_pct'] }}%"></div>
                </div>
            </div>
            <div class="pt-2 mt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                <span>Completed Orders</span>
                <span class="font-bold text-slate-700">{{ $stats['delivered'] }}</span>
            </div>
        </div>

        {{-- Card 4: Action Needed (flagged orders; opens the Flagged filter) --}}
        <div class="bg-white rounded-xl p-3.5 border border-rose-200 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-rose-300 flex flex-col justify-between cursor-pointer" wire:click="applyKpiFilter('flagged')">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold text-rose-700 uppercase tracking-wider">Action Needed</span>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 text-[10px] font-bold">
                    ⚠️ {{ $stats['fraud'] }} Fraud
                </span>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $stats['flagged'] }} <span class="text-xs font-semibold text-slate-400">Flagged</span></div>
                <div class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1.5">
                    <span>RTO Rate: <strong class="text-rose-600">{{ $stats['rto_rate'] }}%</strong></span>
                    <span class="text-slate-300">•</span>
                    <span>৳ {{ number_format($stats['at_risk_gmv'], 0) }} at risk</span>
                </div>
            </div>
            <div class="pt-2 mt-2 border-t border-slate-100 flex items-center justify-between text-[10px]">
                <div class="flex items-center gap-1.5 text-slate-500">
                    <span class="font-bold text-amber-600">{{ $stats['returning'] }} Returning</span>
                    <span>•</span>
                    <span class="font-bold text-rose-600">{{ $stats['returned'] }} Returned</span>
                </div>
                <span class="text-rose-600 font-bold hover:underline">Review →</span>
            </div>
        </div>
    </section>

    {{-- ============================================================
         Toolbar — Bulk Action / Delete / Download (replaces old bar)
    ============================================================ --}}
    @if (count($selectedOrders) > 0)
        {{-- ============================================================
             Sticky bulk-action bar
        ============================================================ --}}
        <div class="bg-primary-50 border border-primary-200 rounded-2xl px-4 py-3 flex flex-wrap items-center gap-2.5">
            <span class="text-sm font-black text-primary-800 flex items-center gap-1.5 shrink-0">
                <span class="w-2 h-2 rounded-full bg-primary-600"></span>
                {{ count($selectedOrders) }} selected
            </span>
            <span class="text-gray-300 hidden sm:inline">|</span>

            <div class="flex items-center gap-1.5">
                <select wire:model="labelSize"
                    class="text-xs font-bold rounded-lg px-2 py-1.5 border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-pointer">
                    <option value="2x3">2" × 3"</option>
                    <option value="3x3">3" × 3"</option>
                </select>
                <button type="button" wire:click="printThermalLabels"
                    class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg border border-gray-200 font-bold text-xs shadow-xs transition whitespace-nowrap">
                    🖨️ Print Label
                </button>
                <button type="button" wire:click="printA4Labels"
                    title="Print the selected labels together on A4 sheets"
                    class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg border border-gray-200 font-bold text-xs shadow-xs transition whitespace-nowrap">
                    📄 A4 Print
                </button>
            </div>

            <div class="order-last w-full">
                @include('livewire.admin.partials.wish-card-bar')
            </div>

            @can('orders.edit')
                <button type="button" wire:click="applyBulkOneClick"
                    wire:confirm="Book {{ count($selectedOrders) }} order(s) with Steadfast using each order's own district and thana? Unmatched orders are skipped."
                    wire:loading.attr="disabled" wire:target="applyBulkOneClick"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg font-bold text-xs transition whitespace-nowrap disabled:opacity-60">
                    <span wire:loading.remove wire:target="applyBulkOneClick">⚡ One-click Steadfast</span>
                    <span wire:loading wire:target="applyBulkOneClick">Booking…</span>
                </button>
            @endcan

            {{-- Dispatch to courier --}}
            <div class="flex items-center gap-1.5">
                <select wire:model.live="bulkDispatchCourier"
                    class="text-xs font-bold rounded-lg px-2 py-1.5 border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-pointer">
                    <option value="steadfast">Steadfast</option>
                    <option value="redx">RedX</option>
                    <option value="pathao">Pathao</option>
                </select>

                @if ($bulkDispatchCourier === 'steadfast')
                    <input type="text" list="bulk-sf-districts" wire:model.live.debounce.300ms="steadfastDistrictName"
                        placeholder="District…" autocomplete="off"
                        class="w-28 text-xs rounded-lg border border-gray-200 px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                    <datalist id="bulk-sf-districts">
                        @foreach ($this->steadfastDistricts as $districtName)
                            <option value="{{ $districtName }}">
                        @endforeach
                    </datalist>

                    <input type="text" list="bulk-sf-thanas" wire:model.live.debounce.300ms="steadfastThanaName"
                        @disabled(! $steadfastDistrictName) placeholder="Thana…" autocomplete="off"
                        class="w-28 text-xs rounded-lg border border-gray-200 px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white disabled:bg-gray-100">
                    <datalist id="bulk-sf-thanas">
                        @foreach ($this->steadfastThanas as $thanaName)
                            <option value="{{ $thanaName }}">
                        @endforeach
                    </datalist>
                @endif

                @if ($bulkDispatchCourier === 'pathao')
                    <select wire:model="pathaoStoreId"
                        class="text-xs font-bold rounded-lg px-2 py-1.5 border border-gray-200 bg-white">
                        @foreach ($this->pathaoStoreOptions as $store)
                            <option value="{{ $store['store_id'] }}">{{ $store['name'] }}</option>
                        @endforeach
                    </select>
                @endif

                <button type="button" wire:click="applyBulkDispatch"
                    wire:confirm="Dispatch {{ count($selectedOrders) }} order(s) with {{ ucfirst($bulkDispatchCourier) }}?"
                    class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg border border-gray-200 font-bold text-xs shadow-xs transition whitespace-nowrap">
                    🚚 Dispatch
                </button>
            </div>

            @can('orders.edit')
                <button type="button" wire:click="openCourierNoteModal"
                    class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg border border-gray-200 font-bold text-xs transition whitespace-nowrap">
                    📝 Courier Note
                </button>
            @endcan

            <button type="button" wire:click="applyBulkMarkPaid"
                wire:confirm="Mark {{ count($selectedOrders) }} order(s) paid? COD orders will only be marked paid if already delivered/settled."
                class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg border border-gray-200 font-bold text-xs shadow-xs transition">
                ৳ Mark Paid
            </button>

            <button type="button" wire:click="applyBulkSync"
                wire:confirm="Sync courier status for {{ count($selectedOrders) }} selected order(s)?"
                class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg border border-gray-200 font-bold text-xs shadow-xs transition whitespace-nowrap">
                ↻ Sync Courier
            </button>

            <button type="button" wire:click="applyBulkConfirmPurchase"
                wire:confirm="Send the Meta Purchase event for {{ count($selectedOrders) }} selected order(s)? Flagged, fraud, cancelled and already-sent orders are skipped."
                wire:loading.attr="disabled" wire:target="applyBulkConfirmPurchase"
                class="bg-amber-50 hover:bg-amber-100 text-amber-800 px-3 py-1.5 rounded-lg border border-amber-300 font-bold text-xs shadow-xs transition whitespace-nowrap disabled:opacity-60">
                <span wire:loading.remove wire:target="applyBulkConfirmPurchase">📣 Confirm Meta</span>
                <span wire:loading wire:target="applyBulkConfirmPurchase">Sending…</span>
            </button>

            <span class="text-gray-300 hidden sm:inline">|</span>

            <select wire:model.live="bulkStatus"
                class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                <option value="">Set status…</option>
                @foreach ($orderStatuses as $val => $meta)
                    @continue($val === 'lost')
                    <option value="{{ $val }}">{{ $meta['label'] }}</option>
                @endforeach
            </select>

            {{-- wire:key gives a fresh button per status, so the confirm text never goes stale.
                 "Cancelled" has no browser confirm because the cancel reason popup confirms it. --}}
            <button type="button" wire:key="bulk-apply-{{ $bulkStatus ?: 'none' }}"
                wire:click="applyBulkStatus"
                @if ($bulkStatus && ! in_array($bulkStatus, ['cancelled', 'on_hold'], true))
                    wire:confirm="Change {{ count($selectedOrders) }} order(s) to {{ $orderStatuses[$bulkStatus]['label'] ?? $bulkStatus }}?"
                @endif
                wire:loading.attr="disabled" wire:target="applyBulkStatus, bulkStatus"
                @disabled(! $bulkStatus)
                class="bg-primary-600 hover:bg-primary-700 text-white px-3 py-1.5 rounded-lg font-bold text-xs shadow-xs transition whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
                <span wire:loading.remove wire:target="applyBulkStatus">✓ Apply Status</span>
                <span wire:loading wire:target="applyBulkStatus">Updating…</span>
            </button>

            <button type="button" wire:click="applyBulkMarkFraud"
                wire:confirm="Mark {{ count($selectedOrders) }} order(s) as fraud and blacklist their phone numbers?"
                wire:loading.attr="disabled" wire:target="applyBulkMarkFraud"
                class="bg-red-50 hover:bg-red-100 text-red-700 px-3 py-1.5 rounded-lg border border-red-300 font-bold text-xs shadow-xs transition whitespace-nowrap disabled:opacity-60">
                <span wire:loading.remove wire:target="applyBulkMarkFraud">🚫 Mark Fraud</span>
                <span wire:loading wire:target="applyBulkMarkFraud">Marking…</span>
            </button>

            <x-admin.toolbar-button variant="danger" wire:click="bulkDelete"
                wire:confirm="Delete {{ count($selectedOrders) }} selected order(s)? This cannot be undone.">
                Delete
            </x-admin.toolbar-button>

            <button type="button" wire:click="$set('selectedOrders', []); $set('selectAll', false)"
                class="ml-auto text-xs font-bold text-primary-700 hover:text-primary-800 hover:underline transition">
                Clear selection
            </button>
        </div>
    @endif

    {{-- ============================================================
         Filters: toolbar row + right-side drawer
    ============================================================ --}}
    @php
        // ---- Drawer option lists ------------------------------------------------
        $stuckOptions = ['' => 'Not filtered', 'any' => 'All stuck orders']
            + collect(\App\Livewire\Admin\Orders::STUCK_RULES)->map(fn ($r) => $r['label'])->all();

        $courierOpts = ['' => 'All couriers']
            + collect($couriers)->mapWithKeys(fn ($c) => [$c => ucfirst($c)])->all();

        $courierStatusOpts = ['' => 'Any', '__unbooked' => 'Unbooked (needs a courier)']
            + $courierStatuses->mapWithKeys(fn ($cs) => [$cs => ucfirst(str_replace(['_', '-'], ' ', $cs))])->all();

        $amountOpts = [
            ''          => 'Any amount',
            'lt500'     => 'Under ৳500',
            '500-1000'  => '৳500 – ৳1,000',
            '1000-5000' => '৳1,000 – ৳5,000',
            'gt5000'    => 'Over ৳5,000',
        ];

        $methodOpts = ['' => 'All methods']
            + $paymentMethods->mapWithKeys(fn ($m) => [$m => ucfirst($m)])->all();

        $zoneOpts = ['' => 'All zones']
            + $zoneOptions->mapWithKeys(fn ($z) => [(string) $z->id => $z->name])->all();

        $cityOpts = ['' => 'All cities']
            + $cityOptions->mapWithKeys(fn ($c) => [$c->city => $c->city . ' (' . number_format($c->total) . ')'])->all();

        $sourceOpts = ['' => 'All sources']
            + \App\Services\TrafficSource::SOURCES
            + ['unknown' => 'Unknown (not tracked)'];

        $confirmerOpts = ['' => 'Anyone', 'none' => 'No confirmation recorded']
            + $confirmerOptions->mapWithKeys(fn ($u) => [(string) $u->id => $u->name])->all();

        // ---- Drawer layout: section => fields ------------------------------------
        // type 'select' = [label, model, options] | type 'dates' = [label, fromModel, toModel]
        $drawerSections = [
            'Fulfilment' => [
                ['type' => 'select', 'label' => 'Courier',        'model' => 'courierFilter',       'options' => $courierOpts],
                ['type' => 'select', 'label' => 'Courier status', 'model' => 'courierStatusFilter', 'options' => $courierStatusOpts],
                ['type' => 'select', 'label' => 'Stuck orders',   'model' => 'stuckFilter',         'options' => $stuckOptions],
                ['type' => 'dates',  'label' => 'Delivered between', 'from' => 'deliveredFrom', 'to' => 'deliveredTo'],
                ['type' => 'select', 'label' => 'Confirmed by',      'model' => 'confirmedByFilter', 'options' => $confirmerOpts],
                ['type' => 'dates',  'label' => 'Confirmed between', 'from' => 'confirmedFrom', 'to' => 'confirmedTo'],
            ],
            'Payment' => [
                ['type' => 'select', 'label' => 'Order amount',       'model' => 'orderLimitFilter',    'options' => $amountOpts],
                ['type' => 'select', 'label' => 'Payment method',     'model' => 'methodFilter',        'options' => $methodOpts],
                ['type' => 'select', 'label' => 'Payment status',     'model' => 'paymentStatusFilter', 'options' => ['' => 'Any', 'unpaid' => 'Unpaid', 'paid' => 'Paid', 'refunded' => 'Refunded']],
                ['type' => 'select', 'label' => 'Courier settlement', 'model' => 'settlementFilter',    'options' => ['' => 'Any', 'settled' => 'Settled', 'unsettled' => 'Delivered, awaiting payout', 'reversed' => 'Settlement reversed']],
                ['type' => 'dates',  'label' => 'Settled between', 'from' => 'settledFrom', 'to' => 'settledTo'],
            ],
            'Customer & location' => [
                ['type' => 'select', 'label' => 'Customer', 'model' => 'customerTypeFilter', 'options' => [
                    ''           => 'Any customer',
                    'new'        => 'New (1 order)',
                    'repeat'     => 'Repeat (2 to 5 orders)',
                    'vip'        => 'VIP (more than 5 orders)',
                    'had_return' => 'Has a previous return',
                    'had_cancel' => 'Has a previous cancellation',
                ]],
                ['type' => 'select', 'label' => 'Zone', 'model' => 'zoneFilter', 'options' => $zoneOpts],
                ['type' => 'select', 'label' => 'City', 'model' => 'cityFilter', 'options' => $cityOpts],
            ],
            'Source & risk' => [
                ['type' => 'select', 'label' => 'Sales channel', 'model' => 'channelFilter', 'options' => ['' => 'All channels', 'online_store' => 'Online Store', 'facebook_shop' => 'Facebook Shop', 'manual' => 'Manual Order']],
                ['type' => 'select', 'label' => 'Traffic source', 'model' => 'sourceFilter',  'options' => $sourceOpts],
                ['type' => 'select', 'label' => 'Fraud check',    'model' => 'fraudFilter',   'options' => ['' => 'Any', 'fraud' => 'Fraud', 'suspicious' => 'Suspicious', 'safe' => 'Safe', 'unchecked' => 'Not checked']],
                ['type' => 'select', 'label' => 'Meta purchase',  'model' => 'metaFilter',    'options' => ['' => 'Any', 'sent' => 'Purchase sent', 'not_sent' => 'Purchase not sent']],
            ],
        ];

        $selectClass = 'w-full h-10 px-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
        $dateClass   = 'w-full h-10 px-2.5 rounded-lg border border-slate-200 bg-white text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';

        // Only filters that live INSIDE the drawer count toward the badge.
        $drawerFilterCount = collect([
            $courierFilter, $courierStatusFilter, $stuckFilter, $deliveredFrom, $deliveredTo,
            $orderLimitFilter, $methodFilter, $paymentStatusFilter, $settlementFilter, $settledFrom, $settledTo,
            $customerTypeFilter, $zoneFilter, $cityFilter,
            $channelFilter, $sourceFilter, $fraudFilter, $metaFilter,
            $confirmedByFilter, $confirmedFrom, $confirmedTo,
        ])->filter(fn ($v) => $v !== '' && $v !== null)->count() + (! empty($productFilter) ? 1 : 0);
    @endphp

    <div x-data="{ filtersOpen: false }"
         x-on:keydown.escape.window="filtersOpen = false"
         x-effect="document.body.classList.toggle('overflow-hidden', filtersOpen)">

        {{-- ================= Toolbar row ================= --}}
        <div class="flex flex-wrap items-center gap-2">

            {{-- Search --}}
            <div class="relative flex-1 min-w-[220px]">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Search order, name, phone, tracking, address…"
                    class="w-full h-10 pl-10 pr-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>

            {{-- Date range --}}
            <div class="flex items-center gap-2">
                <input type="date" wire:model.live="dateStart"
                    class="h-10 px-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <span class="text-xs text-slate-400">to</span>
                <input type="date" wire:model.live="dateEnd"
                    class="h-10 px-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>

            {{-- Status --}}
            <select wire:model.live="statusFilter"
                class="h-10 pl-3 pr-8 rounded-lg border border-slate-200 bg-white text-sm text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 cursor-pointer">
                <option value="">All statuses</option>
                @foreach ($orderStatuses as $val => $meta)
                    <option value="{{ $val }}">{{ $meta['label'] }}</option>
                @endforeach
            </select>

            {{-- Flagged toggle --}}
            <button type="button" wire:click="$toggle('flaggedOnly')"
                class="inline-flex items-center gap-1.5 h-10 px-3.5 rounded-lg border text-sm font-medium transition
                       {{ $flaggedOnly ? 'border-red-300 bg-red-50 text-red-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21V5m0 0h13l-2 4 2 4H3"/></svg>
                Flagged
            </button>

            @can('orders.edit')
                <button type="button" wire:click="openCourierNoteModal"
                    class="inline-flex items-center h-10 px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-sm font-medium text-slate-600">
                    Courier Notes
                </button>
            @endcan

            {{-- Filters (opens drawer) --}}
            <button type="button" @click="filtersOpen = true"
                class="inline-flex items-center gap-1.5 h-10 px-3.5 rounded-lg border text-sm font-medium transition
                       {{ $drawerFilterCount > 0 ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M7 12h10M10 18h4"/></svg>
                Filters
                @if ($drawerFilterCount > 0)
                    <span class="min-w-[18px] h-[18px] px-1 rounded-full bg-emerald-600 text-white text-[10px] font-bold inline-flex items-center justify-center">{{ $drawerFilterCount }}</span>
                @endif
            </button>

            {{-- Export (right) --}}
            <button type="button" wire:click="downloadAllOrders"
                wire:loading.attr="disabled" wire:target="downloadAllOrders"
                class="ml-auto inline-flex items-center gap-1.5 h-10 px-3 text-sm font-medium text-slate-600 hover:text-slate-900 transition disabled:opacity-60">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                <span wire:loading.remove wire:target="downloadAllOrders">Export</span>
                <span wire:loading wire:target="downloadAllOrders">Exporting…</span>
            </button>
        </div>

        {{-- ================= Drawer ================= --}}
        <div x-show="filtersOpen" x-cloak class="fixed inset-0 z-50">
            {{-- Backdrop --}}
            <div x-show="filtersOpen"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 class="absolute inset-0 bg-slate-900/50" @click="filtersOpen = false"></div>

            {{-- Panel --}}
            <aside x-show="filtersOpen"
                   x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                   x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                   class="absolute right-0 top-0 h-full w-full sm:w-[380px] bg-white shadow-2xl flex flex-col">

                {{-- Header --}}
                <div class="flex items-center justify-between px-6 pt-6 pb-4 shrink-0">
                    <h2 class="text-2xl font-bold text-slate-700 tracking-tight">Filters</h2>
                    <button type="button" @click="filtersOpen = false" class="text-slate-400 hover:text-slate-700 transition" aria-label="Close filters">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Body --}}
                <div class="flex-1 overflow-y-auto px-6 pb-6">
                    @foreach ($drawerSections as $sectionTitle => $fields)
                        <section wire:key="drawer-sec-{{ \Illuminate\Support\Str::slug($sectionTitle) }}"
                                 class="{{ $loop->first ? '' : 'border-t border-slate-100 mt-6 pt-6' }}">
                            <h3 class="text-sm font-bold text-slate-800 mb-3">{{ $sectionTitle }}</h3>

                            <div class="space-y-3.5">
                                @foreach ($fields as $field)
                                    @if ($field['type'] === 'select')
                                        <div>
                                            <label class="block text-xs text-slate-500 mb-1">{{ $field['label'] }}</label>
                                            <select wire:model.live="{{ $field['model'] }}" class="{{ $selectClass }}">
                                                @foreach ($field['options'] as $optVal => $optLabel)
                                                    <option value="{{ $optVal }}">{{ $optLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @else
                                        <div>
                                            <label class="block text-xs text-slate-500 mb-1">{{ $field['label'] }}</label>
                                            <div class="grid grid-cols-2 gap-2">
                                                <input type="date" wire:model.live="{{ $field['from'] }}" class="{{ $dateClass }}">
                                                <input type="date" wire:model.live="{{ $field['to'] }}" class="{{ $dateClass }}">
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endforeach

                    {{-- Products (multi-select with search) --}}
                    <section class="border-t border-slate-100 mt-6 pt-6">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-bold text-slate-800">Products</h3>
                            @if ($productFilterSelected->isNotEmpty())
                                <button type="button" wire:click="clearProductFilter" class="text-xs font-semibold text-red-500 hover:text-red-700">Clear</button>
                            @endif
                        </div>

                        <input type="text" wire:model.live.debounce.300ms="productSearch"
                            placeholder="Search product name…" autocomplete="off"
                            class="w-full h-10 px-3 mb-2 rounded-lg border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">

                        <div class="max-h-80 overflow-y-auto rounded-lg border border-slate-200 divide-y divide-slate-100">
                            @foreach ($productFilterSelected as $p)
                                <label wire:key="drawer-pf-sel-{{ $p->id }}" class="flex items-center gap-2.5 px-3 py-2 bg-emerald-50 cursor-pointer">
                                    <input type="checkbox" wire:model.live="productFilter" value="{{ $p->id }}"
                                        class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 shrink-0">
                                    @include('livewire.admin.partials.product-thumb', ['product' => $p])
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-medium text-emerald-800 break-words">{{ $p->name }}</span>
                                        <span class="block text-xs font-semibold text-emerald-600 mt-0.5">৳{{ number_format($p->effective_price, 2) }}</span>
                                    </span>
                                </label>
                            @endforeach

                            @forelse ($productFilterOptions as $p)
                                <label wire:key="drawer-pf-opt-{{ $p->id }}" class="flex items-center gap-2.5 px-3 py-2 hover:bg-slate-50 cursor-pointer">
                                    <input type="checkbox" wire:model.live="productFilter" value="{{ $p->id }}"
                                        class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 shrink-0">
                                    @include('livewire.admin.partials.product-thumb', ['product' => $p])
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm text-slate-600 break-words">{{ $p->name }}</span>
                                        <span class="block text-xs font-semibold text-slate-400 mt-0.5">৳{{ number_format($p->effective_price, 2) }}</span>
                                    </span>
                                </label>
                            @empty
                                @if ($productFilterSelected->isEmpty())
                                    <p class="px-3 py-3 text-xs text-slate-400">
                                        {{ trim($productSearch) !== '' ? 'No products match your search.' : 'No products found.' }}
                                    </p>
                                @endif
                            @endforelse
                        </div>

                        @if ($productFilterOptions->count() >= 40)
                            <p class="mt-1.5 text-[11px] text-slate-400">Showing the first 40. Type to narrow down.</p>
                        @endif
                    </section>
                </div>

                {{-- Footer --}}
                <div class="shrink-0 flex items-center justify-between px-6 py-4 border-t border-slate-100 bg-white">
                    <button type="button" wire:click="resetFilters"
                        class="text-sm font-medium text-slate-500 hover:text-slate-800 transition">
                        Clear all
                    </button>
                    <button type="button" @click="filtersOpen = false"
                        class="h-10 px-5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold shadow-sm transition">
                        Show results
                    </button>
                </div>
            </aside>
        </div>
    </div>

        {{-- Orders by source + Orders by area (current filters): two buttons in one row, details open full width below --}}
    @if (! empty($sourceStats) || ! empty($areaStats))
        <div x-data="{ panel: null }" class="space-y-2">

            {{-- Toggle buttons (same row) --}}
            <div class="grid grid-cols-2 gap-2">
                @if (! empty($sourceStats))
                    <button type="button" @click="panel = panel === 'source' ? null : 'source'"
                        :class="panel === 'source' ? 'border-primary-300 bg-primary-50' : 'border-gray-100 bg-white hover:bg-gray-50'"
                        class="flex items-center justify-between gap-2 px-4 py-3 rounded-2xl border shadow-sm text-left transition min-w-0">
                        <span class="text-xs font-black text-gray-800 uppercase tracking-wider truncate">
                            Orders by Source
                            <span class="hidden sm:inline text-gray-400 normal-case font-semibold">· current filters</span>
                        </span>
                        <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="{ 'rotate-180': panel === 'source' }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                @endif

                @if (! empty($areaStats))
                    <button type="button" @click="panel = panel === 'area' ? null : 'area'"
                        :class="panel === 'area' ? 'border-primary-300 bg-primary-50' : 'border-gray-100 bg-white hover:bg-gray-50'"
                        class="flex items-center justify-between gap-2 px-4 py-3 rounded-2xl border shadow-sm text-left transition min-w-0">
                        <span class="text-xs font-black text-gray-800 uppercase tracking-wider truncate">
                            Orders by Area
                            <span class="hidden sm:inline text-gray-400 normal-case font-semibold">· top 15 cities, current filters</span>
                        </span>
                        <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="{ 'rotate-180': panel === 'area' }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                @endif
            </div>

            {{-- Source details (full width) --}}
            @if (! empty($sourceStats))
                <div x-show="panel === 'source'" x-cloak class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead>
                            <tr class="bg-gray-50 text-gray-500 uppercase tracking-wider text-[10px]">
                                <th class="px-4 py-2 text-left font-bold">Source</th>
                                <th class="px-3 py-2 text-right font-bold">Orders</th>
                                <th class="px-3 py-2 text-right font-bold">Delivered</th>
                                <th class="px-3 py-2 text-right font-bold">Returned</th>
                                <th class="px-3 py-2 text-right font-bold">Cancelled</th>
                                <th class="px-3 py-2 text-right font-bold">Success</th>
                                <th class="px-4 py-2 text-right font-bold">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($sourceStats as $row)
                                <tr wire:key="src-row-{{ $row['key'] }}" wire:click="$set('sourceFilter', '{{ $row['key'] }}')"
                                    class="cursor-pointer hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-2.5"><x-admin.source-badge :source="$row['key'] === 'unknown' ? null : $row['key']" /></td>
                                    <td class="px-3 py-2.5 text-right font-black text-gray-900">{{ number_format($row['count']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-emerald-700">{{ number_format($row['delivered']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-orange-700">{{ number_format($row['returned']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-rose-700">{{ number_format($row['cancelled']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-bold text-gray-700">{{ $row['success_pct'] !== null ? $row['success_pct'] . '%' : '—' }}</td>
                                    <td class="px-4 py-2.5 text-right font-black font-mono text-gray-900">৳{{ number_format($row['amount'], 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="px-4 py-2 text-[10px] text-gray-400">Click a row to filter the list by that source. Success = delivered ÷ (delivered + returned + cancelled).</p>
                </div>
            @endif

            {{-- Area details (full width) --}}
            @if (! empty($areaStats))
                <div x-show="panel === 'area'" x-cloak class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead>
                            <tr class="bg-gray-50 text-gray-500 uppercase tracking-wider text-[10px]">
                                <th class="px-4 py-2 text-left font-bold">City</th>
                                <th class="px-3 py-2 text-right font-bold">Orders</th>
                                <th class="px-3 py-2 text-right font-bold">Delivered</th>
                                <th class="px-3 py-2 text-right font-bold">Returned</th>
                                <th class="px-3 py-2 text-right font-bold">Cancelled</th>
                                <th class="px-3 py-2 text-right font-bold">RTO %</th>
                                <th class="px-3 py-2 text-right font-bold">Success</th>
                                <th class="px-4 py-2 text-right font-bold">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($areaStats as $row)
                                <tr wire:key="area-row-{{ $loop->index }}"
                                    @if ($row['area'] !== 'Unknown') wire:click="filterByCity(@js($row['area']))" @endif
                                    class="{{ $row['area'] !== 'Unknown' ? 'cursor-pointer hover:bg-gray-50' : '' }} transition-colors">
                                    <td class="px-4 py-2.5 font-bold text-gray-800">{{ $row['area'] }}</td>
                                    <td class="px-3 py-2.5 text-right font-black text-gray-900">{{ number_format($row['count']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-emerald-700">{{ number_format($row['delivered']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-orange-700">{{ number_format($row['returned']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-rose-700">{{ number_format($row['cancelled']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-black {{ ($row['rto_pct'] ?? 0) >= 30 ? 'text-red-600' : 'text-gray-700' }}">{{ $row['rto_pct'] !== null ? $row['rto_pct'] . '%' : '—' }}</td>
                                    <td class="px-3 py-2.5 text-right font-bold text-gray-700">{{ $row['success_pct'] !== null ? $row['success_pct'] . '%' : '—' }}</td>
                                    <td class="px-4 py-2.5 text-right font-black font-mono text-gray-900">৳{{ number_format($row['amount'], 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="px-4 py-2 text-[10px] text-gray-400">Click a city to filter the list. RTO % = returned ÷ (delivered + returned + cancelled). Red at 30% or more.</p>
                </div>
            @endif
        </div>
    @endif

    {{-- Active product filter chips + stat cards (same line) --}}
    @if ($productFilterSelected->isNotEmpty())
        @php
            $statCards = [
                'total'      => ['Total',      'bg-slate-50 border-slate-200 text-slate-800',       'text-slate-500'],
                'delivered'  => ['Delivered',  'bg-emerald-50 border-emerald-200 text-emerald-800', 'text-emerald-600'],
                'in_courier' => ['In Courier', 'bg-indigo-50 border-indigo-200 text-indigo-800',    'text-indigo-600'],
                'pending'    => ['Pending',    'bg-amber-50 border-amber-200 text-amber-800',       'text-amber-600'],
                'returned'   => ['Returned',   'bg-orange-50 border-orange-200 text-orange-800',    'text-orange-600'],
                'cancelled'  => ['Cancelled',  'bg-rose-50 border-rose-200 text-rose-800',          'text-rose-600'],
            ];
        @endphp
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 bg-white border border-gray-100 rounded-2xl shadow-sm px-3 py-2.5">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Products:</span>
                @foreach ($productFilterSelected as $p)
                    <span wire:key="pf-chip-{{ $p->id }}"
                        class="inline-flex items-center gap-1.5 text-xs font-bold bg-primary-50 text-primary-700 border border-primary-200 pl-3 pr-1.5 py-1 rounded-full max-w-full">
                        <span class="truncate max-w-[220px]">{{ $p->name }}</span>
                        <button type="button" wire:click="removeProductFilter({{ $p->id }})"
                            class="w-4 h-4 inline-flex items-center justify-center rounded-full hover:bg-primary-100 hover:text-primary-900 transition"
                            aria-label="Remove {{ $p->name }}">×</button>
                    </span>
                @endforeach
                <button type="button" wire:click="clearProductFilter"
                    class="text-xs font-bold text-gray-500 hover:text-gray-800 hover:underline">Clear products</button>
            </div>

            @if (! empty($productStats))
                <div class="flex flex-wrap items-stretch gap-2 lg:ml-auto">
                    @foreach ($statCards as $key => [$label, $cardClass, $subClass])
                        <div wire:key="pf-stat-{{ $key }}" class="rounded-xl border px-3 py-1.5 min-w-[104px] {{ $cardClass }}">
                            <p class="text-[10px] font-bold uppercase tracking-wider {{ $subClass }}">{{ $label }}</p>
                            <p class="text-sm font-black font-mono leading-tight">৳{{ number_format($productStats[$key]['amount'], 0) }}</p>
                            <p class="text-[10px] font-semibold {{ $subClass }}">{{ number_format($productStats[$key]['count']) }} {{ \Illuminate\Support\Str::plural('order', $productStats[$key]['count']) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Courier settlement figures for the selected products --}}
        @if (! empty($productStats['settlement']))
            @php
                $st = $productStats['settlement'];
                $settleCards = [
                    ['Collected',     $st['collected'], 'text-gray-900'],
                    ['Delivery fee',  $st['delivery'],  'text-gray-900'],
                    ['COD fee',       $st['cod'],       'text-gray-900'],
                    ['Return fee',    $st['return'],    'text-gray-900'],
                    ['Total charges', $st['charges'],   'text-rose-700'],
                    ['Net payout',    $st['net'],       'text-gray-900'],
                    ['Product cost',  $st['cogs'],      'text-gray-900'],
                    ['Profit',        $st['profit'],    $st['profit'] < 0 ? 'text-red-600' : 'text-emerald-700'],
                ];
            @endphp
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm px-3 py-3 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                        Courier settlements · {{ number_format($st['settled_orders']) }} settled {{ \Illuminate\Support\Str::plural('order', $st['settled_orders']) }}
                    </span>
                    <span class="text-[10px] text-gray-400">Charges are split across products by line value</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-9 gap-2">
                    @foreach ($settleCards as [$label, $value, $valueClass])
                        <div wire:key="pf-settle-{{ $label }}" class="rounded-xl border border-gray-100 bg-gray-50 px-3 py-1.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ $label }}</p>
                            <p class="text-sm font-black font-mono leading-tight {{ $valueClass }}">৳{{ number_format($value, 2) }}</p>
                        </div>
                    @endforeach

                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-1.5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Unsettled</p>
                        <p class="text-sm font-black font-mono leading-tight text-amber-800">৳{{ number_format($st['unsettled_amount'], 2) }}</p>
                        <p class="text-[10px] font-semibold text-amber-600">{{ number_format($st['unsettled_orders']) }} {{ \Illuminate\Support\Str::plural('order', $st['unsettled_orders']) }}</p>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- ============================================================
         MOBILE / TABLET — Card list (< lg)
    ============================================================ --}}
    <div class="lg:hidden space-y-3">
        @if ($orders->isNotEmpty())
            <div wire:key="mobile-select-all" class="flex items-center justify-between gap-3 bg-white rounded-2xl border border-gray-200 shadow-sm px-4 py-3">
                <label class="flex flex-1 items-center gap-3 min-w-0 cursor-pointer">
                    <input type="checkbox" wire:model.live="selectAll"
                        class="w-5 h-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">
                    <span class="text-sm font-bold text-gray-800">Select all on this page ({{ $orders->count() }})</span>
                </label>
                @if (count($selectedOrders) > 0)
                    <span class="text-xs font-black text-primary-700 shrink-0">{{ count($selectedOrders) }} selected</span>
                @endif
            </div>
        @endif

        @forelse ($orders as $order)
            @php $orderRank = $customerOrderCounts[$order->customer_phone] ?? 1; @endphp
            <div wire:key="order-card-{{ $order->id }}"
                 x-data
                 x-on:click="
                    if (! $event.target.closest('a, button, input, select, textarea, label') && ! window.getSelection().toString()) {
                        if ($event.ctrlKey || $event.metaKey) {
                            window.open('{{ route('admin.orders.show', $order->id) }}', '_blank');
                        } else {
                            window.location.href = '{{ route('admin.orders.show', $order->id) }}';
                        }
                    }
                 "
                 class="rounded-2xl border shadow-sm p-4 cursor-pointer transition
                        {{ match (true) {
                            $order->status === 'returned'          => 'order-row-returned',
                            $order->status === 'cancelled'         => 'order-row-cancelled',
                            (bool) $order->is_flagged              => 'order-row-flagged bg-red-100 border-red-200 active:bg-red-200',
                            in_array($order->id, $selectedOrders)  => 'bg-white border-primary-300 ring-1 ring-primary-100 active:bg-gray-50',
                            $order->needs_attention                => 'bg-amber-50 border-amber-200 active:bg-gray-50',
                            default                                => 'bg-white border-gray-100 active:bg-gray-50',
                        } }}">

                <div class="flex items-start gap-3">
                    <input type="checkbox" wire:model.live="selectedOrders" value="{{ $order->id }}"
                        class="w-5 h-5 mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-black text-gray-900 truncate">
                                    #{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                                </p>
                                <div class="flex items-center gap-2 mt-1.5">
                                    <span class="keep-colors shrink-0"><x-admin.courier-history-circle :order="$order" /></span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-gray-700 truncate">{{ $order->customer_name }}</p>
                                        <x-admin.copy-text :text="$order->customer_phone" class="text-xs font-mono text-gray-500" />
                                        <x-admin.courier-summary :order="$order" />
                                    </div>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-sm font-bold text-primary-600">৳{{ number_format($order->total, 2) }}</span>
                                @include('livewire.admin.partials.profit-badge', ['profit' => $profitInfo[$order->id] ?? null])
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            <x-admin.status-pill :status="$order->status" />
                            <x-admin.status-pill :status="$order->payment_status" :map="['paid' => 'bg-green-100 text-green-800', 'unpaid' => 'bg-red-100 text-red-800', 'refunded' => 'bg-gray-200 text-gray-700']" />
                            <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">{{ $order->sales_channel_label }}</span>
                            @include('livewire.admin.partials.confirmed-badge', ['order' => $order])
                            @include('livewire.admin.partials.duplicate-badge', ['count' => $duplicateCounts[$order->id] ?? 0])
                            <x-admin.source-badge :source="$order->traffic_source" />
                            @if ($orderRank > 5)
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded border border-amber-200 bg-amber-50 text-amber-800">VIP</span>
                            @else
                                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded border border-blue-200/50 bg-blue-50 text-blue-700">{{ \App\Models\Order::ordinal($orderRank) }} order</span>
                            @endif
                            @if ($order->is_flagged)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-red-50 text-red-600 border border-red-200">🚩 Flagged</span>
                            @endif
                            @include('livewire.admin.partials.settlement-badge', ['info' => $settlementInfo[$order->id] ?? null])
                            @include('livewire.admin.partials.status-age', ['age' => $statusAge[$order->id] ?? null])
                            @if ($order->courier)
                                <div class="inline-flex items-center gap-1 bg-indigo-100 text-indigo-700 px-2 py-1 rounded-md border border-indigo-200">
                                    <span class="text-[10px] font-bold uppercase">{{ $order->courier }}</span>
                                    <button type="button" wire:click.stop="syncCourierStatus({{ $order->id }})" title="Sync Courier Status"
                                        class="hover:text-indigo-900 transition ml-0.5">
                                        <svg wire:loading.remove wire:target="syncCourierStatus({{ $order->id }})" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        <svg wire:loading wire:target="syncCourierStatus({{ $order->id }})" class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    </button>
                                </div>
                            @elseif ($order->isDirectDelivery())
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-violet-100 text-violet-800 border border-violet-200">🛵 Direct Delivery</span>
                            @elseif ($order->needs_attention)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-amber-100 text-amber-800">Unbooked</span>
                            @endif
                        </div>

                        @if ($order->status === 'cancelled' && $order->cancel_reason)
                            <p class="mt-2 text-[11px] font-semibold text-rose-700 bg-rose-50 border border-rose-100 rounded-lg px-2.5 py-1.5 break-words">
                                ❌ {{ $order->cancel_reason }}
                            </p>
                        @endif
                        @if ($order->status === 'on_hold' && $order->hold_reason)
                            <p class="mt-2 text-[11px] font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 break-words">⏸ {{ $order->hold_reason }}</p>
                        @endif
                        @if ($order->courier && $order->courier_status)
                            <div class="mt-2">
                                <x-admin.courier-status :status="$order->courier_status" />
                            </div>
                        @endif

                        @if ($order->courier && $order->consignment_id)
                            <div class="flex items-center gap-1.5 mt-2">
                                <span class="text-[11px] text-gray-400 font-semibold">CID</span>
                                <x-admin.copy-text :text="$order->consignment_id" class="text-[11px] font-mono font-bold text-gray-800" />
                            </div>
                        @endif

                        @if ($order->latestTrackingEvent)
                            <p class="mt-2 text-[11px] text-gray-600 leading-snug line-clamp-2">
                                🚚 {{ $order->latestTrackingEvent->message }}
                                <span class="text-gray-400">· {{ $order->latestTrackingEvent->event_at?->diffForHumans() }}</span>
                            </p>
                        @endif

                        @include('livewire.admin.partials.order-items-summary', ['order' => $order])

                        @include('livewire.admin.partials.one-click-steadfast', ['order' => $order, 'match' => $oneClick[$order->id] ?? null, 'compact' => true])

                        <div class="flex items-center justify-between mt-3 text-xs text-gray-400 font-medium">
                            <span>{{ $order->items->count() }} item(s) · {{ $order->created_at->format('d M, h:i A') }}</span>
                        </div>

                        <div class="grid grid-cols-5 gap-1.5 mt-3">
                            <button type="button" wire:click="$dispatch('open-order-sms', { orderId: {{ $order->id }} })"
                                title="Send SMS" aria-label="Send SMS"
                                class="flex items-center justify-center h-10 rounded-xl text-emerald-700 bg-emerald-50 active:bg-emerald-100 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                            </button>
                        <x-admin.meta-purchase-button :order="$order" :icon-only="true" />

                        <button type="button" wire:click="openQuickView({{ $order->id }})"
                            title="Quick view" aria-label="Quick view"
                            class="flex items-center justify-center h-10 rounded-xl text-gray-700 bg-gray-100 active:bg-gray-200 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>

                        <a href="{{ route('orders.invoice', $order->id) }}" target="_blank"
                            title="Invoice" aria-label="Invoice"
                            class="flex items-center justify-center h-10 rounded-xl text-indigo-700 bg-indigo-50 active:bg-indigo-100 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        </a>

                        <a href="{{ route('admin.orders.thermal-labels', ['ids' => $order->id, 'size' => '2x3']) }}" target="_blank"
                            title="Print label" aria-label="Print label"
                            class="flex items-center justify-center h-10 rounded-xl text-gray-700 bg-gray-100 active:bg-gray-200 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        </a>
                    </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-500 font-medium text-sm">
                No orders match your filters.
            </div>
        @endforelse
    </div>

    {{-- ============================================================
         DESKTOP — Solid, sortable table (lg and up)
    ============================================================ --}}
    <div class="hidden lg:block bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" wire:model.live="selectAll"
                                class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                        </th>
                        <x-admin.th-sort field="created_at" label="Invoice No / Time" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="customer_name" label="Customer Name" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="payment_method" label="Method" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Courier &amp; Tracking</th>
                        <x-admin.th-sort field="total" label="Amount" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="status" label="Status" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Action</th>
                        <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Quick</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300">
                    @forelse ($orders as $order)
                        @php $orderRank = $customerOrderCounts[$order->customer_phone] ?? 1; @endphp
                        <tr wire:key="order-row-{{ $order->id }}"
                            x-data
                            x-on:click="
                                if (! $event.target.closest('a, button, input, select, textarea, label') && ! window.getSelection().toString()) {
                                    if ($event.ctrlKey || $event.metaKey) {
                                        window.open('{{ route('admin.orders.show', $order->id) }}', '_blank');
                                    } else {
                                        window.location.href = '{{ route('admin.orders.show', $order->id) }}';
                                    }
                                }
                            "
                            class="cursor-pointer transition-colors
                                   {{ match (true) {
                                        $order->status === 'returned'         => 'order-row-returned',
                                        $order->status === 'cancelled'        => 'order-row-cancelled',
                                        (bool) $order->is_flagged             => 'order-row-flagged bg-red-100 hover:bg-red-200',
                                        in_array($order->id, $selectedOrders) => 'bg-primary-50/30 hover:bg-primary-50/50',
                                        $order->needs_attention               => 'bg-amber-50/30 hover:bg-gray-50',
                                        default                               => 'hover:bg-gray-50',
                                   } }}">
                            <td class="px-4 py-3.5">
                                <input type="checkbox" wire:model.live="selectedOrders" value="{{ $order->id }}"
                                    class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="text-sm font-black text-gray-900 hover:text-primary-600 transition">
                                    {{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                                </a>
                                <p class="text-[11px] text-gray-500 mt-0.5 whitespace-nowrap">
                                    {{ $order->created_at->format('M j, Y g:i A') }}
                                </p>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span class="text-[10px] font-medium bg-gray-100 text-gray-600 px-1.5 py-0.5 rounded">{{ $order->sales_channel_label }}</span>
                                    @include('livewire.admin.partials.duplicate-badge', ['count' => $duplicateCounts[$order->id] ?? 0])
                                    <x-admin.source-badge :source="$order->traffic_source" />
                                    @if ($orderRank > 5)
                                        <span class="text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 px-1.5 py-0.5 rounded">VIP</span>
                                    @else
                                        <span class="text-[10px] font-medium bg-blue-50 text-blue-700 border border-blue-200/50 px-1.5 py-0.5 rounded">{{ \App\Models\Order::ordinal($orderRank) }} order</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <span class="keep-colors shrink-0"><x-admin.courier-history-circle :order="$order" /></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800">{{ $order->customer_name }}</p>
                                        <x-admin.copy-text :text="$order->customer_phone" class="text-xs text-gray-500" />
                                        <x-admin.courier-summary :order="$order" />
                                        @include('livewire.admin.partials.order-items-summary', ['order' => $order])
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-sm font-semibold text-gray-700 capitalize">
                                {{ $order->payment_method ?: '—' }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($order->courier)
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200 capitalize">{{ $order->courier }}</span>
                                            <x-admin.courier-status :status="$order->courier_status" />
                                            <button type="button" wire:click="syncCourierStatus({{ $order->id }})" title="Sync Courier Status"
                                                class="text-gray-400 hover:text-primary-600 transition ml-1">
                                                <svg wire:loading.remove wire:target="syncCourierStatus({{ $order->id }})" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                <svg wire:loading wire:target="syncCourierStatus({{ $order->id }})" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                            </button>
                                        </div>
                                        @if ($order->consignment_id)
                                            <div class="flex items-center gap-1">
                                                <span class="text-[11px] text-gray-400 font-semibold">CID</span>
                                                <x-admin.copy-text :text="$order->consignment_id" class="text-[11px] font-mono font-bold text-gray-800" />
                                            </div>
                                        @endif
                                        @if ($order->tracking_number && $order->tracking_number !== $order->consignment_id)
                                            <p class="text-[11px] font-mono text-indigo-700 font-medium">{{ $order->tracking_number }}</p>
                                        @endif
                                        @if ($order->latestTrackingEvent)
                                            <p class="text-[11px] text-gray-600 leading-snug max-w-[230px] line-clamp-2"
                                               title="{{ $order->latestTrackingEvent->message }}">{{ $order->latestTrackingEvent->message }}</p>
                                            <p class="text-[10px] text-gray-400">{{ $order->latestTrackingEvent->event_at?->diffForHumans() }}</p>
                                        @endif
                                    </div>
                                @elseif ($order->isDirectDelivery())
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-violet-100 text-violet-800 border border-violet-200">🛵 Direct Delivery</span>
                                        <p class="text-[10px] text-gray-400">Own team · no courier</p>
                                    </div>
                                @elseif ($order->courier_state === 'none')
                                    <span class="text-[11px] font-medium text-gray-400">No courier</span>
                                @else
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200/60">Unbooked</span>
                                        @if ($order->suggestedCourier())
                                            <p class="text-[10px] text-gray-400">Suggested: {{ ucfirst($order->suggestedCourier()) }}</p>
                                        @endif
                                        @include('livewire.admin.partials.one-click-steadfast', ['order' => $order, 'match' => $oneClick[$order->id] ?? null, 'compact' => true])
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-sm font-black text-gray-900">৳{{ number_format($order->total, 2) }}</span>
                                @include('livewire.admin.partials.profit-badge', ['profit' => $profitInfo[$order->id] ?? null])
                                <div class="mt-1">
                                    <x-admin.status-pill :status="$order->payment_status" :map="['paid' => 'bg-green-100 text-green-800', 'unpaid' => 'bg-red-100 text-red-800', 'refunded' => 'bg-gray-200 text-gray-700']" />
                                </div>
                                <div class="mt-1">
                                    @include('livewire.admin.partials.settlement-badge', ['info' => $settlementInfo[$order->id] ?? null])
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-admin.status-pill :status="$order->status" />
                                @include('livewire.admin.partials.status-age', ['age' => $statusAge[$order->id] ?? null])
                                <div class="mt-1.5">
                                    @include('livewire.admin.partials.confirmed-badge', ['order' => $order])
                                    <x-admin.meta-purchase-button :order="$order" />
                                </div>
                                @if ($order->status === 'cancelled' && $order->cancel_reason)
                                    <p class="mt-1 text-[10px] font-semibold text-red-900 leading-snug max-w-[180px] line-clamp-2"
                                       title="{{ $order->cancel_reason }}">{{ $order->cancel_reason }}</p>
                                @endif
                                @if ($order->status === 'on_hold' && $order->hold_reason)
                                    <p class="mt-1 text-[10px] font-semibold text-slate-700 leading-snug max-w-[180px] line-clamp-2"
                                       title="{{ $order->hold_reason }}">⏸ {{ $order->hold_reason }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <select wire:key="status-select-{{ $order->id }}-{{ $statusSelectNonce }}"
                                    wire:change="handleStatusChange({{ $order->id }}, $event.target.value)"
                                    class="text-xs font-bold rounded-lg px-2 py-1.5 border border-gray-200 focus:ring-2 focus:ring-primary-500 cursor-pointer">
                                    @foreach ($orderStatuses as $key => $meta)
                                        @continue($key === 'lost' && $order->status !== 'lost')
                                        <option value="{{ $key }}" @selected($order->status === $key)>{{ $meta['label'] }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <button type="button" wire:click="$dispatch('open-order-sms', { orderId: {{ $order->id }} })"
                                    title="Send SMS" aria-label="Send SMS"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                </button>
                                <button type="button" wire:click="openQuickView({{ $order->id }})"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-primary-600 hover:bg-primary-50 transition" title="Quick View">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                                <a href="{{ route('orders.invoice', $order->id) }}" target="_blank"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-primary-600 hover:bg-primary-50 transition" title="Download Invoice">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                                </a>
                                <a href="{{ route('admin.orders.thermal-labels', ['ids' => $order->id, 'size' => '2x3']) }}" target="_blank"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-primary-600 hover:bg-primary-50 transition" title="Print Thermal Label">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-16 text-center text-gray-500 font-medium">No orders match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($orders->hasPages())
        <div class="bg-white rounded-2xl border border-gray-100 px-4 py-3">
            {{ $orders->links('livewire.admin.partials.pagination') }}
        </div>
    @endif

    @endif

    {{-- ============================================================
         INCOMPLETE ORDERS TAB
    ============================================================ --}}
    @if ($mainTab === 'incomplete')
        <div class="flex items-center gap-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-2.5">
            <div class="relative flex-1 min-w-0">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" wire:model.live.debounce.300ms="incompleteSearch" placeholder="Search by name or phone"
                    class="w-full h-10 pl-10 pr-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div class="flex shrink-0 gap-1 rounded-xl bg-slate-100 p-1" role="group" aria-label="Layout">
                @foreach (['grid' => ['Grid', 'M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v4H4zM14 15h6v4h-6z'], 'list' => ['List', 'M4 6h16M4 12h16M4 18h16']] as $viewKey => [$viewLabel, $iconPath])
                    <button type="button" wire:key="io-view-{{ $viewKey }}" wire:click="setIncompleteView('{{ $viewKey }}')"
                        aria-pressed="{{ $incompleteView === $viewKey ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-bold transition {{ $incompleteView === $viewKey ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}"/></svg>
                        <span class="hidden sm:inline">{{ $viewLabel }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div wire:loading.class="opacity-60" wire:target="setIncompleteView, incompleteSearch"
            class="{{ $incompleteView === 'list' ? 'space-y-2' : 'grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3' }}">
            @forelse ($incompleteOrders as $io)
                @php
                    $csKey = array_key_exists($io->call_status ?? '', \App\Livewire\Admin\Orders::CALL_STATUSES) ? $io->call_status : 'not_called';
                    $hours = $io->last_activity_at ? $io->last_activity_at->diffInHours(now()) : null;

                    // Fresh leads are the most likely to convert.
                    [$heatBorder, $heatBadge, $heatLabel] = match (true) {
                        $hours !== null && $hours < 1  => ['border-emerald-500', 'bg-emerald-50 text-emerald-700', 'Hot'],
                        $hours !== null && $hours < 24 => ['border-amber-400', 'bg-amber-50 text-amber-700', 'Warm'],
                        default                        => ['border-slate-300', 'bg-slate-100 text-slate-600', 'Cold'],
                    };

                    $cart = \App\Services\IncompleteCartService::lines($io);
                @endphp

                @include('livewire.admin.partials.incomplete-' . ($incompleteView === 'list' ? 'row' : 'card'))
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm font-medium">
                    {{ $incompleteSearch !== '' ? 'No incomplete orders match your search.' : 'No incomplete orders right now.' }}
                </div>
            @endforelse
        </div>

        @if ($incompleteOrders->hasPages())
            <div class="bg-white rounded-2xl border border-slate-200 px-4 py-3">
                {{ $incompleteOrders->links('livewire.admin.partials.pagination') }}
            </div>
        @endif
    @endif

    {{-- Incomplete order popups: cart editor and staff note (each checks its own state) --}}
    @include('livewire.admin.partials.incomplete-modals')
    @include('livewire.admin.partials.courier-note-modal')
    <livewire:admin.order-sms />

    {{-- ============================================================
         CONFIRM INCOMPLETE ORDER MODAL — phone-confirmed → real order
    ============================================================ --}}
    @if ($confirmingIncomplete || $manualOrder)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" wire:click="closeConfirmIncomplete"></div>

            <div class="relative bg-white w-full sm:max-w-2xl sm:rounded-3xl rounded-t-3xl shadow-2xl
                        max-h-[92vh] sm:max-h-[90vh] overflow-hidden flex flex-col">

                {{-- Header --}}
                <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center justify-between shrink-0">
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-black text-gray-900">{{ $manualOrder ? 'Create Order' : 'Confirm Order' }}</h2>
                        <p class="text-xs text-gray-500 font-medium">
                            {{ $manualOrder ? 'Enter the customer and items to create an order manually.' : 'Review or edit the details, then create the real order.' }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeConfirmIncomplete" class="text-gray-400 hover:text-gray-900 bg-gray-50 p-2 rounded-full transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Body --}}
                <div class="overflow-y-auto p-5 flex-1 space-y-5">

                    @if ($errors->any())
                        <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-3">
                            <ul class="space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li class="text-xs font-semibold text-red-700">• {{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Customer --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Name</label>
                            <input type="text" wire:model="ic_name" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Phone</label>
                            <input type="text" wire:model="ic_phone" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Email (optional)</label>
                            <input type="email" wire:model="ic_email" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Address</label>
                            <textarea wire:model="ic_address" rows="2" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">City</label>
                            <input type="text" wire:model="ic_city" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Thana / Postal</label>
                            <input type="text" wire:model="ic_postal" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Shipping Zone</label>
                            <select wire:model.live="ic_zone_id" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                                <option value="">No zone</option>
                                @foreach ($icZones as $zone)
                                    <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Payment Method</label>
                            <select wire:model.live="ic_payment_method" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                                <option value="cod">Cash on Delivery</option>
                                <option value="bkash">bKash (marked paid)</option>
                                <option value="nagad">Nagad (marked paid)</option>
                                <option value="card">Card (marked paid)</option>
                            </select>
                        </div>
                    </div>

                    @if ($manualOrder)
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Order came from</label>
                            <select wire:model="ic_traffic_source" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                                @foreach (\App\Services\TrafficSource::MANUAL_SOURCES as $manualKey)
                                    <option value="{{ $manualKey }}">{{ \App\Services\TrafficSource::label($manualKey) }}</option>
                                @endforeach
                            </select>
                            @error('ic_traffic_source') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    {{-- Items --}}
                    <div class="border-t border-gray-100 pt-5 space-y-3">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Items</h4>

                        @forelse ($ic_items as $index => $item)
                            <div wire:key="ic-item-{{ $index }}-{{ $item['product_id'] ?? 'x' }}"
                                 class="bg-gray-50 border border-gray-100 rounded-xl p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800">{{ $item['name'] }}</p>
                                        @if (! empty($item['variant']))
                                            <p class="text-[11px] font-bold text-primary-600 uppercase tracking-wide mt-0.5">{{ $item['variant'] }}</p>
                                        @endif
                                    </div>
                                    <button type="button" wire:click="removeIcItem({{ $index }})"
                                        class="text-xs font-bold text-red-500 hover:text-red-700 shrink-0">Remove</button>
                                </div>
                                <div class="grid grid-cols-3 gap-2 mt-2.5 items-end">
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Unit Price ৳</label>
                                        <input type="number" step="0.01" min="0" wire:model.blur="ic_items.{{ $index }}.price"
                                            class="w-full px-2.5 py-2 text-sm border border-gray-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Qty</label>
                                        <input type="number" step="1" min="1" wire:model.blur="ic_items.{{ $index }}.quantity"
                                            class="w-full px-2.5 py-2 text-sm border border-gray-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Line Total</p>
                                        <p class="text-sm font-black text-gray-900 py-2">৳{{ number_format((float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 0), 2) }}</p>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                {{ $manualOrder ? '⚠️ No products yet. Add a product below.' : '⚠️ No cart items were recorded for this customer. Add a product below.' }}
                            </p>
                        @endforelse

                        {{-- Add product (searchable picker with images) --}}
                        <div wire:key="ic-product-picker" x-data="{ open: false }"
                             x-on:click.outside="open = false"
                             x-on:keydown.escape="open = false">
                            <div class="relative">
                                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <input type="text" wire:model.live.debounce.300ms="ic_product_search"
                                    x-on:focus="open = true; $nextTick(() => $refs.results.scrollIntoView({ block: 'nearest', behavior: 'smooth' }))"
                                    x-on:click="open = true"
                                    x-on:input="open = true"
                                    placeholder="Search product to add…" autocomplete="off"
                                    class="w-full pl-10 pr-20 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                                <span wire:loading wire:target="ic_product_search"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-gray-400">
                                    Searching…
                                </span>
                            </div>

                            @error('ic_add_product_id') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror

                            <div x-ref="results" x-show="open" x-cloak
                                 class="mt-2 max-h-72 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-sm divide-y divide-gray-100">
                                @forelse ($icProducts as $product)
                                    @php
                                        $inOrder  = (int) collect($ic_items)->where('product_id', $product->id)->sum('quantity');
                                    @endphp
                                    <button type="button" wire:key="ic-product-option-{{ $product->id }}"
                                        wire:click="addIcProduct({{ $product->id }})"
                                        wire:loading.attr="disabled" wire:target="addIcProduct"
                                        x-on:click="open = false"
                                        class="w-full flex items-center gap-3 px-3 py-2 text-left hover:bg-primary-50 focus:bg-primary-50 focus:outline-none transition disabled:opacity-60">
                                        @include('livewire.admin.partials.product-thumb', ['product' => $product])
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-bold text-gray-800 break-words">{{ $product->name }}</span>
                                            <span class="block text-xs font-semibold text-primary-600 mt-0.5">৳{{ number_format($product->effective_price, 2) }}</span>
                                        </span>
                                        @if ($inOrder > 0)
                                            <span class="shrink-0 text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Added × {{ $inOrder }}
                                            </span>
                                        @endif
                                    </button>
                                @empty
                                    <p class="px-3 py-3 text-xs text-gray-400">
                                        {{ trim($ic_product_search) !== '' ? 'No products match your search.' : 'No active products found.' }}
                                    </p>
                                @endforelse

                                @if ($icProducts->count() >= 20)
                                    <p class="px-3 py-2 text-[11px] text-gray-400">Showing the first 20. Type to narrow down.</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Totals --}}
                    <div class="bg-gray-900 text-white rounded-2xl p-5 space-y-3">
                        <div class="flex justify-between text-sm text-gray-400 font-medium">
                            <span>Subtotal</span>
                            <span class="text-white">৳{{ number_format($this->icSubtotal, 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 text-sm text-gray-400 font-medium">
                            <span>Shipping</span>
                            <input type="number" step="0.01" min="0" wire:model.blur="ic_shipping_cost"
                                class="w-28 px-2.5 py-1.5 text-sm text-right text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div class="flex items-center justify-between gap-3 text-sm text-gray-400 font-medium">
                            <span>Discount</span>
                            <input type="number" step="0.01" min="0" wire:model.blur="ic_discount"
                                class="w-28 px-2.5 py-1.5 text-sm text-right text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div class="flex justify-between items-end border-t border-gray-700 pt-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total ({{ strtoupper($ic_payment_method) }})</span>
                            <span class="text-2xl font-black text-primary-400">৳{{ number_format($this->icTotal, 2) }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Order Note (optional)</label>
                        <textarea wire:model="ic_notes" rows="2" placeholder="e.g. Confirmed by phone on {{ now()->format('d M') }}"
                            class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                    </div>

                    @if ($manualOrder)
                        <p class="text-xs text-gray-400">
                            Manual orders have no ad attribution, so no Meta <strong>Purchase</strong> event is sent automatically.
                            You can send it later from the order's Fraud tab.
                        </p>
                    @else
                        <p class="text-xs text-gray-400">
                            Creating this order marks the incomplete record as recovered and sends the
                            <strong>Purchase</strong> event to Meta automatically.
                        </p>
                    @endif
                </div>

                {{-- Footer --}}
                <div class="px-5 py-3.5 border-t border-gray-100 flex gap-2 shrink-0">
                    <button type="button" wire:click="closeConfirmIncomplete"
                        class="px-4 py-3 text-sm font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition">
                        Cancel
                    </button>
                    @if ($manualOrder)
                        <button type="button" wire:click="createManualOrder"
                            wire:loading.attr="disabled" wire:target="createManualOrder"
                            class="flex-1 py-3 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed rounded-xl transition shadow-sm">
                            <span wire:loading.remove wire:target="createManualOrder">+ Create Order</span>
                            <span wire:loading wire:target="createManualOrder">Creating order…</span>
                        </button>
                    @else
                        <button type="button" wire:click="confirmIncompleteOrder"
                            wire:loading.attr="disabled" wire:target="confirmIncompleteOrder"
                            class="flex-1 py-3 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed rounded-xl transition shadow-sm">
                            <span wire:loading.remove wire:target="confirmIncompleteOrder">✓ Confirm &amp; Create Order</span>
                            <span wire:loading wire:target="confirmIncompleteOrder">Creating order…</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ============================================================
         QUICK-VIEW DRAWER — fast triage panel, separate from the full
         Details page/modal above (see Q12: both buttons kept)
    ============================================================ --}}
    @if ($quickViewOrder)
        @php
            $qv = $quickViewOrder;
            $qvRank = $customerOrderCounts[$qv->customer_phone] ?? null;
        @endphp
        <div class="fixed inset-0 z-50 flex items-end sm:items-stretch sm:justify-end">
            <div class="absolute inset-0 bg-black/40" wire:click="closeQuickView"></div>

            <aside class="relative bg-white w-full sm:w-96 sm:max-w-[90vw] h-full shadow-2xl overflow-y-auto z-10 flex flex-col">

                {{-- Header --}}
                <div class="p-4 border-b border-gray-100 flex items-center justify-between bg-white sticky top-0 z-10">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-[11px] font-semibold text-primary-700 bg-primary-50 px-2 py-0.5 rounded border border-primary-200">Quick View</span>
                            @if ($qv->needs_attention)
                                <span class="text-[10px] font-medium text-amber-800 bg-amber-100 px-1.5 py-0.5 rounded">Needs Booking</span>
                            @endif
                        </div>
                        <h3 class="text-sm font-bold text-gray-900 mt-1">
                            {{ $qv->order_number ?? str_pad($qv->id, 6, '0', STR_PAD_LEFT) }}
                        </h3>
                    </div>
                    <button type="button" wire:click="closeQuickView" class="text-gray-400 hover:text-gray-600 p-1 rounded transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="flex-1 p-4 space-y-5 text-xs">

                    @if ($errors->any())
                        <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-3">
                            @foreach ($errors->all() as $error)
                                <p class="text-xs font-semibold text-red-700">• {{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    {{-- SECTION 1: Courier Booking Hub --}}
                    <div class="rounded-xl border border-primary-200 bg-primary-50/20 p-3 space-y-3">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-primary-700 flex items-center gap-1.5">
                            🚚 Courier Booking Hub
                        </h4>

                        @if ($qv->isDirectDelivery())
                            <div class="p-2.5 bg-violet-50 rounded-lg border border-violet-200 space-y-1">
                                <p class="text-[11px] font-bold text-violet-800">🛵 Direct Delivery</p>
                                <p class="text-[11px] text-violet-700">Delivered by your own team, no courier booked. Update the status below as it progresses.</p>
                            </div>
                        @elseif ($qv->courier)
                            <div class="p-2.5 bg-white rounded-lg border border-gray-200 space-y-1.5">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="text-gray-500">Booked via:</span>
                                    <span class="font-bold text-gray-900 capitalize">{{ $qv->courier }}</span>
                                </div>
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="text-gray-500">Consignment:</span>
                                    <span class="font-mono font-bold text-gray-900">{{ $qv->consignment_id }}</span>
                                </div>
                                @if ($qv->courier_status)
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-gray-500">Status:</span>
                                        <span class="font-bold text-gray-900">{{ $qv->courier_status }}</span>
                                    </div>
                                @endif
                            </div>

                            <button type="button" wire:click="syncCourierStatus({{ $qv->id }})"
                                class="w-full py-2 bg-white hover:bg-gray-50 text-primary-700 rounded-lg font-semibold text-xs border border-primary-200 transition flex items-center justify-center gap-1.5">
                                <span wire:loading.remove wire:target="syncCourierStatus({{ $qv->id }})">↻ Sync Courier Status</span>
                                <span wire:loading wire:target="syncCourierStatus({{ $qv->id }})">Syncing…</span>
                            </button>
                        @else
                            @if ($qv->suggestedCourier())
                                <p class="text-[11px] text-primary-700 bg-white border border-primary-200 rounded-lg px-2.5 py-1.5">
                                    💡 Suggested: <strong>{{ ucfirst($qv->suggestedCourier()) }}</strong> (from {{ $qv->shippingZone->name ?? 'zone default' }})
                                </p>
                            @endif

                            @include('livewire.admin.partials.one-click-steadfast', ['order' => $qv, 'match' => $quickViewMatch])

                            <div class="grid grid-cols-4 gap-1.5">
                                @foreach (['steadfast' => 'Steadfast', 'redx' => 'RedX', 'pathao' => 'Pathao', 'carrybee' => 'Carrybee'] as $val => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model.live="selectedCourier" value="{{ $val }}" class="sr-only">
                                        <div class="text-center py-2 rounded-lg border-2 text-[10px] font-bold transition
                                            {{ $selectedCourier === $val ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-100 text-gray-500' }}">
                                            {{ $label }}
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            @if ($selectedCourier === 'steadfast')
                                <div class="space-y-2">
                                    <input type="text" list="qv-sf-districts" wire:model.live.debounce.300ms="steadfastDistrictName"
                                        placeholder="District…" autocomplete="off"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2.5 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500">
                                    <datalist id="qv-sf-districts">
                                        @foreach ($this->steadfastDistricts as $d) <option value="{{ $d }}"> @endforeach
                                    </datalist>
                                    <input type="text" list="qv-sf-thanas" wire:model.live.debounce.300ms="steadfastThanaName"
                                        @disabled(! $steadfastDistrictName) placeholder="Thana…" autocomplete="off"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2.5 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500 disabled:bg-gray-100">
                                    <datalist id="qv-sf-thanas">
                                        @foreach ($this->steadfastThanas as $t) <option value="{{ $t }}"> @endforeach
                                    </datalist>
                                </div>
                            @endif

                            @if ($selectedCourier === 'carrybee')
                                <div class="space-y-2">
                                    <input type="text" list="qv-cb-cities" wire:model.live.debounce.300ms="carrybeeCityName"
                                        placeholder="City…" autocomplete="off"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2.5 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500">
                                    <datalist id="qv-cb-cities">
                                        @foreach ($carrybeeCities as $c) <option value="{{ $c['name'] }}"> @endforeach
                                    </datalist>
                                    <input type="text" list="qv-cb-zones" wire:model.live.debounce.300ms="carrybeeZoneName"
                                        @disabled(empty($carrybeeZones)) placeholder="Zone…" autocomplete="off"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2.5 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500 disabled:bg-gray-100">
                                    <datalist id="qv-cb-zones">
                                        @foreach ($carrybeeZones as $z) <option value="{{ $z['name'] }}"> @endforeach
                                    </datalist>
                                    @if (! empty($this->carrybeeStoreOptions))
                                        <select wire:model="carrybeeStoreId" class="w-full text-xs rounded-lg border border-gray-200 px-2.5 py-2 bg-white">
                                            @foreach ($this->carrybeeStoreOptions as $store)
                                                <option value="{{ $store['store_id'] }}">{{ $store['name'] }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <input type="number" wire:model.live.debounce.400ms="courierWeightGrams" min="1" max="25000"
                                        placeholder="Weight (grams)"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2.5 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500">
                                    @error('courierWeightGrams') <p class="text-red-500 text-[10px]">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            @if ($selectedCourier === 'pathao')
                                @include('livewire.admin.partials.pathao-booking', ['order' => $qv])
                            @endif

                            @include('livewire.admin.partials.courier-note-box', ['order' => $qv])

                            <button type="button" wire:click="bookShipment({{ $qv->id }})"
                                wire:loading.attr="disabled" wire:target="bookShipment({{ $qv->id }})"
                                class="w-full py-2 px-3 bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-semibold text-xs transition shadow-sm disabled:opacity-60">
                                <span wire:loading.remove wire:target="bookShipment({{ $qv->id }})">Book with {{ ucfirst($selectedCourier) }}</span>
                                <span wire:loading wire:target="bookShipment({{ $qv->id }})">Booking…</span>
                            </button>
                        @endif
                    </div>

                    {{-- SECTION 2: Customer Contact & Verification --}}
                    <div class="space-y-2">
                        <h4 class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Customer Contact &amp; Verification</h4>
                        <div class="p-3 bg-gray-50 rounded-lg border border-gray-200/80 space-y-2">
                            <div>
                                <p class="font-bold text-gray-900">{{ $qv->customer_name }}</p>
                                @if ($qvRank)
                                    <p class="text-[11px] text-gray-500">{{ $qvRank > 5 ? 'VIP customer' : \App\Models\Order::ordinal($qvRank) . ' order from this number' }}</p>
                                @endif
                                <p class="font-mono font-medium text-gray-800 mt-0.5">{{ $qv->customer_phone ?: '—' }}</p>
                            </div>

                            <div class="pt-2 border-t border-gray-200/60 grid grid-cols-1 gap-1.5">
                                @if ($qv->customer_phone)
                                    <a href="tel:{{ $qv->customer_phone }}" wire:click="confirmCall({{ $qv->id }})"
                                        class="py-1.5 px-2 bg-white hover:bg-gray-100 text-gray-700 rounded-lg font-medium text-[11px] border border-gray-200 transition text-center">
                                        📞 Call to Confirm
                                    </a>
                                @endif
                            </div>

                            @if ($qv->call_confirmed_at)
                                <p class="text-[10px] text-emerald-700 bg-emerald-50 border border-emerald-100 rounded px-2 py-1">
                                    ✓ Called {{ $qv->call_confirmed_at->diffForHumans() }}
                                    @if ($qv->callConfirmedBy) by {{ $qv->callConfirmedBy->name }} @endif
                                </p>
                            @endif

                            <div class="pt-2 border-t border-gray-200/60 flex items-center justify-between text-[11px]">
                                <span class="text-gray-500">Address Verified:</span>
                                <button type="button" wire:click="toggleAddressVerified({{ $qv->id }})"
                                    class="px-2 py-1 rounded-full text-[10px] font-bold transition
                                        {{ $qv->address_verified_at ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $qv->address_verified_at ? '✓ Verified' : 'Pending' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 3: Fulfillment Operations --}}
                    <div class="space-y-2">
                        <h4 class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Fulfillment Operations</h4>
                        <div class="p-3 bg-gray-50 rounded-lg border border-gray-200/80 space-y-2.5">
                            <div>
                                <label class="block text-[10px] font-semibold text-gray-600 mb-1">Order Status</label>
                                <select wire:key="qv-status-select-{{ $qv->id }}-{{ $statusSelectNonce }}"
                                    wire:change="handleStatusChange({{ $qv->id }}, $event.target.value)"
                                    class="w-full text-xs bg-white border border-gray-200 rounded-lg p-2 font-medium">
                                    @foreach ($orderStatuses as $s => $meta)
                                        @continue($s === 'lost' && $qv->status !== 'lost')
                                        <option value="{{ $s }}" @selected($qv->status === $s)>{{ $meta['label'] }}</option>
                                    @endforeach
                                </select>
                                @if ($qv->status === 'cancelled' && $qv->cancel_reason)
                                    <p class="mt-1.5 text-[11px] font-semibold text-rose-700 bg-rose-50 border border-rose-100 rounded-lg px-2.5 py-1.5 break-words">
                                        Cancel reason: {{ $qv->cancel_reason }}
                                    </p>
                                @endif
                                @if ($qv->status === 'on_hold' && $qv->hold_reason)
                                    <p class="mt-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 border border-slate-200 rounded-lg px-2.5 py-1.5 break-words">
                                        Hold reason: {{ $qv->hold_reason }}
                                    </p>
                                @endif
                            </div>

                            <div>
                                <label class="block text-[10px] font-semibold text-gray-600 mb-1">Payment Status</label>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" wire:click="updatePaymentStatus({{ $qv->id }}, 'paid')"
                                        class="flex-1 py-1 px-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded border border-emerald-200 font-semibold text-[10px]">
                                        Mark Paid
                                    </button>
                                    <button type="button" wire:click="updatePaymentStatus({{ $qv->id }}, 'unpaid')"
                                        class="flex-1 py-1 px-2 bg-white hover:bg-gray-100 text-gray-700 rounded border border-gray-200 font-medium text-[10px]">
                                        Unpaid
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] font-semibold text-gray-600 mb-1">Warehouse / Bin Note</label>
                                <div class="flex gap-1.5">
                                    <input type="text" wire:model="quickViewWarehouseNote" placeholder="e.g., Bin 14, Mirpur Warehouse Hub"
                                        class="flex-1 min-w-0 text-xs bg-white border border-gray-200 rounded-lg px-2.5 py-1.5">
                                    <button type="button" wire:click="saveWarehouseNote({{ $qv->id }})"
                                        class="px-2.5 py-1.5 bg-gray-900 hover:bg-gray-800 text-white rounded-lg text-[10px] font-bold shrink-0">
                                        Save
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 4: Items --}}
                    <div>
                        <h4 class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-2">
                            Purchased Items ({{ $qv->items->count() }})
                        </h4>
                        <div class="divide-y divide-gray-100 border border-gray-200/80 rounded-lg overflow-hidden bg-white">
                            @foreach ($qv->items as $item)
                                <div class="p-2.5 flex items-center gap-2.5">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-gray-900 truncate">{{ $item->product_name }}</p>
                                        @if ($item->variant_name)
                                            <p class="text-[11px] text-gray-400">{{ $item->variant_name }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="font-bold text-gray-900">৳{{ number_format($item->subtotal, 2) }}</p>
                                        <p class="text-[10px] text-gray-400">Qty: {{ $item->quantity }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- SECTION 5: Danger Zone --}}
                    <div class="pt-1">
                        <button type="button" wire:click="requestCancelAndFlag({{ $qv->id }})"
                            class="w-full py-2 px-3 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg font-semibold text-xs border border-rose-200 transition">
                            🚫 Cancel Order &amp; Flag Fraud
                        </button>
                    </div>
                </div>
            </aside>
        </div>
    @endif

    {{-- ============================================================
         ORDER DETAIL MODAL — bottom sheet on mobile, panel on desktop
    ============================================================ --}}
    @if ($selectedOrder)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
             x-data="{ tab: 'details' }">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" wire:click="closeOrder()"></div>

            <div class="relative bg-white w-full sm:max-w-2xl sm:rounded-3xl rounded-t-3xl shadow-2xl
                        max-h-[92vh] sm:max-h-[85vh] overflow-hidden flex flex-col">

                {{-- Drag handle (mobile) --}}
                <div class="sm:hidden flex justify-center pt-2.5 pb-1 shrink-0">
                    <div class="w-10 h-1.5 rounded-full bg-gray-200"></div>
                </div>

                {{-- Header --}}
                <div class="px-5 pt-2 sm:pt-5 pb-3 border-b border-gray-100 flex items-center justify-between shrink-0">
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-black text-gray-900 truncate">
                            #{{ $selectedOrder->order_number ?? str_pad($selectedOrder->id, 6, '0', STR_PAD_LEFT) }}
                        </h2>
                        <p class="text-xs text-gray-500 font-medium">{{ $selectedOrder->created_at->format('d M Y · h:i A') }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-lg font-black text-primary-600">৳{{ number_format($selectedOrder->total, 2) }}</span>
                        <button wire:click="closeOrder()" class="text-gray-400 hover:text-gray-900 bg-gray-50 p-2 rounded-full transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Tabs --}}
                <div class="flex gap-1 px-3 pt-3 border-b border-gray-100 shrink-0 overflow-x-auto hide-scrollbar">
                    @php
                        $tabs = [
                            'details' => 'Details',
                            'items'   => 'Items (' . $selectedOrder->items->count() . ')',
                            'fraud'   => 'Fraud',
                            'courier' => 'Courier',
                        ];
                    @endphp
                    @foreach ($tabs as $key => $label)
                        <button type="button" @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'text-primary-600 border-primary-600' : 'text-gray-400 border-transparent hover:text-gray-600'"
                            class="px-3.5 py-2.5 text-xs font-bold border-b-2 whitespace-nowrap transition">
                            {{ $label }}
                            @if ($key === 'fraud' && $selectedOrder->is_flagged)
                                <span class="ml-1">🚩</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                {{-- Body --}}
                <div class="overflow-y-auto p-5 flex-1">

                    {{-- TAB: Details --}}
                    <div x-show="tab === 'details'" x-cloak class="space-y-5">

                        <form wire:submit="updateOrderDetails" class="space-y-3">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="col-span-2">
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Name</label>
                                    <input type="text" wire:model="edit_name" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Email</label>
                                    <input type="email" wire:model="edit_email" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Phone</label>
                                    <input type="text" wire:model="edit_phone" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Address</label>
                                    <textarea wire:model="edit_address" rows="2" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">City</label>
                                    <input type="text" wire:model="edit_city" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Postal Code</label>
                                    <input type="text" wire:model="edit_postal" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                            </div>
                            <button type="submit" class="w-full py-2.5 bg-gray-900 text-white text-xs font-bold rounded-xl hover:bg-gray-800 active:scale-[0.99] transition shadow-sm">
                                Save Details
                            </button>
                        </form>

                        @if ($selectedOrder->shippingZone)
                            <div class="flex items-center justify-between bg-gray-50 rounded-xl px-4 py-3 border border-gray-100">
                                <div>
                                    <p class="text-sm font-bold text-gray-900">{{ $selectedOrder->shippingZone->name }}</p>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ number_format($selectedOrder->weight_kg, 2) }} kg</p>
                                </div>
                                <span class="text-sm font-extrabold text-gray-900">৳{{ number_format($selectedOrder->shipping_cost, 2) }}</span>
                            </div>
                        @endif

                        @if ($selectedOrder->notes)
                            <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 text-sm text-amber-900">
                                <span class="font-bold block mb-1 text-xs uppercase tracking-wide">Customer Note</span> {{ $selectedOrder->notes }}
                            </div>
                        @endif

                        {{-- Tracking --}}
                        <div class="border-t border-gray-100 pt-5 space-y-3">
                            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Shipment Tracking</h4>

                            @if ($selectedOrder->tracking_number)
                                <div class="flex items-center gap-3 bg-blue-50 border border-blue-100 rounded-xl px-4 py-3">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-bold text-blue-800 uppercase tracking-wide">Active Tracking</p>
                                        <p class="text-sm font-mono font-bold text-blue-900 mt-0.5 truncate">{{ $selectedOrder->tracking_number }}</p>
                                    </div>
                                    @if ($selectedOrder->tracking_url)
                                        <a href="{{ $selectedOrder->tracking_url }}" target="_blank"
                                           class="shrink-0 text-xs font-bold text-blue-600 underline">Track →</a>
                                    @endif
                                </div>
                            @endif

                            <input type="text" wire:model="edit_tracking_number" placeholder="Tracking number"
                                class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @error('edit_tracking_number') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror

                            <input type="url" wire:model="edit_tracking_url" placeholder="Tracking URL (optional)"
                                class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @error('edit_tracking_url') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror

                            <button wire:click="updateTracking"
                                class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                                Save Tracking
                            </button>
                            <p class="text-xs text-gray-400">Saving a tracking number marks this order <strong>Shipped</strong> automatically.</p>
                        </div>

                        {{-- Status history --}}
                        @if ($selectedOrder->statusHistory->isNotEmpty())
                            <div class="border-t border-gray-100 pt-5">
                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Status History</h4>
                                <div class="space-y-3">
                                    @foreach ($selectedOrder->statusHistory->sortByDesc('created_at') as $history)
                                        <div class="flex items-start gap-3 text-sm">
                                            <div class="w-1.5 h-1.5 rounded-full bg-primary-400 mt-1.5 shrink-0"></div>
                                            <div class="min-w-0">
                                                <span class="font-bold text-gray-800 capitalize">{{ $history->status }}</span>
                                                @if($history->note)
                                                    <span class="text-gray-400 text-xs ml-1">— {{ $history->note }}</span>
                                                @endif
                                                <p class="text-xs text-gray-400">{{ $history->created_at->format('d M Y, h:i A') }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- TAB: Items --}}
                    <div x-show="tab === 'items'" x-cloak class="space-y-5">
                        <div class="space-y-2.5">
                            @foreach ($selectedOrder->items as $item)
                                <div class="flex items-center justify-between bg-gray-50 rounded-xl px-4 py-3 border border-gray-100">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800 truncate">{{ $item->product_name }}</p>
                                        @if ($item->variant_name)
                                            <p class="text-[11px] font-bold text-primary-600 uppercase tracking-wide mt-0.5">{{ $item->variant_name }}</p>
                                        @endif
                                        <p class="text-xs font-medium text-gray-500 mt-1">Qty {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}</p>
                                    </div>
                                    <span class="text-sm font-black text-gray-900 shrink-0 ml-3">৳{{ number_format($item->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="bg-gray-900 text-white rounded-2xl p-5">
                            <div class="space-y-2 mb-3">
                                <div class="flex justify-between text-sm text-gray-400 font-medium">
                                    <span>Subtotal</span><span class="text-white">৳{{ number_format($selectedOrder->subtotal, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-400 font-medium">
                                    <span>Shipping</span><span class="text-white">৳{{ number_format($selectedOrder->shipping_cost, 2) }}</span>
                                </div>
                            </div>
                            <div class="flex justify-between items-end border-t border-gray-700 pt-3">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total</span>
                                <span class="text-2xl font-black text-primary-400">৳{{ number_format($selectedOrder->total, 2) }}</span>
                            </div>
                        </div>
                    </div>

                   {{-- TAB: Fraud --}}
                    <div x-show="tab === 'fraud'" x-cloak class="space-y-4">

                        {{-- Meta Purchase confirmation --}}
                        <div class="rounded-2xl border p-4 {{ $selectedOrder->fb_purchase_sent_at ? 'bg-green-50 border-green-200' : 'bg-amber-50 border-amber-200' }}">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="text-xs font-bold uppercase tracking-wider {{ $selectedOrder->fb_purchase_sent_at ? 'text-green-700' : 'text-amber-700' }}">
                                        Meta Purchase Event
                                    </h4>
                                    @if ($selectedOrder->fb_purchase_sent_at)
                                        <p class="text-xs text-green-700 mt-1">
                                            ✅ Sent {{ $selectedOrder->fb_purchase_sent_at->diffForHumans() }}
                                            @if ($selectedOrder->purchaseConfirmedBy)
                                                by {{ $selectedOrder->purchaseConfirmedBy->name }}
                                            @endif
                                        </p>
                                    @else
                                        <p class="text-xs text-amber-700 mt-1">⚠️ Not sent yet — confirm this is a genuine order first.</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex gap-2 mt-3">
                                @if (! $selectedOrder->fb_purchase_sent_at)
                                    <button wire:click="confirmPurchase({{ $selectedOrder->id }})"
                                        wire:confirm="Confirm this is a genuine order and send the Purchase event to Meta?"
                                        wire:loading.attr="disabled"
                                        wire:target="confirmPurchase({{ $selectedOrder->id }})"
                                        class="flex-1 py-2.5 bg-green-600 hover:bg-green-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs font-bold rounded-xl transition shadow-sm">
                                        <span wire:loading.remove wire:target="confirmPurchase({{ $selectedOrder->id }})">✓ Confirm Purchase</span>
                                        <span wire:loading wire:target="confirmPurchase({{ $selectedOrder->id }})">Sending…</span>
                                    </button>
                                @else
                                    <button wire:click="resendPurchase({{ $selectedOrder->id }})"
                                        wire:confirm="Re-send the Purchase event for this order to Meta?"
                                        wire:loading.attr="disabled"
                                        wire:target="resendPurchase({{ $selectedOrder->id }})"
                                        class="flex-1 py-2.5 bg-white border border-green-300 text-green-700 hover:bg-green-100 disabled:opacity-60 disabled:cursor-not-allowed text-xs font-bold rounded-xl transition">
                                        <span wire:loading.remove wire:target="resendPurchase({{ $selectedOrder->id }})">↻ Resend Purchase Event</span>
                                        <span wire:loading wire:target="resendPurchase({{ $selectedOrder->id }})">Sending…</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if ($selectedOrder->is_flagged)
                            <div class="bg-red-50 border border-red-200 rounded-2xl p-4">
                                <div class="flex items-center justify-between mb-2.5">
                                    <h4 class="text-xs font-bold text-red-600 uppercase tracking-wider">🚩 Flagged for Review</h4>
                                    <button wire:click="unflagOrder({{ $selectedOrder->id }})"
                                        class="text-xs font-bold text-red-600 bg-white border border-red-200 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                        Clear
                                    </button>
                                </div>
                                @if (is_array($selectedOrder->flag_reasons) && count($selectedOrder->flag_reasons) > 0)
                                    <ul class="space-y-1">
                                        @foreach ($selectedOrder->flag_reasons as $reason)
                                            <li class="text-xs text-red-700">• {{ $reason }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif

                        <div class="flex items-center justify-end gap-2">
                            @if ($selectedOrder->fraud_status !== 'fraud')
                                <button wire:click="markAsFraud({{ $selectedOrder->id }})"
                                    wire:confirm="Mark this order as fraud? This will also blacklist the phone number."
                                    class="text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                    🚫 Mark Fraud
                                </button>
                            @else
                                <button wire:click="markAsSafe({{ $selectedOrder->id }})"
                                    class="text-xs font-bold text-green-600 bg-green-50 hover:bg-green-100 px-3 py-1.5 rounded-lg transition">
                                    ✅ Mark Safe
                                </button>
                            @endif
                            <button wire:click="runFraudCheck({{ $selectedOrder->id }})"
                                class="text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition">
                                <span wire:loading.remove wire:target="runFraudCheck({{ $selectedOrder->id }})">Re-check</span>
                                <span wire:loading wire:target="runFraudCheck({{ $selectedOrder->id }})">Checking…</span>
                            </button>
                        </div>

                        @if ($selectedOrder->fraud_status)
                            @php
                                $fs = $selectedOrder->fraud_status;
                                $badgeClass = match($fs) {
                                    'fraud' => 'bg-red-100 text-red-700 border-red-200',
                                    'suspicious' => 'bg-amber-100 text-amber-700 border-amber-200',
                                    'safe' => 'bg-green-100 text-green-700 border-green-200',
                                    default => 'bg-gray-100 text-gray-500 border-gray-200',
                                };
                                $icon = match($fs) { 'fraud' => '🚨', 'suspicious' => '⚠️', 'safe' => '✅', default => '❓' };
                            @endphp
                            <div class="flex items-center justify-between rounded-xl px-4 py-3 border {{ $badgeClass }}">
                                <div class="flex items-center gap-2">
                                    <span class="text-xl">{{ $icon }}</span>
                                    <div>
                                        <p class="text-sm font-black capitalize">{{ ucfirst($fs) }}</p>
                                        @if ($selectedOrder->fraud_checked_at)
                                            <p class="text-[11px] opacity-70">{{ $selectedOrder->fraud_checked_at->diffForHumans() }}</p>
                                        @endif
                                    </div>
                                </div>
                                @if ($selectedOrder->fraud_score !== null)
                                    <div class="text-right">
                                        <p class="text-xs font-bold opacity-60 uppercase">Cancel Rate</p>
                                        <p class="text-lg font-black">{{ number_format($selectedOrder->fraud_score, 1) }}%</p>
                                    </div>
                                @endif
                            </div>

                            @php
                                $rawData = $selectedOrder->fraud_data ?? [];
                                $fraudCouriers = ['steadfast','pathao','redx','paperfly','carrybee'];
                            @endphp
                            <div class="space-y-2">
                                @foreach ($fraudCouriers as $courier)
                                    @if (isset($rawData[$courier]) && !isset($rawData[$courier]['error']))
                                        @php $cd = $rawData[$courier]; @endphp
                                        <div class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2 border border-gray-100">
                                            <span class="text-xs font-bold text-gray-600 capitalize">{{ $courier }}</span>
                                            <div class="flex items-center gap-3 text-xs font-medium">
                                                <span class="text-green-600">✓ {{ $cd['success'] ?? 0 }}</span>
                                                <span class="text-red-500">✗ {{ $cd['cancel'] ?? 0 }}</span>
                                                <span class="font-bold text-gray-700 w-10 text-right">{{ number_format($cd['success_ratio'] ?? 0, 0) }}%</span>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-8">
                                <p class="text-xs text-gray-400 mb-3">Not checked yet</p>
                                <button wire:click="runFraudCheck({{ $selectedOrder->id }})"
                                    class="text-xs font-bold bg-gray-900 text-white px-4 py-2.5 rounded-xl hover:bg-gray-800 transition">
                                    Run Fraud Check
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- TAB: Courier --}}
                    <div x-show="tab === 'courier'" x-cloak class="space-y-4">

                        {{-- Delivery summary: what the courier will receive --}}
                        <div class="bg-white border border-gray-200 rounded-xl px-4 py-3.5">
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Delivery To</h4>
                                <button type="button" @click="tab = 'details'"
                                    class="text-[11px] font-bold text-primary-600 hover:text-primary-700 transition">
                                    Edit
                                </button>
                            </div>

                            <p class="text-sm font-bold text-gray-900">{{ $selectedOrder->customer_name }}</p>
                            <p class="text-sm font-mono text-gray-700 mt-0.5">{{ $selectedOrder->customer_phone ?: '—' }}</p>

                            @php
                                $courierAddress = collect([
                                    $selectedOrder->shipping_address,
                                    $selectedOrder->city,
                                    $selectedOrder->postal_code,
                                ])->filter()->implode(', ');
                            @endphp

                            <p class="text-sm text-gray-600 mt-1.5 leading-snug break-words">
                                {{ $courierAddress ?: 'No address on this order.' }}
                            </p>

                            <div class="flex items-center justify-between border-t border-gray-100 mt-3 pt-2.5">
                                <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                                    {{ $selectedOrder->payment_method === 'cod' ? 'Collect (COD)' : 'Prepaid' }}
                                </span>
                                <span class="text-sm font-black {{ $selectedOrder->payment_method === 'cod' ? 'text-gray-900' : 'text-gray-400' }}">
                                    ৳{{ number_format($selectedOrder->payment_method === 'cod' ? $selectedOrder->total : 0, 2) }}
                                </span>
                            </div>
                        </div>

                        @if ($selectedOrder->courier)
                            <div class="bg-indigo-50 border border-indigo-100 rounded-xl px-4 py-3.5">
                                <p class="text-xs font-bold text-indigo-500 uppercase mb-1">Booked via {{ ucfirst($selectedOrder->courier) }}</p>
                                <p class="text-sm font-mono font-bold text-indigo-900">{{ $selectedOrder->consignment_id }}</p>
                                @if ($selectedOrder->courier_status)
                                    <p class="text-xs text-gray-500 mt-1">Status: <span class="font-bold">{{ $selectedOrder->courier_status }}</span></p>
                                @endif
                            </div>

                            <button wire:click="syncCourierStatus({{ $selectedOrder->id }})"
                                class="w-full py-2.5 text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition">
                                <span wire:loading.remove wire:target="syncCourierStatus({{ $selectedOrder->id }})">↻ Sync Status</span>
                                <span wire:loading wire:target="syncCourierStatus({{ $selectedOrder->id }})">Syncing…</span>
                            </button>
                        @else
                            @include('livewire.admin.partials.one-click-steadfast', ['order' => $selectedOrder, 'match' => $selectedMatch])

                            <div class="grid grid-cols-4 gap-2">
                                @foreach ([
                                    ['steadfast', 'steadfast.png', 'Steadfast'],
                                    ['redx',      'redx.png',      'RedX'],
                                    ['pathao',    'pathao.png',    'Pathao'],
                                    ['carrybee',  'carrybee.png',  'Carrybee'],
                                ] as [$val, $logo, $label])
                                    <label class="cursor-pointer" title="{{ $label }}">
                                        <input type="radio" wire:model.live="selectedCourier" value="{{ $val }}" class="sr-only">
                                        <div class="flex items-center justify-center border-2 rounded-xl py-4 px-2 transition
                                            {{ $selectedCourier === $val ? 'border-indigo-500 bg-indigo-50' : 'border-gray-100 hover:border-indigo-200' }}">
                                            <img src="{{ asset($logo) }}" alt="{{ $label }}" class="h-9 max-w-full object-contain">
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            @if ($selectedCourier === 'pathao')
                                @include('livewire.admin.partials.pathao-booking', ['order' => $selectedOrder])
                            @endif

                            @if ($selectedCourier === 'steadfast')
                                <div class="space-y-3 bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Delivery Location</p>

                                    @if ($steadfastUsingFallback)
                                        <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                            ⚠️ Couldn't reach Steadfast's live district/thana list — showing local reference
                                            data instead, which may not exactly match Steadfast's coverage. Check your
                                            Steadfast API credentials in Settings if this persists.
                                        </p>
                                    @else
                                        <p class="text-[11px] text-gray-400">
                                            District/thana list is pulled live from Steadfast so it matches their actual coverage.
                                        </p>
                                    @endif

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">District</label>
                                            <input type="text" list="sf-districts-list" wire:model.live.debounce.300ms="steadfastDistrictName"
                                                placeholder="Type to search…" autocomplete="off"
                                                class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                            <datalist id="sf-districts-list">
                                                @foreach ($this->steadfastDistricts as $districtName)
                                                    <option value="{{ $districtName }}">
                                                @endforeach
                                            </datalist>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Thana</label>
                                            <input type="text" list="sf-thanas-list" wire:model.live.debounce.300ms="steadfastThanaName"
                                                @disabled(! $steadfastDistrictName) placeholder="Type to search…" autocomplete="off"
                                                class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white disabled:bg-gray-100 disabled:text-gray-400">
                                            <datalist id="sf-thanas-list">
                                                @foreach ($this->steadfastThanas as $thanaName)
                                                    <option value="{{ $thanaName }}">
                                                @endforeach
                                            </datalist>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if ($selectedCourier === 'carrybee')
                                <div class="space-y-1.5 bg-indigo-50/50 border border-indigo-100 rounded-xl p-3.5">
                                    <label class="block text-[11px] font-bold text-indigo-600 uppercase tracking-wider">Pickup Store</label>

                                    @if (empty($this->carrybeeStoreOptions))
                                        <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                            ⚠️ No Carrybee store configured.
                                            <a href="{{ route('admin.settings') }}" class="underline font-bold">Add one in Settings → Courier</a>.
                                        </p>
                                    @else
                                        <select wire:model="carrybeeStoreId"
                                            class="w-full text-xs font-semibold rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                            @foreach ($this->carrybeeStoreOptions as $store)
                                                <option value="{{ $store['store_id'] }}">
                                                    {{ $store['name'] }}{{ $store['is_default'] ? ' (default)' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                </div>

                                <div class="space-y-3 bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Delivery Location</p>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        <div>
                                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">City</label>
                                            <input type="text" list="cb-cities-list" wire:model.live.debounce.300ms="carrybeeCityName"
                                                placeholder="Type to search…" autocomplete="off"
                                                class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                            <datalist id="cb-cities-list">
                                                @foreach ($carrybeeCities as $city)
                                                    <option value="{{ $city['name'] }}">
                                                @endforeach
                                            </datalist>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Zone</label>
                                            <input type="text" list="cb-zones-list" wire:model.live.debounce.300ms="carrybeeZoneName"
                                                @disabled(empty($carrybeeZones)) placeholder="Type to search…" autocomplete="off"
                                                class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white disabled:bg-gray-100 disabled:text-gray-400">
                                            <datalist id="cb-zones-list">
                                                @foreach ($carrybeeZones as $zone)
                                                    <option value="{{ $zone['name'] }}">
                                                @endforeach
                                            </datalist>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Area</label>
                                            <input type="text" list="cb-areas-list" wire:model.live.debounce.300ms="carrybeeAreaName"
                                                @disabled(empty($carrybeeAreas)) placeholder="Optional — type to search…" autocomplete="off"
                                                class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white disabled:bg-gray-100 disabled:text-gray-400">
                                            <datalist id="cb-areas-list">
                                                @foreach ($carrybeeAreas as $area)
                                                    <option value="{{ $area['name'] }}">
                                                @endforeach
                                            </datalist>
                                        </div>
                                    </div>

                                    @if (empty($carrybeeCities))
                                        <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                            ⚠️ Couldn't load cities. Check your Carrybee credentials in Settings → Courier.
                                        </p>
                                    @endif

                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1.5">Delivery Type</label>
                                        <div class="flex gap-2">
                                            <label class="flex-1 cursor-pointer">
                                                <input type="radio" wire:model="carrybeeDeliveryType" value="1" class="sr-only">
                                                <div class="text-center text-xs font-bold rounded-lg py-2 border-2 transition
                                                    {{ $carrybeeDeliveryType == 1 ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-500' }}">
                                                    Normal
                                                </div>
                                            </label>
                                            <label class="flex-1 cursor-pointer">
                                                <input type="radio" wire:model="carrybeeDeliveryType" value="2" class="sr-only">
                                                <div class="text-center text-xs font-bold rounded-lg py-2 border-2 transition
                                                    {{ $carrybeeDeliveryType == 2 ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-500' }}">
                                                    Express
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if ($selectedCourier === 'carrybee')
                                <div class="bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Parcel Weight (grams)</label>
                                    <div class="flex items-center gap-2">
                                        <input type="number" min="1" max="25000" step="1"
                                            wire:model.live.debounce.400ms="courierWeightGrams"
                                            class="flex-1 min-w-0 text-sm font-semibold rounded-lg border border-gray-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                        <span class="text-xs font-bold text-gray-500 shrink-0">
                                            = {{ number_format(((int) $courierWeightGrams) / 1000, 3) }} kg
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-gray-400 mt-1.5">
                                        Auto-calculated from product weight × quantity. Adjust it if the parcel differs.
                                    </p>
                                    @if ($selectedOrder->items->contains(fn ($i) => empty($i->product?->weight_grams)))
                                        <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mt-2">
                                            ⚠️ Some items have no weight set on the product, so this may be a default. Please check it.
                                        </p>
                                    @endif
                                    @error('courierWeightGrams') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <button wire:click="bookShipment({{ $selectedOrder->id }})"
                                class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-50">
                                <span wire:loading.remove wire:target="bookShipment({{ $selectedOrder->id }})">
                                    Book with {{ ucfirst($selectedCourier) }}
                                </span>
                                <span wire:loading wire:target="bookShipment({{ $selectedOrder->id }})">Booking…</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
