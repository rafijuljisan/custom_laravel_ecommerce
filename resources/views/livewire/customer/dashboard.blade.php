<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

    {{-- Profile Header Card --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 mb-6 flex items-center gap-4">
        <div class="w-14 h-14 rounded-2xl bg-primary-600 flex items-center justify-center
                    text-white text-xl font-black flex-shrink-0 shadow">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </div>
        <div class="flex-1 min-w-0">
            <p class="font-black text-gray-900 truncate">{{ auth()->user()->name }}</p>
            <p class="text-sm text-gray-500 truncate">{{ auth()->user()->email }}</p>
            @if (auth()->user()->phone)
                <p class="text-xs text-gray-400 mt-0.5">{{ auth()->user()->phone }}</p>
            @endif
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="text-xs font-bold text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100
                       px-3 py-2 rounded-xl transition">
                Log Out
            </button>
        </form>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">

        {{-- ── Sidebar Tab Nav ── --}}
        <div class="lg:w-52 flex-shrink-0">
            <nav class="bg-white rounded-3xl border border-gray-100 shadow-sm p-2
                        flex lg:flex-col gap-1 overflow-x-auto lg:overflow-visible">
                @foreach ([
                    ['orders',    '📦', 'Orders',    $orders->count()],
                    ['profile',   '👤', 'Profile',   null],
                    ['addresses', '📍', 'Addresses', $addresses->count()],
                    ['wishlist',  '❤️', 'Wishlist',  $wishlist->count()],
                    ['security',  '🔒', 'Security',  null],
                ] as [$tab, $icon, $label, $count])
                    <button wire:click="$set('activeTab', '{{ $tab }}')"
                        class="flex items-center gap-2.5 px-4 py-2.5 rounded-2xl text-sm font-bold
                               transition whitespace-nowrap flex-shrink-0 w-full text-left
                               {{ $activeTab === $tab
                                   ? 'bg-primary-600 text-white shadow-sm'
                                   : 'text-gray-600 hover:bg-gray-50' }}">
                        <span>{{ $icon }}</span>
                        <span class="flex-1">{{ $label }}</span>
                        @if ($count)
                            <span class="text-[10px] font-black px-1.5 py-0.5 rounded-full
                                {{ $activeTab === $tab
                                    ? 'bg-white/20 text-white'
                                    : 'bg-gray-100 text-gray-500' }}">
                                {{ $count }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </nav>
        </div>

        {{-- ── Main Content ── --}}
        <div class="flex-1 min-w-0">

            {{-- ══════════════════════════════════════════
                 ORDERS TAB
            ══════════════════════════════════════════ --}}
            @if ($activeTab === 'orders')
                <div class="space-y-3">
                    <h2 class="text-base font-black text-gray-900 mb-4">Order History</h2>

                    @if ($orders->isEmpty())
                        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-12 text-center">
                            <p class="text-3xl mb-3">📦</p>
                            <p class="text-sm text-gray-500 mb-3">No orders yet.</p>
                            <a href="{{ route('shop') }}"
                               class="text-sm font-bold text-primary-600 hover:underline">
                                Browse the shop →
                            </a>
                        </div>
                    @else
                        @foreach ($orders as $order)
                            @php
                                $sc = [
                                    'pending'    => 'bg-amber-100 text-amber-700',
                                    'processing' => 'bg-blue-100 text-blue-700',
                                    'shipped'    => 'bg-indigo-100 text-indigo-700',
                                    'delivered'  => 'bg-green-100 text-green-700',
                                    'cancelled'  => 'bg-red-100 text-red-700',
                                ];
                                $color = $sc[$order->status] ?? 'bg-gray-100 text-gray-600';
                                $open  = $expandedOrderId === $order->id;
                            @endphp
                            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">

                                {{-- Row --}}
                                <div wire:click="toggleOrder({{ $order->id }})"
                                     class="flex items-center gap-4 px-5 py-4 cursor-pointer
                                            hover:bg-gray-50 transition select-none">

                                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform
                                                {{ $open ? 'rotate-90' : '' }}"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>

                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-black text-gray-900">
                                            #{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                                        </p>
                                        <p class="text-xs text-gray-400 mt-0.5">
                                            {{ $order->created_at->format('d M Y') }} ·
                                            {{ $order->items->count() }} item(s)
                                        </p>
                                        @if ($order->tracking_number)
                                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5
                                                         text-[10px] font-bold bg-blue-50 text-blue-700
                                                         border border-blue-100 rounded-md uppercase tracking-wide">
                                                🚚 {{ $order->tracking_number }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-3 flex-shrink-0">
                                        <span class="text-sm font-black text-gray-900">
                                            ৳{{ number_format($order->total, 2) }}
                                        </span>
                                        <span class="px-2.5 py-1 text-[10px] font-black uppercase
                                                     rounded-full tracking-wide {{ $color }}">
                                            {{ $order->status }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Expanded detail --}}
                                @if ($open)
                                    <div class="border-t border-gray-100 bg-gray-50/50 px-5 py-5 space-y-5">

                                        {{-- Tracking --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div class="bg-white rounded-xl border border-gray-100 p-4">
                                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">
                                                    Delivery Zone
                                                </p>
                                                @if ($order->shippingZone)
                                                    <p class="text-sm font-bold text-gray-900">
                                                        {{ $order->shippingZone->name }}
                                                    </p>
                                                    <p class="text-xs text-gray-500 mt-0.5">
                                                        Shipping: ৳{{ number_format($order->shipping_cost, 2) }}
                                                    </p>
                                                @else
                                                    <p class="text-sm text-gray-400">—</p>
                                                @endif
                                            </div>
                                            <div class="bg-white rounded-xl border border-gray-100 p-4">
                                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">
                                                    Tracking
                                                </p>
                                                @if ($order->tracking_number)
                                                    <p class="text-sm font-mono font-bold text-gray-900">
                                                        {{ $order->tracking_number }}
                                                    </p>
                                                    @if ($order->tracking_url)
                                                        <a href="{{ $order->tracking_url }}"
                                                           target="_blank"
                                                           class="inline-flex items-center gap-1 mt-2 text-xs
                                                                  font-bold text-primary-600 hover:underline">
                                                            Track parcel →
                                                        </a>
                                                    @endif
                                                @else
                                                    <p class="text-xs text-gray-400">Not yet assigned.</p>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Items --}}
                                        <div class="space-y-2">
                                            @foreach ($order->items as $item)
                                                <div class="flex items-center justify-between bg-white
                                                            border border-gray-100 rounded-xl px-4 py-3">
                                                    <div>
                                                        <p class="text-sm font-bold text-gray-900">
                                                            {{ $item->product_name }}
                                                        </p>
                                                        @if ($item->variant_name)
                                                            <p class="text-[10px] font-bold text-primary-600
                                                                       uppercase tracking-wide mt-0.5">
                                                                {{ $item->variant_name }}
                                                            </p>
                                                        @endif
                                                        <p class="text-xs text-gray-500 mt-0.5">
                                                            {{ $item->quantity }} ×
                                                            ৳{{ number_format($item->unit_price, 2) }}
                                                        </p>
                                                    </div>
                                                    <span class="font-black text-sm text-gray-900">
                                                        ৳{{ number_format($item->subtotal, 2) }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>

                                        {{-- Totals + Invoice --}}
                                        <div class="bg-gray-900 text-white rounded-2xl px-5 py-4 flex
                                                    items-end justify-between">
                                            <div class="space-y-1 text-sm text-gray-400">
                                                <p>Subtotal:
                                                    <span class="text-white font-bold">
                                                        ৳{{ number_format($order->subtotal, 2) }}
                                                    </span>
                                                </p>
                                                <p>Shipping:
                                                    <span class="text-white font-bold">
                                                        ৳{{ number_format($order->shipping_cost, 2) }}
                                                    </span>
                                                </p>
                                            </div>
                                            <div class="text-right">
                                                <p class="text-xs text-gray-400 uppercase tracking-wide">Total</p>
                                                <p class="text-2xl font-black text-primary-400">
                                                    ৳{{ number_format($order->total, 2) }}
                                                </p>
                                                <a href="{{ route('orders.invoice', $order->id) }}"
                                                   target="_blank"
                                                   class="inline-block mt-2 text-xs font-bold text-white/70
                                                          hover:text-white underline transition">
                                                    Download Invoice
                                                </a>
                                            </div>
                                        </div>

                                        {{-- Status history --}}
                                        @if ($order->statusHistory->isNotEmpty())
                                            <div>
                                                <p class="text-[10px] font-bold text-gray-400 uppercase
                                                           tracking-wider mb-3">Status History</p>
                                                <div class="space-y-2.5">
                                                    @foreach ($order->statusHistory->sortByDesc('created_at') as $h)
                                                        <div class="flex items-start gap-3 text-sm">
                                                            <div class="w-2 h-2 rounded-full bg-primary-400
                                                                        mt-1.5 flex-shrink-0"></div>
                                                            <div>
                                                                <span class="font-bold text-gray-800 capitalize">
                                                                    {{ $h->status }}
                                                                </span>
                                                                @if ($h->note)
                                                                    <span class="text-gray-400 text-xs ml-1">
                                                                        — {{ $h->note }}
                                                                    </span>
                                                                @endif
                                                                <p class="text-xs text-gray-400 mt-0.5">
                                                                    {{ $h->created_at->format('d M Y, h:i A') }}
                                                                </p>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>

            {{-- ══════════════════════════════════════════
                 PROFILE TAB
            ══════════════════════════════════════════ --}}
            @elseif ($activeTab === 'profile')
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
                    <h2 class="text-base font-black text-gray-900 mb-6">Edit Profile</h2>

                    @if (session('profile_success'))
                        <div class="mb-5 flex items-center gap-2 px-4 py-3 bg-green-50 border
                                    border-green-200 text-green-700 rounded-xl text-sm font-bold"
                             x-data x-init="setTimeout(() => $el.remove(), 4000)">
                            ✅ {{ session('profile_success') }}
                        </div>
                    @endif

                    <div class="space-y-5 max-w-md">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">
                                Full Name
                            </label>
                            <input type="text" wire:model="profile_name"
                                class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl
                                       focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50
                                       focus:bg-white transition">
                            @error('profile_name')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">
                                Email Address
                            </label>
                            <input type="email" wire:model="profile_email"
                                class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl
                                       focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50
                                       focus:bg-white transition">
                            @error('profile_email')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">
                                Phone Number
                            </label>
                            <input type="text" wire:model="profile_phone"
                                   placeholder="+880..."
                                class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl
                                       focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50
                                       focus:bg-white transition">
                            @error('profile_phone')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <button wire:click="updateProfile"
                            class="w-full py-3 bg-gray-900 hover:bg-gray-800 text-white text-sm
                                   font-bold rounded-xl transition shadow-sm">
                            Save Changes
                        </button>
                    </div>
                </div>

            {{-- ══════════════════════════════════════════
                 ADDRESSES TAB
            ══════════════════════════════════════════ --}}
            @elseif ($activeTab === 'addresses')
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-black text-gray-900">Saved Addresses</h2>
                        @if (! $showAddressForm)
                            <button wire:click="openAddressForm()"
                                class="text-xs font-bold bg-primary-600 text-white px-4 py-2
                                       rounded-xl hover:bg-primary-700 transition shadow-sm">
                                + Add New
                            </button>
                        @endif
                    </div>

                    @if (session('addr_success'))
                        <div class="flex items-center gap-2 px-4 py-3 bg-green-50 border border-green-200
                                    text-green-700 rounded-xl text-sm font-bold"
                             x-data x-init="setTimeout(() => $el.remove(), 4000)">
                            ✅ {{ session('addr_success') }}
                        </div>
                    @endif

                    {{-- Add / Edit form --}}
                    @if ($showAddressForm)
                        <div class="bg-white rounded-2xl border border-primary-200 shadow-sm p-6">
                            <h3 class="text-sm font-black text-gray-900 mb-5">
                                {{ $editingAddressId ? 'Edit Address' : 'New Address' }}
                            </h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500
                                                  uppercase tracking-wider mb-1">Label</label>
                                    <select wire:model="addr_label"
                                        class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl
                                               focus:outline-none focus:ring-2 focus:ring-primary-500">
                                        <option>Home</option>
                                        <option>Work</option>
                                        <option>Other</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500
                                                  uppercase tracking-wider mb-1">Recipient Name</label>
                                    <input type="text" wire:model="addr_name"
                                        class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl
                                               focus:outline-none focus:ring-2 focus:ring-primary-500">
                                    @error('addr_name')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500
                                                  uppercase tracking-wider mb-1">Phone</label>
                                    <input type="text" wire:model="addr_phone"
                                        class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl
                                               focus:outline-none focus:ring-2 focus:ring-primary-500">
                                    @error('addr_phone')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500
                                                  uppercase tracking-wider mb-1">City</label>
                                    <input type="text" wire:model="addr_city"
                                        class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl
                                               focus:outline-none focus:ring-2 focus:ring-primary-500">
                                    @error('addr_city')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold text-gray-500
                                                  uppercase tracking-wider mb-1">Full Address</label>
                                    <textarea wire:model="addr_address" rows="2"
                                        class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl
                                               focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none">
                                    </textarea>
                                    @error('addr_address')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500
                                                  uppercase tracking-wider mb-1">Postal Code</label>
                                    <input type="text" wire:model="addr_postal"
                                        class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl
                                               focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>

                                <div class="flex items-center gap-2.5 pt-5">
                                    <input type="checkbox" wire:model="addr_is_default"
                                        id="default_check"
                                        class="w-4 h-4 rounded text-primary-600 border-gray-300
                                               focus:ring-primary-500 cursor-pointer">
                                    <label for="default_check"
                                        class="text-sm font-bold text-gray-700 cursor-pointer">
                                        Set as default
                                    </label>
                                </div>
                            </div>

                            <div class="flex gap-3 mt-5">
                                <button wire:click="saveAddress"
                                    class="flex-1 py-2.5 bg-gray-900 text-white text-sm font-bold
                                           rounded-xl hover:bg-gray-800 transition">
                                    {{ $editingAddressId ? 'Update Address' : 'Save Address' }}
                                </button>
                                <button wire:click="$set('showAddressForm', false)"
                                    class="px-5 py-2.5 border border-gray-200 text-gray-600 text-sm
                                           font-bold rounded-xl hover:bg-gray-50 transition">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    @endif

                    {{-- Address cards --}}
                    @if ($addresses->isEmpty() && ! $showAddressForm)
                        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-10 text-center">
                            <p class="text-2xl mb-2">📍</p>
                            <p class="text-sm text-gray-500">No saved addresses yet.</p>
                        </div>
                    @endif

                    @foreach ($addresses as $addr)
                        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5
                                    {{ $addr->is_default ? 'ring-2 ring-primary-400 ring-offset-1' : '' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="text-xs font-black px-2 py-0.5 rounded-full uppercase
                                            {{ $addr->label === 'Home' ? 'bg-blue-100 text-blue-700' :
                                               ($addr->label === 'Work' ? 'bg-purple-100 text-purple-700'
                                                                        : 'bg-gray-100 text-gray-600') }}">
                                            {{ $addr->label }}
                                        </span>
                                        @if ($addr->is_default)
                                            <span class="text-[10px] font-black px-2 py-0.5 rounded-full
                                                         bg-primary-100 text-primary-700 uppercase">
                                                Default
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-sm font-bold text-gray-900">{{ $addr->recipient_name }}</p>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $addr->phone }}</p>
                                    <p class="text-xs text-gray-600 mt-1">
                                        {{ $addr->address }}, {{ $addr->city }}
                                        @if ($addr->postal_code) – {{ $addr->postal_code }} @endif
                                    </p>
                                </div>
                                <div class="flex flex-col gap-2 flex-shrink-0">
                                    <button wire:click="openAddressForm({{ $addr->id }})"
                                        class="text-xs font-bold text-gray-600 bg-gray-100
                                               hover:bg-gray-200 px-3 py-1.5 rounded-lg transition">
                                        Edit
                                    </button>
                                    @if (! $addr->is_default)
                                        <button wire:click="setDefaultAddress({{ $addr->id }})"
                                            class="text-xs font-bold text-primary-600 bg-primary-50
                                                   hover:bg-primary-100 px-3 py-1.5 rounded-lg transition">
                                            Set default
                                        </button>
                                        <button wire:click="deleteAddress({{ $addr->id }})"
                                            wire:confirm="Remove this address?"
                                            class="text-xs font-bold text-red-500 bg-red-50
                                                   hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                            Remove
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

            {{-- ══════════════════════════════════════════
                 WISHLIST TAB
            ══════════════════════════════════════════ --}}
            @elseif ($activeTab === 'wishlist')
                <div>
                    <h2 class="text-base font-black text-gray-900 mb-4">My Wishlist</h2>

                    @if (session('wish_success'))
                        <div class="mb-4 flex items-center gap-2 px-4 py-3 bg-green-50 border
                                    border-green-200 text-green-700 rounded-xl text-sm font-bold"
                             x-data x-init="setTimeout(() => $el.remove(), 3000)">
                            ✅ {{ session('wish_success') }}
                        </div>
                    @endif

                    @if ($wishlist->isEmpty())
                        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-12 text-center">
                            <p class="text-3xl mb-3">❤️</p>
                            <p class="text-sm text-gray-500 mb-3">Your wishlist is empty.</p>
                            <a href="{{ route('shop') }}"
                               class="text-sm font-bold text-primary-600 hover:underline">
                                Explore products →
                            </a>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach ($wishlist as $item)
                                @php $product = $item->product; @endphp
                                @if ($product)
                                    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm
                                                overflow-hidden flex gap-4 p-4 group">
                                        {{-- Image --}}
                                        <a href="{{ route('product.detail', $product->slug) }}"
                                           class="flex-shrink-0">
                                            @if ($product->primary_image_url)
                                                <img src="{{ $product->primary_image_url }}"
                                                     alt="{{ $product->name }}"
                                                     class="w-20 h-20 object-cover rounded-xl border
                                                            border-gray-100 group-hover:opacity-90 transition">
                                            @else
                                                <div class="w-20 h-20 rounded-xl bg-gray-100 flex
                                                            items-center justify-center border border-gray-100">
                                                    <svg class="w-8 h-8 text-gray-300" fill="none"
                                                         stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              stroke-width="1.5"
                                                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/>
                                                    </svg>
                                                </div>
                                            @endif
                                        </a>

                                        {{-- Info --}}
                                        <div class="flex-1 min-w-0">
                                            <a href="{{ route('product.detail', $product->slug) }}"
                                               class="text-sm font-bold text-gray-900 hover:text-primary-600
                                                      transition line-clamp-2 leading-snug">
                                                {{ $product->name }}
                                            </a>

                                            <div class="flex items-center gap-2 mt-1.5">
                                                <span class="text-sm font-black text-primary-600">
                                                    ৳{{ number_format($product->selling_price, 2) }}
                                                </span>
                                                @if ($product->discount_price && $product->base_price > $product->discount_price)
                                                    <span class="text-xs text-gray-400 line-through">
                                                        ৳{{ number_format($product->base_price, 2) }}
                                                    </span>
                                                    <span class="text-[10px] font-black text-green-600
                                                                 bg-green-50 px-1.5 py-0.5 rounded-full">
                                                        -{{ $product->discount_percent }}%
                                                    </span>
                                                @endif
                                            </div>

                                            @if (! $product->isInStock())
                                                <span class="inline-block mt-1.5 text-[10px] font-bold
                                                             text-red-500 bg-red-50 px-2 py-0.5 rounded-full">
                                                    Out of stock
                                                </span>
                                            @endif

                                            <div class="flex items-center gap-2 mt-3">
                                                <a href="{{ route('product.detail', $product->slug) }}"
                                                   class="text-xs font-bold text-white bg-primary-600
                                                          hover:bg-primary-700 px-3 py-1.5 rounded-lg transition">
                                                    View
                                                </a>
                                                <button wire:click="removeFromWishlist({{ $product->id }})"
                                                    class="text-xs font-bold text-red-500 bg-red-50
                                                           hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                                    Remove
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

            {{-- ══════════════════════════════════════════
                 SECURITY TAB
            ══════════════════════════════════════════ --}}
            @elseif ($activeTab === 'security')
                <div class="space-y-6">

                    {{-- Change Password --}}
                    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
                        <h2 class="text-base font-black text-gray-900 mb-5">Change Password</h2>

                        @if (session('password_success'))
                            <div class="mb-5 flex items-center gap-2 px-4 py-3 bg-green-50 border
                                        border-green-200 text-green-700 rounded-xl text-sm font-bold"
                                 x-data x-init="setTimeout(() => $el.remove(), 4000)">
                                ✅ {{ session('password_success') }}
                            </div>
                        @endif

                        <div class="space-y-4 max-w-md">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500
                                              uppercase tracking-wider mb-1.5">Current Password</label>
                                <input type="password" wire:model="current_password"
                                    class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl
                                           focus:outline-none focus:ring-2 focus:ring-primary-500
                                           bg-gray-50 focus:bg-white transition">
                                @error('current_password')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-gray-500
                                              uppercase tracking-wider mb-1.5">New Password</label>
                                <input type="password" wire:model="new_password"
                                    class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl
                                           focus:outline-none focus:ring-2 focus:ring-primary-500
                                           bg-gray-50 focus:bg-white transition">
                                @error('new_password')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-gray-500
                                              uppercase tracking-wider mb-1.5">Confirm New Password</label>
                                <input type="password" wire:model="new_password_confirmation"
                                    class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl
                                           focus:outline-none focus:ring-2 focus:ring-primary-500
                                           bg-gray-50 focus:bg-white transition">
                            </div>

                            <button wire:click="updatePassword"
                                class="w-full py-3 bg-gray-900 hover:bg-gray-800 text-white text-sm
                                       font-bold rounded-xl transition shadow-sm">
                                Update Password
                            </button>
                        </div>
                    </div>

                    {{-- Account Deletion --}}
                    <div class="bg-white rounded-3xl border border-red-100 shadow-sm p-6">
                        <h3 class="text-sm font-black text-red-600 mb-1">Delete Account</h3>
                        <p class="text-xs text-gray-500 mb-4 max-w-md">
                            Submitting a deletion request will notify our admin team.
                            Your account and all data will be permanently removed within 48 hours.
                        </p>

                        @if (auth()->user()->deletion_requested_at)
                            <div class="flex items-center gap-2 px-4 py-3 bg-amber-50 border
                                        border-amber-200 text-amber-700 rounded-xl text-sm font-bold">
                                ⏳ Deletion requested on
                                {{ auth()->user()->deletion_requested_at->format('d M Y, h:i A') }}.
                                Contact support to cancel.
                            </div>
                        @elseif (session('deletion_success'))
                            <div class="flex items-center gap-2 px-4 py-3 bg-green-50 border
                                        border-green-200 text-green-700 rounded-xl text-sm font-bold">
                                ✅ {{ session('deletion_success') }}
                            </div>
                        @elseif (! $confirmDeletion)
                            <button wire:click="$set('confirmDeletion', true)"
                                class="text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100
                                       border border-red-200 px-4 py-2 rounded-xl transition">
                                Request Account Deletion
                            </button>
                        @else
                            <div class="space-y-3 max-w-sm">
                                <p class="text-xs font-bold text-gray-700">
                                    Type <span class="font-black text-red-600 bg-red-50 px-1 rounded">DELETE</span>
                                    to confirm:
                                </p>
                                <input type="text" wire:model="deletion_confirm_text"
                                    placeholder="DELETE"
                                    class="w-full px-4 py-3 text-sm border border-red-200 rounded-xl
                                           focus:outline-none focus:ring-2 focus:ring-red-400">
                                @error('deletion_confirm_text')
                                    <p class="text-red-500 text-xs">{{ $message }}</p>
                                @enderror
                                <div class="flex gap-3">
                                    <button wire:click="requestDeletion"
                                        class="flex-1 py-2.5 bg-red-600 hover:bg-red-700 text-white
                                               text-xs font-bold rounded-xl transition">
                                        Confirm Deletion Request
                                    </button>
                                    <button wire:click="$set('confirmDeletion', false)"
                                        class="px-4 py-2.5 border border-gray-200 text-gray-600
                                               text-xs font-bold rounded-xl hover:bg-gray-50 transition">
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

        </div>{{-- end main content --}}
    </div>{{-- end flex --}}
</div>
