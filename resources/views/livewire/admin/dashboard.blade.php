<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
        <p class="text-sm text-gray-500 mt-0.5">Welcome back! Here's what's happening today.</p>
    </div>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @php
            $cards = [
                [
                    'label'  => 'Sales Today',
                    'value'  => '৳' . number_format($totalSalesToday, 2),
                    'color'  => 'bg-indigo-500',
                    'icon'   => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'label'  => 'Pending Orders',
                    'value'  => $pendingOrders,
                    'color'  => 'bg-yellow-500',
                    'icon'   => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'label'  => 'Active Products',
                    'value'  => $activeProducts,
                    'color'  => 'bg-green-500',
                    'icon'   => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                ],
                [
                    'label'  => 'Total Orders',
                    'value'  => $totalOrders,
                    'color'  => 'bg-purple-500',
                    'icon'   => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                ],
            ];
        @endphp

        @foreach ($cards as $card)
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 {{ $card['color'] }} rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
                    </svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">{{ $card['label'] }}</p>
                    <p class="text-xl font-bold text-gray-900 mt-0.5">{{ $card['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Recent Orders --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-900">Recent Orders</h2>
            <a href="{{ route('admin.orders') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">View all →</a>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Order</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Customer</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Total</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse (App\Models\Order::with('items')->latest()->take(5)->get() as $order)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3.5 text-sm font-semibold text-indigo-600">{{ $order->order_number }}</td>
                            <td class="px-5 py-3.5 text-sm text-gray-700">{{ $order->customer_name }}</td>
                            <td class="px-5 py-3.5 text-sm font-bold text-gray-900">৳{{ number_format($order->total, 2) }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold
                                    @if($order->status === 'pending')        bg-yellow-100 text-yellow-800
                                    @elseif($order->status === 'processing') bg-blue-100 text-blue-800
                                    @elseif($order->status === 'shipped')    bg-purple-100 text-purple-800
                                    @elseif($order->status === 'delivered')  bg-green-100 text-green-800
                                    @elseif($order->status === 'cancelled')  bg-red-100 text-red-800
                                    @endif">
                                    {{ ucfirst($order->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-sm text-gray-400">No orders yet</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse (App\Models\Order::latest()->take(5)->get() as $order)
                <div class="px-4 py-3 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold text-indigo-600">{{ $order->order_number }}</p>
                        <p class="text-xs text-gray-500">{{ $order->customer_name }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-bold text-gray-900">৳{{ number_format($order->total, 2) }}</p>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full
                            @if($order->status === 'pending')        bg-yellow-100 text-yellow-700
                            @elseif($order->status === 'processing') bg-blue-100 text-blue-700
                            @elseif($order->status === 'delivered')  bg-green-100 text-green-700
                            @elseif($order->status === 'cancelled')  bg-red-100 text-red-700
                            @else bg-gray-100 text-gray-600
                            @endif">
                            {{ ucfirst($order->status) }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-gray-400">No orders yet</div>
            @endforelse
        </div>
    </div>
</div>
