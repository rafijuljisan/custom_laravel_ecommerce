<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Dashboard</h1>
                <p class="text-sm text-gray-500 mt-1">Welcome back, {{ auth()->user()->name }}!</p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-700 transition">Log Out</button>
            </form>
        </div>

        <h2 class="text-lg font-bold text-gray-800 mb-4">Order History</h2>

        @if($orders->isEmpty())
            <div class="bg-gray-50 rounded-xl p-8 text-center border border-gray-200 text-gray-500">
                You haven't placed any orders yet. <a href="{{ route('shop') }}" class="text-primary-600 font-bold hover:underline">Start shopping</a>.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider border-b border-gray-200">
                            <th class="p-4 font-semibold rounded-tl-xl">Order ID</th>
                            <th class="p-4 font-semibold">Date</th>
                            <th class="p-4 font-semibold">Total</th>
                            <th class="p-4 font-semibold">Status</th>
                            <th class="p-4 font-semibold rounded-tr-xl text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm text-gray-700 divide-y divide-gray-100">
                        @foreach($orders as $order)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="p-4 font-bold text-gray-900">#{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</td>
                            <td class="p-4">{{ $order->created_at->format('M d, Y') }}</td>
                            <td class="p-4 font-bold">৳{{ number_format($order->total, 2) }}</td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-full tracking-wide
                                    {{ $order->status === 'completed' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                    {{ $order->status }}
                                </span>
                            </td>
                            <td class="p-4 text-right">
                                <a href="{{ route('order.success', $order->id) }}" class="text-primary-600 font-semibold hover:text-primary-700 transition">View Details</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
