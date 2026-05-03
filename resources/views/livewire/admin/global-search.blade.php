<div class="relative" x-data="{}" @click.outside="$wire.call('clear')">
    <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <input type="text"
               wire:model.live.debounce.300ms="query"
               placeholder="Search orders, products, customers..."
               class="w-full sm:w-72 pl-9 pr-4 py-2 rounded-xl border border-gray-200 text-sm
                      focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-gray-50">
        @if($query)
            <button wire:click="clear"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        @endif
    </div>

    {{-- Results Dropdown --}}
    @if ($open)
        <div class="absolute top-full left-0 mt-2 w-full sm:w-96 bg-white rounded-2xl shadow-xl border border-gray-100 z-50 overflow-hidden">

            @php
                $hasResults = $results['orders']->isNotEmpty()
                    || $results['products']->isNotEmpty()
                    || $results['customers']->isNotEmpty();
            @endphp

            @if (!$hasResults)
                <div class="px-5 py-8 text-center text-sm text-gray-400">
                    No results for "{{ $query }}"
                </div>
            @else

                {{-- Orders --}}
                @if ($results['orders']->isNotEmpty())
                    <div class="px-4 pt-3 pb-1">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Orders</p>
                    </div>
                    @foreach ($results['orders'] as $order)
                        <a href="{{ route('admin.orders') }}"
                           wire:click="clear"
                           class="flex items-center justify-between px-4 py-2.5 hover:bg-gray-50 transition">
                            <div>
                                <p class="text-sm font-semibold text-indigo-600">{{ $order->order_number }}</p>
                                <p class="text-xs text-gray-400">{{ $order->customer_name }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-bold text-gray-900">৳{{ number_format($order->total, 2) }}</p>
                                <span class="text-xs px-2 py-0.5 rounded-full font-semibold
                                    @if($order->status === 'pending')        bg-yellow-100 text-yellow-700
                                    @elseif($order->status === 'processing') bg-blue-100 text-blue-700
                                    @elseif($order->status === 'delivered')  bg-green-100 text-green-700
                                    @else bg-gray-100 text-gray-600 @endif">
                                    {{ ucfirst($order->status) }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                @endif

                {{-- Products --}}
                @if ($results['products']->isNotEmpty())
                    <div class="px-4 pt-3 pb-1 border-t border-gray-50">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Products</p>
                    </div>
                    @foreach ($results['products'] as $product)
                        <a href="{{ route('admin.products') }}"
                           wire:click="clear"
                           class="flex items-center justify-between px-4 py-2.5 hover:bg-gray-50 transition">
                            <p class="text-sm font-medium text-gray-800">{{ $product->name }}</p>
                            <span class="text-sm font-bold text-gray-900">৳{{ number_format($product->base_price, 2) }}</span>
                        </a>
                    @endforeach
                @endif

                {{-- Customers --}}
                @if ($results['customers']->isNotEmpty())
                    <div class="px-4 pt-3 pb-1 border-t border-gray-50">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Customers</p>
                    </div>
                    @foreach ($results['customers'] as $customer)
                        <a href="{{ route('admin.customers') }}"
                           wire:click="clear"
                           class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 transition">
                            <div class="w-7 h-7 rounded-full bg-indigo-100 flex items-center justify-center flex-shrink-0">
                                <span class="text-xs font-bold text-indigo-600">
                                    {{ strtoupper(substr($customer->name, 0, 1)) }}
                                </span>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $customer->name }}</p>
                                <p class="text-xs text-gray-400">{{ $customer->email }}</p>
                            </div>
                        </a>
                    @endforeach
                @endif

            @endif

            {{-- Footer --}}
            <div class="px-4 py-2 bg-gray-50 border-t border-gray-100 text-xs text-gray-400 text-center">
                Press ESC to close
            </div>
        </div>
    @endif
</div>
