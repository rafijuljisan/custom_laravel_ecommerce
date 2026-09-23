<div class="space-y-5" x-data x-on:open-new-tab.window="window.open($event.detail.url, '_blank')">

    {{-- ============================================================
         Page Header
    ============================================================ --}}
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Orders</h1>
            <p class="text-sm text-gray-500 mt-0.5">Manage and track all customer orders</p>
        </div>

        <x-admin.toolbar-button variant="primary" wire:click="openManualOrder">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Create Order
        </x-admin.toolbar-button>
    </div>

    {{-- Flash Message (floating toast, top-right) --}}
    <x-admin.flash-toast />

    {{-- ============================================================
         Main Tabs
    ============================================================ --}}
    <div class="flex gap-1 bg-white rounded-2xl border border-gray-100 shadow-sm p-1.5 w-fit">
        <button type="button" wire:click="$set('mainTab', 'orders')"
            class="px-4 py-2 text-sm font-bold rounded-xl transition
                   {{ $mainTab === 'orders' ? 'bg-primary-600 text-white' : 'text-gray-500 hover:bg-gray-50' }}">
            Orders
        </button>
        <button type="button" wire:click="$set('mainTab', 'incomplete')"
            class="px-4 py-2 text-sm font-bold rounded-xl transition flex items-center gap-1.5
                   {{ $mainTab === 'incomplete' ? 'bg-primary-600 text-white' : 'text-gray-500 hover:bg-gray-50' }}">
            Incomplete Orders
            @if ($stats['incomplete'] > 0)
                <span class="text-[10px] font-black px-1.5 py-0.5 rounded-full
                             {{ $mainTab === 'incomplete' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700' }}">
                    {{ $stats['incomplete'] }}
                </span>
            @endif
        </button>
    </div>

    @if ($mainTab === 'orders')

    {{-- ============================================================
         Stats — horizontal scroll-snap strip on mobile, grid on desktop
    ============================================================ --}}
    {{-- ============================================================
         KPI Cards — redesigned: GMV+trend, unfulfilled, processing
         progress, delivered success rate, flagged risk
    ============================================================ --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">

        {{-- Total Volume --}}
        <button type="button" wire:click="$set('statusFilter', ''); $set('flaggedOnly', false)"
            class="bg-white rounded-xl p-4 border shadow-sm text-left transition
                   {{ $statusFilter === '' && ! $flaggedOnly ? 'border-transparent ring-2 ring-gray-200' : 'border-gray-100 hover:border-gray-300' }}">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Volume</span>
                <div class="w-2 h-2 rounded-full bg-gray-900"></div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-xl font-black text-gray-900">{{ number_format($stats['total']) }}</span>
                @if ($stats['gmv_trend_pct'] != 0)
                    <span class="text-[11px] font-bold flex items-center {{ $stats['gmv_trend_pct'] > 0 ? 'text-green-600' : 'text-red-500' }}">
                        {{ $stats['gmv_trend_pct'] > 0 ? '↑' : '↓' }} {{ number_format(abs($stats['gmv_trend_pct']), 1) }}%
                    </span>
                @endif
            </div>
            <p class="text-[11px] text-gray-400 mt-1">৳{{ number_format($stats['gmv'], 0) }} total GMV</p>
        </button>

        {{-- Pending / Unfulfilled --}}
        <button type="button" wire:click="$set('statusFilter', '{{ $statusFilter === 'pending' ? '' : 'pending' }}'); $set('flaggedOnly', false)"
            class="rounded-xl p-4 border shadow-sm text-left transition relative overflow-hidden
                   {{ $statusFilter === 'pending' ? 'border-transparent ring-2 ring-amber-200 bg-amber-50/40' : 'bg-amber-50/20 border-amber-200 hover:border-amber-300' }}">
            <div class="flex items-center justify-between text-amber-800 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Pending / Unfulfilled</span>
                <span class="relative flex h-2.5 w-2.5">
                    @if ($stats['pending'] > 0)
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                    @endif
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-amber-500"></span>
                </span>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-xl font-black text-amber-950">{{ $stats['pending'] }}</span>
            </div>
            <p class="text-[11px] text-amber-800/80 mt-1">Needs booking / verification</p>
        </button>

        {{-- Processing --}}
        <button type="button" wire:click="$set('statusFilter', '{{ $statusFilter === 'processing' ? '' : 'processing' }}'); $set('flaggedOnly', false)"
            class="bg-white rounded-xl p-4 border shadow-sm text-left transition
                   {{ $statusFilter === 'processing' ? 'border-transparent ring-2 ring-primary-200' : 'border-gray-100 hover:border-gray-300' }}">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Processing</span>
                <div class="w-2 h-2 rounded-full bg-blue-500"></div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-xl font-black text-gray-900">{{ $stats['processing'] }}</span>
                <span class="text-[11px] text-gray-400">booked {{ $stats['processing_pct'] }}%</span>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-1.5 mt-2 overflow-hidden">
                <div class="bg-blue-500 h-1.5 rounded-full" style="width: {{ $stats['processing_pct'] }}%"></div>
            </div>
        </button>

        {{-- Delivered --}}
        <button type="button" wire:click="$set('statusFilter', '{{ $statusFilter === 'delivered' ? '' : 'delivered' }}'); $set('flaggedOnly', false)"
            class="bg-white rounded-xl p-4 border shadow-sm text-left transition
                   {{ $statusFilter === 'delivered' ? 'border-transparent ring-2 ring-green-200' : 'border-gray-100 hover:border-gray-300' }}">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Delivered</span>
                <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-xl font-black text-gray-900">{{ $stats['delivered'] }}</span>
                @if ($stats['delivered_success_pct'] > 0)
                    <span class="text-[11px] font-bold text-emerald-600">{{ $stats['delivered_success_pct'] }}% success</span>
                @endif
            </div>
            <p class="text-[11px] text-gray-400 mt-1">vs. cancelled &amp; returned</p>
        </button>

        {{-- Flagged Risk --}}
        <button type="button" wire:click="$set('flaggedOnly', {{ $flaggedOnly ? 'false' : 'true' }}); $set('statusFilter', '')"
            class="bg-white rounded-xl p-4 border shadow-sm text-left transition
                   {{ $flaggedOnly ? 'border-transparent ring-2 ring-red-200' : 'border-gray-100 hover:border-gray-300' }}">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Flagged Risk</span>
                <div class="w-2 h-2 rounded-full bg-rose-500"></div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-xl font-black text-rose-600">{{ $stats['flagged'] }}</span>
            </div>
            <p class="text-[11px] text-gray-400 mt-1">Manually flagged or fraud-checked</p>
        </button>
    </div>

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
            </div>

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

                <button type="button" wire:click="applyBulkDispatch"
                    wire:confirm="Dispatch {{ count($selectedOrders) }} order(s) with {{ ucfirst($bulkDispatchCourier) }}?"
                    class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg border border-gray-200 font-bold text-xs shadow-xs transition whitespace-nowrap">
                    🚚 Dispatch
                </button>
            </div>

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

            <span class="text-gray-300 hidden sm:inline">|</span>

            <select wire:model="bulkStatus"
                class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                <option value="">Set status…</option>
                <option value="pending">Pending</option>
                <option value="processing">Processing</option>
                <option value="shipped">Shipped</option>
                <option value="delivered">Delivered</option>
                <option value="returned">Returned</option>
                <option value="cancelled">Cancelled</option>
            </select>

            @if ($bulkStatus)
                <x-admin.toolbar-button variant="primary" wire:click="applyBulkStatus">
                    Apply
                </x-admin.toolbar-button>
            @endif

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

    <div class="flex justify-end">
        <x-admin.toolbar-button variant="primary" wire:click="downloadAllOrders">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
            Download All Orders
        </x-admin.toolbar-button>
    </div>

    {{-- ============================================================
         Filters
    ============================================================ --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-3 sm:p-4">
        <div class="flex flex-col lg:flex-row gap-3 lg:items-end">

            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Start Date</label>
                <input type="date" wire:model.live="dateStart"
                    class="px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">End Date</label>
                <input type="date" wire:model.live="dateEnd"
                    class="px-3 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
            </div>

            <div class="relative flex-1 min-w-[200px]">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search order #, name, or email"
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent bg-gray-50 focus:bg-white transition">
            </div>

            <x-admin.filter-dropdown label="Status" :active="$statusFilter !== ''">
                <div class="space-y-1">
                    @foreach (['' => 'All', 'pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'returned' => 'Returned', 'cancelled' => 'Cancelled'] as $val => $label)
                        <button type="button" wire:click="$set('statusFilter', '{{ $val }}')"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ $statusFilter === $val ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </x-admin.filter-dropdown>

            <x-admin.filter-dropdown label="Order Limits" :active="$orderLimitFilter !== ''">
                <div class="space-y-1">
                    @foreach (['' => 'Any amount', 'lt500' => 'Under ৳500', '500-1000' => '৳500 – ৳1,000', '1000-5000' => '৳1,000 – ৳5,000', 'gt5000' => 'Over ৳5,000'] as $val => $label)
                        <button type="button" wire:click="$set('orderLimitFilter', '{{ $val }}')"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ $orderLimitFilter === $val ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </x-admin.filter-dropdown>

            <x-admin.filter-dropdown label="Method" :active="$methodFilter !== ''">
                <div class="space-y-1">
                    <button type="button" wire:click="$set('methodFilter', '')"
                        class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ $methodFilter === '' ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                        All Methods
                    </button>
                    @foreach ($paymentMethods as $method)
                        <button type="button" wire:click="$set('methodFilter', '{{ $method }}')"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold capitalize {{ $methodFilter === $method ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                            {{ $method }}
                        </button>
                    @endforeach
                </div>
            </x-admin.filter-dropdown>

            <x-admin.filter-dropdown label="Courier" :active="$courierFilter !== ''">
                <div class="space-y-1">
                    <button type="button" wire:click="$set('courierFilter', '')"
                        class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ $courierFilter === '' ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                        All Couriers
                    </button>
                    @foreach ($couriers as $courier)
                        <button type="button" wire:click="$set('courierFilter', '{{ $courier }}')"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold capitalize {{ $courierFilter === $courier ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                            {{ ucfirst($courier) }}
                        </button>
                    @endforeach
                </div>
            </x-admin.filter-dropdown>

            <x-admin.filter-dropdown label="Channel" :active="$channelFilter !== ''">
                <div class="space-y-1">
                    @foreach (['' => 'All Channels', 'online_store' => 'Online Store', 'facebook_shop' => 'Facebook Shop', 'manual' => 'Manual Order'] as $val => $label)
                        <button type="button" wire:click="$set('channelFilter', '{{ $val }}')"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ $channelFilter === $val ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </x-admin.filter-dropdown>

            <label class="flex items-center gap-2 px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50 cursor-pointer whitespace-nowrap">
                <input type="checkbox" wire:model.live="flaggedOnly"
                       class="w-4 h-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                <span class="text-sm font-semibold text-gray-700 hidden sm:inline">Flagged</span>
                <span class="text-sm font-semibold text-gray-700 sm:hidden">🚩</span>
            </label>

            @if ($dateStart || $dateEnd || $statusFilter || $orderLimitFilter || $methodFilter || $courierFilter || $channelFilter || $flaggedOnly || $search)
                <button type="button" wire:click="resetFilters"
                    class="px-3 py-2.5 rounded-xl border border-gray-200 text-sm font-bold text-gray-500 hover:bg-gray-50 transition whitespace-nowrap">
                    Clear filters
                </button>
            @endif
        </div>
    </div>

    {{-- ============================================================
         MOBILE / TABLET — Card list (< lg)
    ============================================================ --}}
    <div class="lg:hidden space-y-3">
        @forelse ($orders as $order)
            @php $orderRank = $customerOrderCounts[$order->customer_phone] ?? 1; @endphp
            <div class="bg-white rounded-2xl border shadow-sm p-4
                        {{ in_array($order->id, $selectedOrders) ? 'border-primary-300 ring-1 ring-primary-100' : ($order->needs_attention ? 'border-amber-200 bg-amber-50/20' : 'border-gray-100') }}">

                <div class="flex items-start gap-3">
                    <input type="checkbox" wire:model.live="selectedOrders" value="{{ $order->id }}"
                        class="w-4 h-4 mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-black text-gray-900 truncate">
                                    #{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                                </p>
                                <p class="text-xs text-gray-500 truncate">{{ $order->customer_name }}</p>
                            </div>
                            <span class="text-sm font-bold text-primary-600 shrink-0">৳{{ number_format($order->total, 2) }}</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            <x-admin.status-pill :status="$order->status" />
                            <x-admin.status-pill :status="$order->payment_status" :map="['paid' => 'bg-green-100 text-green-800', 'unpaid' => 'bg-red-100 text-red-800', 'refunded' => 'bg-gray-200 text-gray-700']" />
                            <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">{{ $order->sales_channel_label }}</span>
                            @if ($orderRank > 5)
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded border border-amber-200 bg-amber-50 text-amber-800">VIP</span>
                            @else
                                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded border border-blue-200/50 bg-blue-50 text-blue-700">{{ \App\Models\Order::ordinal($orderRank) }} order</span>
                            @endif
                            @if ($order->is_flagged)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-red-50 text-red-600 border border-red-200">🚩 Flagged</span>
                            @endif
                            @if ($order->courier)
                                <div class="inline-flex items-center gap-1 bg-indigo-100 text-indigo-700 px-2 py-1 rounded-md border border-indigo-200">
                                    <span class="text-[10px] font-bold uppercase">{{ $order->courier }}</span>
                                    <button type="button" wire:click.stop="syncCourierStatus({{ $order->id }})" title="Sync Courier Status"
                                        class="hover:text-indigo-900 transition ml-0.5">
                                        <svg wire:loading.remove wire:target="syncCourierStatus({{ $order->id }})" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        <svg wire:loading wire:target="syncCourierStatus({{ $order->id }})" class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    </button>
                                </div>
                            @elseif ($order->needs_attention)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-amber-100 text-amber-800">Unbooked</span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between mt-3 text-xs text-gray-400 font-medium">
                            <span>{{ $order->items->count() }} item(s) · {{ $order->created_at->format('d M, h:i A') }}</span>
                        </div>

                        <div class="flex gap-2 mt-3">
                            <button type="button" wire:click="openQuickView({{ $order->id }})"
                                class="flex-1 text-center text-gray-700 text-xs font-bold bg-gray-100 active:bg-gray-200 px-3 py-2.5 rounded-xl transition">
                                Quick View
                            </button>
                            <a href="{{ route('admin.orders.show', $order->id) }}"
                                class="flex-1 text-center text-primary-600 text-xs font-bold bg-primary-50 active:bg-primary-100 px-3 py-2.5 rounded-xl transition">
                                Details
                            </a>
                            <a href="{{ route('orders.invoice', $order->id) }}" target="_blank"
                                class="flex-1 text-center text-indigo-600 text-xs font-bold bg-indigo-50 active:bg-indigo-100 px-3 py-2.5 rounded-xl transition">
                                Invoice
                            </a>
                            <a href="{{ route('admin.orders.thermal-labels', ['ids' => $order->id, 'size' => '2x3']) }}" target="_blank"
                                class="flex-1 text-center text-gray-700 text-xs font-bold bg-gray-100 active:bg-gray-200 px-3 py-2.5 rounded-xl transition">
                                🏷️ Label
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
                        <x-admin.th-sort field="order_number" label="Invoice No" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="created_at" label="Order Time" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="customer_name" label="Customer Name" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="payment_method" label="Method" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Courier &amp; Tracking</th>
                        <x-admin.th-sort field="total" label="Amount" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="status" label="Status" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Action</th>
                        <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Quick</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($orders as $order)
                        @php $orderRank = $customerOrderCounts[$order->customer_phone] ?? 1; @endphp
                        <tr class="hover:bg-gray-50 transition-colors
                                   {{ in_array($order->id, $selectedOrders) ? 'bg-primary-50/30' : ($order->needs_attention ? 'bg-amber-50/30' : '') }}">
                            <td class="px-4 py-3.5">
                                <input type="checkbox" wire:model.live="selectedOrders" value="{{ $order->id }}"
                                    class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="text-sm font-black text-gray-900 hover:text-primary-600 transition">
                                    {{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                                </a>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span class="text-[10px] font-medium bg-gray-100 text-gray-600 px-1.5 py-0.5 rounded">{{ $order->sales_channel_label }}</span>
                                    @if ($orderRank > 5)
                                        <span class="text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 px-1.5 py-0.5 rounded">VIP</span>
                                    @else
                                        <span class="text-[10px] font-medium bg-blue-50 text-blue-700 border border-blue-200/50 px-1.5 py-0.5 rounded">{{ \App\Models\Order::ordinal($orderRank) }} order</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-sm text-gray-600 whitespace-nowrap">
                                {{ $order->created_at->format('M j, Y g:i A') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-sm font-bold text-gray-800">{{ $order->customer_name }}</p>
                                <p class="text-xs text-gray-500">{{ $order->customer_phone }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-sm font-semibold text-gray-700 capitalize">
                                {{ $order->payment_method ?: '—' }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($order->courier)
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200 capitalize">{{ $order->courier }}</span>
                                            @if ($order->courier_status)
                                                <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-1 rounded">{{ $order->courier_status }}</span>
                                            @endif
                                            <button type="button" wire:click="syncCourierStatus({{ $order->id }})" title="Sync Courier Status"
                                                class="text-gray-400 hover:text-primary-600 transition ml-1">
                                                <svg wire:loading.remove wire:target="syncCourierStatus({{ $order->id }})" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                <svg wire:loading wire:target="syncCourierStatus({{ $order->id }})" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                            </button>
                                        </div>
                                        @if ($order->tracking_number)
                                            <p class="text-[11px] font-mono text-indigo-700 font-medium">{{ $order->tracking_number }}</p>
                                        @endif
                                    </div>
                                @else
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200/60">Unbooked</span>
                                        @if ($order->suggestedCourier())
                                            <p class="text-[10px] text-gray-400">Suggested: {{ ucfirst($order->suggestedCourier()) }}</p>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-sm font-black text-gray-900">৳{{ number_format($order->total, 2) }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-admin.status-pill :status="$order->status" />
                            </td>
                            <td class="px-5 py-3.5">
                                <select wire:change="updateStatus({{ $order->id }}, $event.target.value)"
                                    class="text-xs font-bold rounded-lg px-2 py-1.5 border border-gray-200 focus:ring-2 focus:ring-primary-500 cursor-pointer">
                                    <option value="pending"    @selected($order->status === 'pending')>Pending</option>
                                    <option value="processing" @selected($order->status === 'processing')>Processing</option>
                                    <option value="shipped"    @selected($order->status === 'shipped')>Shipped</option>
                                    <option value="delivered"  @selected($order->status === 'delivered')>Delivered</option>
                                    <option value="returned"   @selected($order->status === 'returned')>Returned</option>
                                    <option value="cancelled"  @selected($order->status === 'cancelled')>Cancelled</option>
                                </select>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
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
                                <a href="{{ route('admin.orders.show', $order->id) }}"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-primary-600 hover:bg-primary-50 transition" title="View Full Details">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 9l3 3m0 0l-3 3m3-3H8m13 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-16 text-center text-gray-500 font-medium">No orders match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($orders->hasPages())
        <div class="bg-white rounded-2xl border border-gray-100 px-4 py-3">
            {{ $orders->links() }}
        </div>
    @endif

    @endif

    {{-- ============================================================
         INCOMPLETE ORDERS TAB
    ============================================================ --}}
    @if ($mainTab === 'incomplete')
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-3 sm:p-4">
            <div class="relative">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="incompleteSearch" placeholder="Search by name or phone"
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent bg-gray-50 focus:bg-white transition">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5">
            @forelse ($incompleteOrders as $io)
                @php
                    $csKey   = $io->call_status ?? 'not_called';
                    $csInfo  = \App\Livewire\Admin\Orders::CALL_STATUSES[$csKey] ?? \App\Livewire\Admin\Orders::CALL_STATUSES['not_called'];
                    $csColor = match ($csInfo['color']) {
                        'green' => 'bg-green-50 text-green-700 border-green-200',
                        'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'red'   => 'bg-red-50 text-red-700 border-red-200',
                        'blue'  => 'bg-blue-50 text-blue-700 border-blue-200',
                        default => 'bg-gray-100 text-gray-600 border-gray-200',
                    };
                @endphp
                <div wire:key="io-card-{{ $io->id }}"
                     class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex flex-col">

                    {{-- Header: name + amount --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-black text-gray-900 truncate">{{ $io->name }}</p>
                            <div class="flex items-center gap-1.5 flex-wrap mt-1">
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-gray-100 text-gray-600 uppercase">{{ str_replace('_', ' ', $io->source) }}</span>
                                @if ($io->attempts > 1)
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-700">{{ $io->attempts }}× attempts</span>
                                @endif
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            @if ($io->total)
                                <p class="text-sm font-bold text-primary-600 whitespace-nowrap">৳{{ number_format($io->total, 2) }}</p>
                            @endif
                            <p class="text-[10px] text-gray-400 mt-0.5 whitespace-nowrap">{{ $io->last_activity_at?->diffForHumans() }}</p>
                        </div>
                    </div>

                    {{-- Contact + address --}}
                    <p class="text-xs text-gray-500 mt-2 truncate">{{ $io->phone }} @if($io->email) · {{ $io->email }} @endif</p>
                    @if ($io->shipping_address)
                        <p class="text-xs text-gray-400 mt-0.5 truncate">{{ $io->shipping_address }}{{ $io->city ? ', ' . $io->city : '' }}</p>
                    @endif
                    @if ($io->failed_reason)
                        <p class="text-xs text-red-500 font-medium mt-1.5 line-clamp-2">⚠️ {{ $io->failed_reason }}</p>
                    @endif

                    {{-- Call outcome — single control, badge lives inside the select's context via color ring --}}
                    <div class="mt-3">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Call Outcome</label>
                            @if ($io->call_status_updated_at)
                                <span class="text-[10px] text-gray-400">{{ $io->call_status_updated_at->diffForHumans() }}</span>
                            @endif
                        </div>
                        <select wire:change="updateIncompleteCallStatus({{ $io->id }}, $event.target.value)"
                            class="w-full text-xs font-bold rounded-lg px-2.5 py-2 border focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-pointer transition {{ $csColor }}">
                            @foreach (\App\Livewire\Admin\Orders::CALL_STATUSES as $key => $info)
                                <option value="{{ $key }}" @selected($csKey === $key)>{{ $info['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Actions — 2x2 grid, always tappable regardless of card width --}}
                    <div class="grid grid-cols-2 gap-2 mt-3 pt-3 border-t border-gray-100 mt-auto">
                        @if ($io->phone)
                            <a href="tel:{{ $io->phone }}"
                                class="text-center text-green-600 text-xs font-bold bg-green-50 hover:bg-green-100 px-3 py-2 rounded-xl transition truncate">
                                📞 Call
                            </a>
                        @else
                            <span></span>
                        @endif
                        <button type="button" wire:click="openConfirmIncomplete({{ $io->id }})"
                            class="text-white text-xs font-bold bg-primary-600 hover:bg-primary-700 px-3 py-2 rounded-xl transition truncate">
                            ✓ Confirm
                        </button>
                        <button wire:click="markIncompleteAbandoned({{ $io->id }})"
                            class="text-gray-500 text-xs font-bold bg-gray-50 hover:bg-gray-100 px-3 py-2 rounded-xl transition truncate">
                            Abandon
                        </button>
                        <button wire:click="deleteIncompleteOrder({{ $io->id }})"
                            wire:confirm="Remove this incomplete order record?"
                            class="text-red-600 text-xs font-bold bg-red-50 hover:bg-red-100 px-3 py-2 rounded-xl transition truncate">
                            Delete
                        </button>
                    </div>
                </div>
            @empty
                <div class="sm:col-span-2 xl:col-span-3 bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-500 font-medium text-sm">
                    No incomplete orders right now — nice.
                </div>
            @endforelse
        </div>

        @if ($incompleteOrders->hasPages())
            <div class="bg-white rounded-2xl border border-gray-100 px-4 py-3">
                {{ $incompleteOrders->links() }}
            </div>
        @endif
    @endif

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

                        {{-- Add product --}}
                        <div class="flex gap-2">
                            <select wire:model="ic_add_product_id" class="flex-1 min-w-0 px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                                <option value="">Add a product…</option>
                                @foreach ($icProducts as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="addIcProduct"
                                class="px-4 py-2.5 text-xs font-bold text-primary-700 bg-primary-50 hover:bg-primary-100 rounded-xl transition shrink-0">
                                + Add
                            </button>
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

                        @if ($qv->courier)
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
                                <select wire:change="updateStatus({{ $qv->id }}, $event.target.value)"
                                    class="w-full text-xs bg-white border border-gray-200 rounded-lg p-2 font-medium">
                                    @foreach (['pending', 'processing', 'shipped', 'delivered', 'returned', 'cancelled'] as $s)
                                        <option value="{{ $s }}" @selected($qv->status === $s)>{{ ucfirst($s) }}</option>
                                    @endforeach
                                </select>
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
                        <button type="button" wire:click="cancelAndFlagOrder({{ $qv->id }})"
                            wire:confirm="Cancel this order AND flag it as fraud (blacklists the phone number)? This cannot be undone."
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
                                $couriers = ['steadfast','pathao','redx','paperfly','carrybee'];
                            @endphp
                            <div class="space-y-2">
                                @foreach ($couriers as $courier)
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
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                    ⚠️ Pathao requires pre-configured store/city/zone IDs in <code>.env</code>.
                                </p>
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
