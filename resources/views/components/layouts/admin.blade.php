<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin Panel' }}</title>

    {{-- Inter Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    {{-- Favicon --}}
    @php $favicon = \App\Models\Setting::get('store_favicon'); @endphp
    @if($favicon)
        <link rel="icon" type="image/png" href="{{ Storage::url($favicon) }}">
        <link rel="shortcut icon" href="{{ Storage::url($favicon) }}">
    @else
        <link rel="icon" href="/favicon.ico">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('vite')
    <link href="https://cdnjs.cloudflare.com/ajax/libs/quill/1.3.7/quill.snow.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/quill/1.3.7/quill.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

    {{-- Dynamic Theme Variables --}}
    @php
        $theme = \App\Models\Setting::get('store_theme', 'indigo');
    @endphp

    <style>
        :root {
            /* Fallback/Default Indigo */
            --color-primary-50: #EEF2FF;
            --color-primary-100: #E0E7FF;
            --color-primary-200: #C7D2FE;
            --color-primary-500: #6366F1;
            --color-primary-600: #4F46E5;
            --color-primary-700: #4338CA;
            --color-primary-800: #3730A3;
        }

        @if($theme === 'blue')
            :root {
                --color-primary-50: #EFF6FF;
                --color-primary-100: #DBEAFE;
                --color-primary-200: #BFDBFE;
                --color-primary-500: #3B82F6;
                --color-primary-600: #2563EB;
                --color-primary-700: #1D4ED8;
                --color-primary-800: #1E40AF;
            }
        @elseif($theme === 'orange')
            :root {
                --color-primary-50: #FFF7ED;
                --color-primary-100: #FFEDD5;
                --color-primary-200: #FED7AA;
                --color-primary-500: #F97316;
                --color-primary-600: #EA580C;
                --color-primary-700: #C2410C;
                --color-primary-800: #9A3412;
            }
        @elseif($theme === 'green')
            :root {
                --color-primary-50: #ECFDF5;
                --color-primary-100: #D1FAE5;
                --color-primary-200: #A7F3D0;
                --color-primary-500: #10B981;
                --color-primary-600: #059669;
                --color-primary-700: #047857;
                --color-primary-800: #065F46;
            }
        @elseif($theme === 'red')
            :root {
                --color-primary-50: #FFF1F2;
                --color-primary-100: #FFE4E6;
                --color-primary-200: #FECDD3;
                --color-primary-500: #F43F5E;
                --color-primary-600: #E11D48;
                --color-primary-700: #BE123C;
                --color-primary-800: #9F1239;
            }
        @endif

        body { font-family: 'Inter', sans-serif; }

        /* Sidebar scrollbar - light theme */
        .sidebar-scroll::-webkit-scrollbar { width: 5px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #E5E7EB; border-radius: 0; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: #D1D5DB; }
    </style>
</head>
<body class="admin-ui bg-gray-50 text-gray-800 antialiased" x-data="{ sidebarOpen: false }">

    <div class="absolute inset-0 bg-black/30 z-20 lg:hidden"
         x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" style="display: none;"></div>

    <div class="flex h-screen overflow-hidden">

        {{-- Sidebar (light theme) --}}
        <aside class="fixed lg:static inset-y-0 left-0 z-30 w-60 bg-white text-gray-700 flex flex-col
                      border-r border-gray-200 shadow-lg lg:shadow-none
                      transform transition-transform duration-200 lg:translate-x-0"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

            <div class="px-3 h-12 border-b border-gray-200 flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                    <div class="w-7 h-7 bg-primary-600 rounded-sm flex items-center justify-center">
                        <span class="text-white text-sm font-bold">S</span>
                    </div>
                    <span class="text-base font-bold tracking-tight text-gray-900">ShopAdmin</span>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden text-gray-400 hover:text-gray-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

                        <nav class="flex-1 px-2 py-2 overflow-y-auto sidebar-scroll space-y-0.5">
                @php
                    $navItems = [
                        // --- TOP LEVEL (Priority & Most Used) ---
                        ['type' => 'heading', 'label' => 'Main'],
                        [
                            'type'  => 'link',
                            'route' => 'admin.dashboard',
                            'label' => 'Dashboard',
                            'can'   => 'dashboard.view',
                            'icon'  => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'
                        ],
                        [
                            'type'  => 'link',
                            'route' => 'admin.orders',
                            'label' => 'Orders',
                            'can'   => 'orders.view',
                            'icon'  => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'
                        ],
                        [
                            'type'  => 'link',
                            'route' => 'admin.order-confirmations',
                            'label' => 'Order Confirmations',
                            'can'   => 'orders.view',
                            'icon'  => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'
                        ],
                        [
                            'type'  => 'link',
                            'route' => 'admin.fraud-checker',
                            'label' => 'Fraud Checker',
                            'can'   => 'fraud-checker.view',
                            'icon'  => 'M9 12l2 2 4-4M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z'
                        ],
                        [
                            'type'  => 'link',
                            'route' => 'admin.products',
                            'label' => 'Products',
                            'can'   => 'products.view',
                            'icon'  => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'
                        ],
                        [
                            'type'  => 'link',
                            'route' => 'admin.customers',
                            'label' => 'Customers',
                            'can'   => 'customers.view',
                            'icon'  => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'
                        ],
                        [
                            'type'  => 'link',
                            'route' => 'admin.chat',
                            'label' => 'Team Chat',
                            'can'   => 'chat.view',
                            'icon'  => 'M8 10h8M8 14h5m-7 6l-2 2V6a2 2 0 012-2h12a2 2 0 012 2v10a2 2 0 01-2 2H6z'
                        ],

                        // --- DROPDOWNS ---
                        ['type' => 'heading', 'label' => 'Manage'],
                        [
                            'type'  => 'dropdown',
                            'label' => 'Catalog & Operations',
                            'icon'  => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
                            'items' => [
                                ['route' => 'admin.categories', 'label' => 'Categories', 'can' => 'categories.view'],
                                ['route' => 'admin.reviews', 'label' => 'Product Reviews', 'can' => 'product-reviews.view'],
                                ['route' => 'admin.faq-library', 'label' => 'FAQ Library', 'can' => 'dashboard.view'], // Assuming baseline perm
                                ['route' => 'admin.shipping-zones', 'label' => 'Shipping Zones', 'can' => 'shipping-zone.view'],
                            ]
                        ],
                        [
                            'type'  => 'dropdown',
                            'label' => 'Marketing',
                            'icon'  => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z',
                            'items' => [
                                ['route' => 'admin.coupons', 'label' => 'Coupons', 'can' => 'coupons.view'],
                                ['route' => 'admin.banners', 'label' => 'Sliders & Banners', 'can' => 'banners.view'],
                                ['route' => 'admin.finance.campaigns', 'label' => 'Campaigns', 'can' => 'finance_marketing.view'],
                                ['route' => 'admin.finance.ad-spend', 'label' => 'Ad Spend', 'can' => 'finance_marketing.view'],
                                ['route' => 'admin.fb-capi-events', 'label' => 'Tracking Events', 'can' => 'dashboard.view'],
                            ]
                        ],
                        [
                            'type'  => 'dropdown',
                            'label' => 'Store Financials',
                            'icon'  => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                            'items' => [
                                ['route' => 'admin.finance.home', 'label' => 'Overview', 'can' => 'finance_dashboard.view'],
                                ['route' => 'admin.finance.ledger', 'label' => 'Ledger', 'can' => 'finance_ledger.view'],
                                ['route' => 'admin.finance.accounts', 'label' => 'Accounts', 'can' => 'finance_accounts.view'],
                                ['route' => 'admin.finance.expenses', 'label' => 'Expenses', 'can' => 'finance_expenses.view'],
                                ['route' => 'admin.finance.recurring', 'label' => 'Recurring Exp.', 'can' => 'finance_recurring.view'],
                                ['route' => 'admin.finance.transfers', 'label' => 'Transfers', 'can' => 'finance_transfers.view'],
                                ['route' => 'admin.finance.purchases', 'label' => 'Purchases', 'can' => 'finance_purchases.view'],
                                ['route' => 'admin.finance.vendors', 'label' => 'Vendors', 'can' => 'finance_vendors.view'],
                                ['route' => 'admin.finance.categories', 'label' => 'Categories', 'can' => 'finance_categories.view'],
                                ['route' => 'admin.finance.periods', 'label' => 'Periods', 'can' => 'finance_periods.view'],
                            ]
                        ],
                        [
                            'type'  => 'dropdown',
                            'label' => 'Inventory & Logistics',
                            'icon'  => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
                            'items' => [
                                ['route' => 'admin.finance.inventory', 'label' => 'Inventory', 'can' => 'finance_inventory.view'],
                                ['route' => 'admin.finance.movements', 'label' => 'Stock Movements', 'can' => 'finance_inventory.view'],
                                ['route' => 'admin.finance.settlements', 'label' => 'Courier Settlements', 'can' => 'finance_settlements.view'],
                                ['route' => 'admin.finance.returns', 'label' => 'Returns', 'can' => 'finance_returns.view'],
                                ['route' => 'admin.stock-incidents', 'label' => 'Stock Incidents', 'can' => 'stock-incidents.view'],
                            ]
                        ],
                        [
                            'type'  => 'dropdown',
                            'label' => 'Owners & Investments',
                            'icon'  => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                            'items' => [
                                ['route' => 'admin.finance.owners', 'label' => 'Owners', 'can' => 'finance_owners.view'],
                                ['route' => 'admin.finance.profit-rules', 'label' => 'Profit Rules', 'can' => 'finance_profit_rules.view'],
                                ['route' => 'admin.finance.distributions', 'label' => 'Distributions', 'can' => 'finance_distributions.view'],
                                ['route' => 'admin.finance.withdrawals', 'label' => 'Withdrawals', 'can' => 'finance_withdrawals.view'],
                                ['route' => 'admin.finance.investors', 'label' => 'Investors', 'can' => 'finance_investors.view'],
                                ['route' => 'admin.finance.product-investments', 'label' => 'Product Investments', 'can' => 'finance_investments.view'],
                                ['route' => 'admin.finance.investor-distributions', 'label' => 'Inv. Distributions', 'can' => 'finance_investor_distributions.view'],
                                ['route' => 'admin.finance.investor-withdrawals', 'label' => 'Inv. Withdrawals', 'can' => 'finance_investor_withdrawals.view'],
                            ]
                        ],
                        [
                            'type'  => 'dropdown',
                            'label' => 'Administration & Sec.',
                            'icon'  => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                            'items' => [
                                ['route' => 'admin.settings', 'label' => 'General Settings', 'can' => 'settings.view'],
                                ['route' => 'admin.finance.settings', 'label' => 'Finance Settings', 'can' => 'finance_settings.view'],
                                ['route' => 'admin.staff', 'label' => 'Staff & Roles', 'can' => 'settings.view'], // Fallback perm
                                ['route' => 'admin.roles', 'label' => 'Roles & Permissions', 'can' => 'roles.view'],
                                ['route' => 'admin.fraud-lists', 'label' => 'Fraud Lists', 'can' => 'settings.view'],
                                ['route' => 'admin.login-attempts', 'label' => 'Login Attempts', 'can' => 'settings.view'],
                                ['route' => 'admin.activity-log', 'label' => 'Activity Log', 'can' => 'settings.view'],
                            ]
                        ],
                    ];
                @endphp

                @php
                    $pendingOrdersCount = auth()->user()->can('orders.view')
                        ? \App\Models\Order::where('status', 'pending')->count()
                        : 0;
                @endphp

                @foreach ($navItems as $item)

                    {{-- SINGLE LINK --}}
                    @if ($item['type'] === 'heading')
                    <p class="px-2.5 pt-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400">{{ $item['label'] }}</p>

                    {{-- SINGLE LINK --}}
                    @elseif ($item['type'] === 'link')
                        @if(!isset($item['can']) || auth()->user()->can($item['can']))
                            <a href="{{ route($item['route']) }}"
                               @click="sidebarOpen = false"
                               class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-sm text-sm font-medium transition-colors
                                      {{ request()->routeIs($item['route'])
                                          ? 'bg-primary-50 text-primary-700 font-semibold shadow-[inset_2px_0_0_0_var(--color-primary-600,#4f46e5)]'
                                          : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900' }}">
                                <svg class="w-5 h-5 flex-shrink-0 {{ request()->routeIs($item['route']) ? 'text-primary-600' : 'text-gray-400' }}"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/>
                                </svg>
                                {{ $item['label'] }}

                                @if ($item['route'] === 'admin.chat')
                                    <span class="ml-auto">
                                        @livewire('admin.chat-unread-badge')
                                    </span>
                                @endif

                                @if ($item['route'] === 'admin.orders' && $pendingOrdersCount > 0)
                                    <span class="ml-auto inline-flex min-w-[1.25rem] items-center justify-center rounded-sm bg-primary-600 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">
                                        {{ $pendingOrdersCount > 99 ? '99+' : $pendingOrdersCount }}
                                    </span>
                                @endif
                            </a>
                        @endif

                    {{-- DROPDOWN --}}
                    @elseif ($item['type'] === 'dropdown')
                        @php
                            $visibleItems = collect($item['items'])->filter(fn($i) => !isset($i['can']) || auth()->user()->can($i['can']));
                            $isActiveGroup = collect($item['items'])->contains(fn($i) => request()->routeIs($i['route'] . '*'));
                        @endphp

                        @if ($visibleItems->isNotEmpty())
                            <div x-data="{ open: {{ $isActiveGroup ? 'true' : 'false' }} }">
                                <button @click="open = !open"
                                        class="w-full flex items-center justify-between text-left px-2.5 py-1.5 rounded-sm text-sm font-medium transition-colors
                                               {{ $isActiveGroup ? 'text-primary-700 font-semibold bg-gray-50' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900' }}">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <svg class="w-5 h-5 flex-shrink-0 {{ $isActiveGroup ? 'text-primary-600' : 'text-gray-400' }}"
                                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/>
                                        </svg>
                                        {{ $item['label'] }}
                                    </div>
                                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-200"
                                         :class="open ? 'rotate-90' : ''"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </button>

                                <div x-show="open"
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="transform opacity-0 scale-95"
                                     x-transition:enter-end="transform opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="transform opacity-100 scale-100"
                                     x-transition:leave-end="transform opacity-0 scale-95"
                                     class="mt-0.5 mb-1 ml-5 space-y-0.5 border-l border-gray-200 pl-2.5"
                                     style="display: none;">
                                    @foreach ($visibleItems as $subItem)
                                        <a href="{{ route($subItem['route']) }}"
                                           @click="sidebarOpen = false"
                                           class="block px-2.5 py-1 rounded-sm text-sm font-medium transition-colors
                                                  {{ request()->routeIs($subItem['route'])
                                                      ? 'text-primary-700 bg-primary-50 font-semibold'
                                                      : 'text-gray-500 hover:text-gray-900 hover:bg-gray-100' }}">
                                            {{ $subItem['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif

                @endforeach
            </nav>

            {{-- Admin Profile at bottom --}}
            <div class="px-3 py-2.5 border-t border-gray-200">
                <a href="{{ route('profile.edit') }}"
                   @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl p-1.5 -m-1.5 transition hover:bg-gray-50">
                    <div class="w-8 h-8 rounded-sm bg-primary-100 flex items-center justify-center flex-shrink-0 text-primary-700 text-xs font-bold">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-900 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-gray-400 truncate">{{ auth()->user()->email }}</p>
                    </div>
                </a>
            </div>
        </aside>

        {{-- Main --}}
        <div class="flex-1 flex flex-col overflow-hidden min-w-0">

            {{-- Topbar --}}
            <header class="bg-white border-b border-gray-200 px-3 lg:px-4 h-12 flex items-center gap-3 flex-shrink-0">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl text-gray-500 hover:bg-gray-100 hover:text-primary-600 transition flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                {{-- Global Search --}}
                <div class="flex-1">
                    @livewire('admin.global-search')
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">

                    {{-- Visit public store --}}
                    <a href="{{ route('home') }}" target="_blank" rel="noopener"
                       title="View store"
                       class="flex items-center gap-1.5 text-sm text-gray-600 hover:text-primary-700 bg-gray-50 hover:bg-primary-50 px-2.5 py-1.5 rounded-sm transition font-medium">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span class="hidden sm:inline">Home</span>
                    </a>

                    {{-- Notifications --}}
                    @livewire('admin.notification-bell')

                    {{-- Logout --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center gap-1.5 text-sm text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 px-2.5 py-1.5 rounded-sm transition font-medium">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span class="hidden sm:inline">Logout</span>
                        </button>
                    </form>
                </div>
            </header>

            {{-- Page --}}
            <main class="flex-1 overflow-y-auto p-3 lg:p-4 bg-gray-50">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
    @include('admin.partials.web-push')
    @stack('scripts')
</body>
</html>
