<div class="{{ \App\Models\Setting::get('store_theme', 'indigo') === 'caravan' ? 'cv-page' : '' }} max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

    {{-- Profile Header Card --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 mb-6 flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-primary-600 flex items-center justify-center text-white text-xl font-black flex-shrink-0 shadow overflow-hidden">
            @if(auth()->user()->avatar)
                <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar" class="w-full h-full object-cover">
            @else
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            @endif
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

        {{-- ── Sidebar Navigation ── --}}
        <div class="w-full lg:w-52 flex-shrink-0 mb-6 lg:mb-0 relative" x-data="{ menuOpen: false }">

            @php
                $tabs = [
                    ['orders',    '📦', 'Orders',    $orders->count()],
                    ['profile',   '👤', 'Profile',   null],
                    ['addresses', '📍', 'Addresses', $addresses->count()],
                    ['wishlist',  '❤️', 'Wishlist',  $wishlist->count()],
                    ['security',  '🔒', 'Security',  null],
                ];

                // Caravan has no wishlist heart, so only show this tab if the customer already has saved items.
                if (\App\Models\Setting::get('store_theme', 'indigo') === 'caravan') {
                    $tabs = array_values(array_filter($tabs, fn ($t) => $t[0] !== 'wishlist' || $t[3] > 0));
                }

                // Find the currently active tab details
                $currentTab = collect($tabs)->firstWhere(0, $activeTab) ?? $tabs[0];
            @endphp

            {{-- 1. MOBILE VIEW: Custom Dropdown Selector --}}
            <div class="block lg:hidden relative z-30">
                {{-- Active Tab Button --}}
                <button @click="menuOpen = !menuOpen"
                    class="w-full bg-white rounded-2xl border border-gray-100 shadow-sm p-4
                           flex items-center justify-between transition active:scale-[0.98]">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">{{ $currentTab[1] }}</span>
                        <span class="text-sm font-black text-gray-900">{{ $currentTab[2] }}</span>
                        @if ($currentTab[3])
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-primary-100 text-primary-700">
                                {{ $currentTab[3] }}
                            </span>
                        @endif
                    </div>
                    {{-- Chevron Icon --}}
                    <svg class="w-5 h-5 text-gray-400 transition-transform duration-200"
                         :class="menuOpen ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                {{-- Dropdown Menu --}}
                <div x-show="menuOpen"
                     @click.away="menuOpen = false"
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute top-full left-0 w-full mt-2 bg-white cv-solid rounded-2xl shadow-xl border border-gray-100 overflow-hidden"
                     style="display: none;">

                    <div class="p-2 flex flex-col gap-1">
                        @foreach ($tabs as [$tab, $icon, $label, $count])
                            <button wire:click="$set('activeTab', '{{ $tab }}')"
                                    @click="menuOpen = false"
                                class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold w-full text-left transition
                                       {{ $activeTab === $tab ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                                <span class="text-lg">{{ $icon }}</span>
                                <span class="flex-1">{{ $label }}</span>
                                @if ($count)
                                    <span class="text-[10px] font-black px-2 py-0.5 rounded-full
                                        {{ $activeTab === $tab ? 'bg-primary-200 text-primary-800' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $count }}
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 2. DESKTOP VIEW: Standard Vertical Sidebar (Hidden on Mobile) --}}
            <nav class="hidden lg:flex flex-col gap-1 bg-white rounded-3xl border border-gray-100 shadow-sm p-2">
                @foreach ($tabs as [$tab, $icon, $label, $count])
                    <button wire:click="$set('activeTab', '{{ $tab }}')"
                        class="flex items-center gap-2.5 px-4 py-2.5 rounded-2xl text-sm font-bold transition w-full text-left
                               {{ $activeTab === $tab
                                   ? 'bg-primary-600 text-white shadow-sm'
                                   : 'text-gray-600 hover:bg-gray-50' }}">
                        <span>{{ $icon }}</span>
                        <span class="flex-1">{{ $label }}</span>
                        @if ($count)
                            <span class="text-[10px] font-black px-1.5 py-0.5 rounded-full
                                {{ $activeTab === $tab ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500' }}">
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
                                     class="flex flex-col sm:flex-row sm:items-center gap-3 px-4 py-4 cursor-pointer
                                            hover:bg-gray-50 transition select-none">

                                    {{-- Left Side: Arrow & Order Info --}}
                                    <div class="flex items-start gap-3 w-full sm:w-auto sm:flex-1 min-w-0">
                                        <svg class="w-4 h-4 text-gray-400 mt-1 flex-shrink-0 transition-transform {{ $open ? 'rotate-90' : '' }}"
                                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                        </svg>

                                        <div class="flex-1 min-w-0">
                                            {{-- Added break-all for mobile so long IDs wrap --}}
                                            <p class="text-sm font-black text-gray-900 break-all sm:break-normal">
                                                #{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                                            </p>
                                            <p class="text-xs text-gray-400 mt-0.5">
                                                {{ $order->created_at->format('d M Y') }} · {{ $order->items->count() }} item(s)
                                            </p>
                                            @if ($order->tracking_number)
                                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100 rounded-md uppercase tracking-wide">
                                                    🚚 {{ $order->tracking_number }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Right Side: Price & Status --}}
                                    {{-- Spaced to align nicely under the text on mobile --}}
                                    <div class="flex items-center justify-between sm:justify-end gap-3 w-full sm:w-auto pl-7 sm:pl-0 flex-shrink-0 mt-2 sm:mt-0 border-t sm:border-0 border-gray-100 pt-3 sm:pt-0">
                                        <span class="text-sm font-black text-gray-900">
                                            ৳{{ number_format($order->total, 2) }}
                                        </span>
                                        <span class="px-2.5 py-1 text-[10px] font-black uppercase rounded-full tracking-wide {{ $color }}">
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
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">

                    {{-- Header Section --}}
                    <div class="mb-8 border-b border-gray-100 pb-5">
                        <h2 class="text-lg font-black text-gray-900">Personal Information</h2>
                        <p class="text-xs text-gray-500 mt-1">Update your personal details and contact information.</p>
                    </div>

                    {{-- Success Toast/Message --}}
                    @if (session('profile_success'))
                        <div class="mb-6 flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm font-bold shadow-sm"
                             x-data="{ show: true }"
                             x-show="show"
                             x-init="setTimeout(() => show = false, 4000)"
                             x-transition:leave="transition ease-in duration-300"
                             x-transition:leave-start="opacity-100 transform translate-y-0"
                             x-transition:leave-end="opacity-0 transform -translate-y-2">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            {{ session('profile_success') }}
                        </div>
                    @endif

                    {{-- Form --}}
                    <form wire:submit.prevent="updateProfile" class="max-w-xl space-y-6">

                        {{-- ── Avatar Upload Section ── --}}
                        <div class="flex items-center gap-5 sm:col-span-2 mb-2">
                            <div class="relative group w-20 h-20 shrink-0">
                                <label for="avatar_upload" class="cursor-pointer block w-full h-full rounded-2xl overflow-hidden shadow-sm border border-gray-200 relative bg-gray-50">

                                    {{-- Livewire temporary preview OR existing avatar OR initials --}}
                                    @if ($new_avatar)
                                        <img src="{{ $new_avatar->temporaryUrl() }}" class="w-full h-full object-cover">
                                    @elseif (auth()->user()->avatar)
                                        <img src="{{ Storage::url(auth()->user()->avatar) }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full bg-primary-600 flex items-center justify-center text-white text-2xl font-black">
                                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                        </div>
                                    @endif

                                    {{-- Hover Overlay --}}
                                    <div class="absolute inset-0 bg-black/50 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                    </div>
                                </label>

                                {{-- Hidden Input --}}
                                <input type="file" id="avatar_upload" wire:model="new_avatar" class="hidden" accept="image/*">
                            </div>

                            <div class="flex-1">
                                <h3 class="text-sm font-bold text-gray-900">Profile Photo</h3>
                                <p class="text-xs text-gray-500 mt-1">Recommended size 300x300px (Max 2MB).</p>

                                <div class="mt-2 flex items-center gap-3">
                                    <label for="avatar_upload" class="text-[11px] font-bold text-primary-600 bg-primary-50 hover:bg-primary-100 px-3 py-1.5 rounded-lg cursor-pointer transition">
                                        Upload Photo
                                    </label>
                                    {{-- Upload Loading Indicator --}}
                                    <div wire:loading wire:target="new_avatar" class="text-[11px] font-bold text-gray-400 flex items-center gap-1.5">
                                        <svg class="animate-spin w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                        Uploading...
                                    </div>
                                </div>

                                @error('new_avatar')
                                    <p class="text-red-500 text-xs mt-2 font-medium flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2">

                            {{-- Full Name --}}
                            <div class="sm:col-span-2">
                                <label for="profile_name" class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">
                                    Full Name
                                </label>
                                <input type="text" id="profile_name" wire:model="profile_name"
                                    class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl
                                           focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50
                                           focus:bg-white transition-colors duration-200 shadow-sm"
                                    placeholder="e.g. John Doe">
                                @error('profile_name')
                                    <p class="text-red-500 text-xs mt-1.5 font-medium flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Email Address --}}
                            <div class="sm:col-span-2">
                                <label for="profile_email" class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">
                                    Email Address
                                </label>
                                <input type="email" id="profile_email" wire:model="profile_email"
                                    class="w-full px-4 py-3 text-sm border border-gray-200 rounded-xl
                                           focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50
                                           focus:bg-white transition-colors duration-200 shadow-sm"
                                    placeholder="you@example.com">
                                @error('profile_email')
                                    <p class="text-red-500 text-xs mt-1.5 font-medium flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Phone Number --}}
                            <div class="sm:col-span-2">
                                <label for="profile_phone" class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">
                                    Phone Number
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400 text-sm font-bold">
                                        +880
                                    </span>
                                    <input type="text" id="profile_phone" wire:model="profile_phone"
                                        placeholder="17XXXXXXXX"
                                        class="w-full pl-14 pr-4 py-3 text-sm border border-gray-200 rounded-xl
                                               focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50
                                               focus:bg-white transition-colors duration-200 shadow-sm">
                                </div>
                                @error('profile_phone')
                                    <p class="text-red-500 text-xs mt-1.5 font-medium flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        {{-- Submit Button with Loading State --}}
                        <div class="pt-4">
                            <button type="submit"
                                wire:loading.attr="disabled"
                                class="w-full sm:w-auto px-8 py-3 bg-gray-900 hover:bg-gray-800 text-white text-sm
                                       font-bold rounded-xl transition-all shadow-sm hover:shadow-md
                                       flex items-center justify-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed">

                                {{-- Default State --}}
                                <span wire:loading.remove wire:target="updateProfile">
                                    Save Changes
                                </span>

                                {{-- Loading State --}}
                                <span wire:loading wire:target="updateProfile" class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Saving...
                                </span>
                            </button>
                        </div>
                    </form>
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
