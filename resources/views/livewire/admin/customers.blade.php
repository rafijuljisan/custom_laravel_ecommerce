<div class="space-y-6">

    {{-- Page Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Customers</h1>
        <p class="text-sm text-gray-500 mt-0.5">View and manage all registered users</p>
    </div>

    {{-- Flash Messages --}}
    @if (session()->has('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @php
            $statCards = [
                ['label' => 'Total Customers', 'value' => $stats['total'],      'color' => 'bg-indigo-500',  'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['label' => 'New Today',       'value' => $stats['new'],        'color' => 'bg-green-500',   'icon' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z'],
                ['label' => 'Have Orders',     'value' => $stats['withOrders'], 'color' => 'bg-purple-500',  'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
                ['label' => 'Admins',          'value' => $stats['admins'],     'color' => 'bg-yellow-500',  'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
            ];
        @endphp

        @foreach ($statCards as $card)
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 {{ $card['color'] }} rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
                    </svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">{{ $card['label'] }}</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $card['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Search --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" wire:model.live.debounce.300ms="search"
                placeholder="Search by name or email..."
                class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">

        {{-- Desktop --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Orders</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Spent</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Role</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Joined</th>
                        <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    {{-- Avatar --}}
                                    <div class="w-9 h-9 rounded-full bg-indigo-100 flex items-center justify-center flex-shrink-0">
                                        <span class="text-sm font-bold text-indigo-600">
                                            {{ strtoupper(substr($customer->name, 0, 1)) }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">{{ $customer->name }}</p>
                                        <p class="text-xs text-gray-400">{{ $customer->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-sm font-semibold text-gray-900">{{ $customer->orders_count }}</span>
                                <span class="text-xs text-gray-400 ml-1">order(s)</span>
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-sm font-bold text-gray-900">
                                    ৳{{ number_format($customer->orders_sum_total ?? 0, 2) }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($customer->is_admin)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">Admin</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Customer</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-gray-500">
                                {{ $customer->created_at->format('d M Y') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button wire:click="viewCustomer({{ $customer->id }})"
                                        class="text-indigo-600 text-xs font-semibold bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                                        View
                                    </button>
                                    <button wire:click="toggleAdmin({{ $customer->id }})"
                                        wire:confirm="Are you sure you want to change this user's role?"
                                        class="text-xs font-semibold px-3 py-1.5 rounded-lg transition
                                            {{ $customer->is_admin
                                                ? 'bg-yellow-50 text-yellow-700 hover:bg-yellow-100'
                                                : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                        {{ $customer->is_admin ? 'Remove Admin' : 'Make Admin' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <p class="text-gray-400 text-sm">No customers found</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($customers as $customer)
                <div class="p-4 space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center flex-shrink-0">
                            <span class="text-sm font-bold text-indigo-600">
                                {{ strtoupper(substr($customer->name, 0, 1)) }}
                            </span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-900 truncate">{{ $customer->name }}</p>
                            <p class="text-xs text-gray-400 truncate">{{ $customer->email }}</p>
                        </div>
                        @if ($customer->is_admin)
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">Admin</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500">{{ $customer->orders_count }} orders</span>
                        <span class="font-bold text-gray-900">৳{{ number_format($customer->orders_sum_total ?? 0, 2) }}</span>
                    </div>
                    <div class="flex gap-2">
                        <button wire:click="viewCustomer({{ $customer->id }})"
                            class="flex-1 text-center text-indigo-600 text-xs font-semibold bg-indigo-50 py-2 rounded-lg">
                            View Details
                        </button>
                        <button wire:click="toggleAdmin({{ $customer->id }})"
                            wire:confirm="Change this user's role?"
                            class="flex-1 text-center text-xs font-semibold py-2 rounded-lg
                                {{ $customer->is_admin ? 'bg-yellow-50 text-yellow-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $customer->is_admin ? 'Remove Admin' : 'Make Admin' }}
                        </button>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-sm text-gray-400">No customers found</div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($customers->hasPages())
            <div class="px-5 py-4 border-t border-gray-100">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

    {{-- Customer Detail Modal --}}
    @if ($selectedCustomer)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4"
             wire:click.self="closeCustomer()">
            <div class="absolute inset-0 bg-black/40 backdrop-blur-sm"></div>

            <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                {{-- Modal Header --}}
                <div class="sticky top-0 bg-white border-b border-gray-100 px-6 py-4 flex items-center justify-between rounded-t-2xl z-10">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center">
                            <span class="text-sm font-bold text-indigo-600">
                                {{ strtoupper(substr($selectedCustomer->name, 0, 1)) }}
                            </span>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-gray-900">{{ $selectedCustomer->name }}</h2>
                            <p class="text-xs text-gray-400">{{ $selectedCustomer->email }}</p>
                        </div>
                    </div>
                    <button wire:click="closeCustomer()" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-6">
                    {{-- Info Cards --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div class="bg-gray-50 rounded-xl p-4 text-center">
                            <p class="text-2xl font-bold text-gray-900">{{ $customerOrders->count() }}</p>
                            <p class="text-xs text-gray-500 mt-1">Total Orders</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 text-center">
                            <p class="text-2xl font-bold text-gray-900">
                                ৳{{ number_format($customerOrders->sum('total'), 2) }}
                            </p>
                            <p class="text-xs text-gray-500 mt-1">Total Spent</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 text-center col-span-2 sm:col-span-1">
                            <p class="text-2xl font-bold text-gray-900">
                                {{ $selectedCustomer->created_at->diffForHumans() }}
                            </p>
                            <p class="text-xs text-gray-500 mt-1">Member Since</p>
                        </div>
                    </div>

                    {{-- Role Badge --}}
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-gray-500">Role:</span>
                        @if ($selectedCustomer->is_admin)
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">Admin</span>
                        @else
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Customer</span>
                        @endif
                    </div>

                    {{-- Order History --}}
                    <div>
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">Order History</h3>

                        @if ($customerOrders->isEmpty())
                            <div class="bg-gray-50 rounded-xl p-6 text-center text-sm text-gray-400">
                                No orders placed yet
                            </div>
                        @else
                            <div class="space-y-2">
                                @foreach ($customerOrders as $order)
                                    <div class="flex items-center justify-between bg-gray-50 rounded-xl px-4 py-3">
                                        <div>
                                            <p class="text-sm font-semibold text-indigo-600">{{ $order->order_number }}</p>
                                            <p class="text-xs text-gray-400">{{ $order->created_at->format('d M Y') }}</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-sm font-bold text-gray-900">৳{{ number_format($order->total, 2) }}</p>
                                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full
                                                @if($order->status === 'pending')        bg-yellow-100 text-yellow-800
                                                @elseif($order->status === 'processing') bg-blue-100 text-blue-800
                                                @elseif($order->status === 'shipped')    bg-purple-100 text-purple-800
                                                @elseif($order->status === 'delivered')  bg-green-100 text-green-800
                                                @elseif($order->status === 'cancelled')  bg-red-100 text-red-800
                                                @endif">
                                                {{ ucfirst($order->status) }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
