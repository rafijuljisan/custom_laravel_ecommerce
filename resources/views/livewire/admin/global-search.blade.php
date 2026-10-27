@php
    $flatIndex = 0; // increments per result row for keyboard nav
@endphp

<div
    class="relative"
    x-data="{
        open: @entangle('open'),
        highlighted: @entangle('highlighted'),
        total: {{ $totalResults ?? 0 }},
        handleKey(e) {
            if (!this.open) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                this.highlighted = (this.highlighted + 1) % this.total;
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                this.highlighted = (this.highlighted - 1 + this.total) % this.total;
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const el = document.querySelector('[data-result-index="' + this.highlighted + '"]');
                if (el) el.click();
            } else if (e.key === 'Escape') {
                $wire.call('clear');
            }
        }
    }"
    @keydown.window="handleKey($event)"
    @click.outside="$wire.call('clear')"
>
    {{-- ── Input ──────────────────────────────────────────────────────── --}}
    <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
        </svg>

        <input
            type="text"
            wire:model.live.debounce.250ms="query"
            placeholder="Search products, orders, customers…"
            autocomplete="off"
            class="w-full sm:w-80 pl-9 pr-9 py-2.5 rounded-xl border border-gray-200
                   text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50
                   transition placeholder-gray-400"
        >

        @if($query)
            <button wire:click="clear"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        @endif
    </div>

    {{-- ── Dropdown ────────────────────────────────────────────────────── --}}
    @if ($open)
    <div class="absolute top-full left-0 mt-2 w-full sm:w-[420px] bg-white rounded-2xl
                shadow-xl shadow-gray-200/80 border border-gray-100 z-50 overflow-hidden">

        @php
            $hasResults = $results['orders']->isNotEmpty()
                || $results['products']->isNotEmpty()
                || $results['customers']->isNotEmpty();
        @endphp

        @if (!$hasResults)
            <div class="px-5 py-10 text-center">
                <svg class="w-10 h-10 text-gray-200 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                </svg>
                <p class="text-sm font-medium text-gray-400">No results for
                    <span class="text-gray-700">"{{ $query }}"</span>
                </p>
                <p class="text-xs text-gray-300 mt-1">Try a different keyword</p>
            </div>

        @else

            {{-- ── Orders ──────────────────────────────────────────────── --}}
            @if ($results['orders']->isNotEmpty())
                <div class="px-4 pt-3 pb-1.5 flex items-center justify-between">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Orders</p>
                    <a href="{{ route('admin.orders') }}"
                       wire:click="clear"
                       class="text-[10px] font-bold text-primary-500 hover:text-primary-700 transition">
                        View all →
                    </a>
                </div>

                @foreach ($results['orders'] as $order)
                    @php $idx = $flatIndex++ @endphp
                    <a href="{{ route('admin.orders.show', $order->id) }}"
                       wire:click="clear"
                       data-result-index="{{ $idx }}"
                       class="flex items-center justify-between px-4 py-2.5 transition
                              {{ $highlighted === $idx ? 'bg-primary-50' : 'hover:bg-gray-50' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-indigo-50 border border-indigo-100
                                        flex items-center justify-center flex-shrink-0">
                                <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-indigo-600 truncate">
                                    {{ $order->order_number }}
                                    <span class="text-[10px] font-semibold text-gray-300">#{{ $order->id }}</span>
                                </p>
                                <p class="text-xs text-gray-400 truncate">
                                    {{ $order->customer_name }}
                                    @if ($order->consignment_id)
                                        · <span class="font-mono text-gray-500">CN: {{ $order->consignment_id }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0 ml-3">
                            <p class="text-sm font-bold text-gray-900">৳{{ number_format($order->total, 2) }}</p>
                            <span @class([
                                'text-[10px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider',
                                'bg-yellow-100 text-yellow-700' => $order->status === 'pending',
                                'bg-blue-100 text-blue-700'     => $order->status === 'processing',
                                'bg-green-100 text-green-700'   => $order->status === 'delivered',
                                'bg-gray-100 text-gray-500'     => !in_array($order->status, ['pending','processing','delivered']),
                            ])>{{ ucfirst($order->status) }}</span>
                        </div>
                    </a>
                @endforeach
            @endif

            {{-- ── Products ─────────────────────────────────────────────── --}}
            @if ($results['products']->isNotEmpty())
                <div class="px-4 pt-3 pb-1.5 flex items-center justify-between
                            {{ $results['orders']->isNotEmpty() ? 'border-t border-gray-50' : '' }}">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Products</p>
                    {{-- "View all" passes the search query directly to the products list --}}
                    <a href="{{ route('admin.products', ['search' => $query]) }}"
                       wire:click="clear"
                       class="text-[10px] font-bold text-primary-500 hover:text-primary-700 transition">
                        View all →
                    </a>
                </div>

                @foreach ($results['products'] as $product)
                    @php
                        $idx   = $flatIndex++;
                        $thumb = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
                    @endphp
                    <a href="{{ route('admin.products.edit', $product->id) }}"
                       wire:click="clear"
                       data-result-index="{{ $idx }}"
                       class="flex items-center gap-3 px-4 py-2.5 transition
                              {{ $highlighted === $idx ? 'bg-primary-50' : 'hover:bg-gray-50' }}">

                        {{-- Thumbnail --}}
                        @if ($thumb)
                            <img src="{{ $thumb->url }}" alt="{{ $product->name }}"
                                 class="w-9 h-9 rounded-lg object-cover border border-gray-100 flex-shrink-0">
                        @else
                            <div class="w-9 h-9 rounded-lg bg-gray-100 border border-gray-100
                                        flex items-center justify-center flex-shrink-0">
                                <svg class="w-4 h-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        @endif

                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-800 truncate">{{ $product->name }}</p>
                            <p class="text-xs text-gray-400 truncate">
                                {{ $product->category->name ?? '—' }}
                                @if (!$product->is_active)
                                    · <span class="text-amber-500 font-semibold">Inactive</span>
                                @endif
                                @if (isset($product->status) && $product->status === 'draft')
                                    · <span class="text-gray-400 font-semibold">Draft</span>
                                @endif
                            </p>
                        </div>

                        <div class="text-right flex-shrink-0">
                            @if ($product->discount_price)
                                <p class="text-sm font-bold text-primary-600">৳{{ number_format($product->discount_price, 2) }}</p>
                                <p class="text-[10px] text-gray-300 line-through">৳{{ number_format($product->base_price, 2) }}</p>
                            @else
                                <p class="text-sm font-bold text-gray-900">৳{{ number_format($product->base_price, 2) }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            @endif

            {{-- ── Customers ────────────────────────────────────────────── --}}
            @if ($results['customers']->isNotEmpty())
                <div class="px-4 pt-3 pb-1.5 flex items-center justify-between
                            {{ $results['orders']->isNotEmpty() || $results['products']->isNotEmpty() ? 'border-t border-gray-50' : '' }}">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Customers</p>
                    <a href="{{ route('admin.customers', ['search' => $query]) }}"
                       wire:click="clear"
                       class="text-[10px] font-bold text-primary-500 hover:text-primary-700 transition">
                        View all →
                    </a>
                </div>

                @foreach ($results['customers'] as $customer)
                    @php $idx = $flatIndex++ @endphp
                    <a href="{{ route('admin.customers.show', $customer->id) }}"
                       wire:click="clear"
                       data-result-index="{{ $idx }}"
                       class="flex items-center gap-3 px-4 py-2.5 transition
                              {{ $highlighted === $idx ? 'bg-primary-50' : 'hover:bg-gray-50' }}">

                        <div class="w-8 h-8 rounded-full bg-primary-50 border border-primary-100
                                    flex items-center justify-center flex-shrink-0">
                            <span class="text-xs font-bold text-primary-600">
                                {{ strtoupper(substr($customer->name, 0, 1)) }}
                            </span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-800 truncate">{{ $customer->name }}</p>
                            <p class="text-xs text-gray-400 truncate">{{ $customer->email }}</p>
                        </div>

                        @if($customer->orders_count ?? $customer->orders()->count())
                            <span class="text-[10px] font-bold text-gray-400 flex-shrink-0">
                                {{ $customer->orders_count ?? $customer->orders()->count() }} orders
                            </span>
                        @endif
                    </a>
                @endforeach
            @endif

        @endif

        {{-- ── Footer ──────────────────────────────────────────────────── --}}
        <div class="px-4 py-2 bg-gray-50/80 border-t border-gray-100
                    flex items-center justify-between text-[10px] text-gray-300">
            <span>↑↓ navigate</span>
            <span>↵ open &nbsp;·&nbsp; ESC close</span>
        </div>
    </div>
    @endif
</div>
