<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Admin Panel' }}</title>

    {{-- Inter Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Favicon --}}
    @php $favicon = \App\Models\Setting::get('store_favicon'); @endphp
    @if($favicon)
        <link rel="icon" type="image/png" href="{{ Storage::url($favicon) }}">
        <link rel="shortcut icon" href="{{ Storage::url($favicon) }}">
    @else
        <link rel="icon" href="/favicon.ico">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #E5E7EB; border-radius: 10px; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: #D1D5DB; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 antialiased" x-data="{ sidebarOpen: false }">

    <div class="absolute inset-0 bg-black/30 z-20 lg:hidden"
         x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" style="display: none;"></div>

    <div class="flex h-screen overflow-hidden">

        {{-- Sidebar (light theme) --}}
        <aside class="fixed lg:static inset-y-0 left-0 z-30 w-64 bg-white text-gray-700 flex flex-col
                      border-r border-gray-100 shadow-sm lg:shadow-none
                      transform transition-transform duration-200 lg:translate-x-0"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-primary-600 rounded-lg flex items-center justify-center">
                        <span class="text-white text-sm font-bold">S</span>
                    </div>
                    <span class="text-lg font-bold tracking-tight text-gray-900">ShopAdmin</span>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden text-gray-400 hover:text-gray-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

                        <nav class="flex-1 px-4 py-5 overflow-y-auto sidebar-scroll">
                @php
                    $navSections = [
                        'Overview' => [
                            ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                            ['route' => 'admin.analytics', 'label' => 'Analytics', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                        ],
                        'Sales' => [
                            ['route' => 'admin.orders', 'label' => 'Orders', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                            ['route' => 'admin.customers', 'label' => 'Customers', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                            ['route' => 'admin.coupons', 'label' => 'Coupons', 'icon' => 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z'],
                            ['route' => 'admin.shipping-zones', 'label' => 'Shipping Zones', 'icon' => 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z'],
                        ],
                        'Catalog' => [
                            ['route' => 'admin.products', 'label' => 'Products', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                            ['route' => 'admin.products.create', 'label' => 'Add Product', 'icon' => 'M12 4v16m8-8H4'],
                            ['route' => 'admin.categories', 'label' => 'Categories', 'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
                            ['route' => 'admin.faq-library', 'label' => 'FAQ Library', 'icon' => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                            ['route' => 'admin.reviews', 'label' => 'Product Reviews', 'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.364 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.175 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.364-1.118L2.98 9.41c-.783-.57-.38-1.81.588-1.81h4.915a1 1 0 00.95-.69l1.519-4.674z'],
                        ],
                        'Marketing' => [
                            ['route' => 'admin.banners', 'label' => 'Sliders', 'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
                            ['route' => 'admin.fb-capi-events', 'label' => 'Facebook Events', 'icon' => 'M13.5 4.06c0-1.336-1.616-2.005-2.56-1.06l-4.5 4.5H4.508c-1.141 0-2.318.664-2.66 1.905A9.76 9.76 0 001.5 12c0 .898.121 1.768.35 2.595.341 1.24 1.518 1.905 2.659 1.905h1.93l4.5 4.5c.945.945 2.561.276 2.561-1.06V4.06zM18.584 5.106a.75.75 0 011.06 0c3.808 3.807 3.808 9.98 0 13.788a.75.75 0 11-1.06-1.06 8.25 8.25 0 000-11.668.75.75 0 010-1.06z'],
                        ],
                        'Finance' => [
                            ['route' => 'admin.finance.home', 'label' => 'Finance Overview', 'can' => 'finance_dashboard.view', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                            ['route' => 'admin.finance.expenses', 'label' => 'Expenses', 'can' => 'finance_expenses.view', 'icon' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'],
                            ['route' => 'admin.finance.recurring', 'label' => 'Recurring', 'can' => 'finance_recurring.view', 'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
                            ['route' => 'admin.finance.transfers', 'label' => 'Transfers', 'can' => 'finance_transfers.view', 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                            ['route' => 'admin.finance.campaigns', 'label' => 'Marketing Campaigns', 'can' => 'finance_marketing.view', 'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],
                            ['route' => 'admin.finance.ad-spend', 'label' => 'Ad Spend', 'can' => 'finance_marketing.view', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                            ['route' => 'admin.finance.settlements', 'label' => 'Courier Settlements', 'can' => 'finance_settlements.view', 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
                            ['route' => 'admin.finance.returns', 'label' => 'Returns', 'can' => 'finance_returns.view', 'icon' => 'M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6'],
                            ['route' => 'admin.finance.purchases', 'label' => 'Purchases', 'can' => 'finance_purchases.view', 'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z'],
                            ['route' => 'admin.finance.inventory', 'label' => 'Inventory', 'can' => 'finance_inventory.view', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                            ['route' => 'admin.finance.movements', 'label' => 'Stock Movements', 'can' => 'finance_inventory.view', 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                            ['route' => 'admin.finance.vendors', 'label' => 'Vendors', 'can' => 'finance_vendors.view', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                            ['route' => 'admin.finance.accounts', 'label' => 'Accounts', 'can' => 'finance_accounts.view', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
                            ['route' => 'admin.finance.ledger', 'label' => 'Ledger', 'can' => 'finance_ledger.view', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 8h6m-6 4h6'],
                            ['route' => 'admin.finance.categories', 'label' => 'Expense Categories', 'can' => 'finance_categories.view', 'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
                            ['route' => 'admin.finance.periods', 'label' => 'Periods', 'can' => 'finance_periods.view', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                            ['route' => 'admin.finance.investors', 'label' => 'Investors', 'can' => 'finance_investors.view', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                            ['route' => 'admin.finance.product-investments', 'label' => 'Product Investments', 'can' => 'finance_investments.view', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10'],
                            ['route' => 'admin.finance.investor-distributions', 'label' => 'Investor Distributions', 'can' => 'finance_investor_distributions.view', 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                            ['route' => 'admin.finance.investor-withdrawals', 'label' => 'Investor Withdrawals', 'can' => 'finance_investor_withdrawals.view', 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
                            ['route' => 'admin.finance.owners', 'label' => 'Owners', 'can' => 'finance_owners.view', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                            ['route' => 'admin.finance.profit-rules', 'label' => 'Profit Rules', 'can' => 'finance_profit_rules.view', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                            ['route' => 'admin.finance.distributions', 'label' => 'Distributions', 'can' => 'finance_distributions.view', 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                            ['route' => 'admin.finance.withdrawals', 'label' => 'Withdrawals', 'can' => 'finance_withdrawals.view', 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
                            ['route' => 'admin.finance.reports.business-pl', 'label' => 'Business P&L', 'can' => 'finance_sensitive.view_profit', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                            ['route' => 'admin.finance.reports.product-pl', 'label' => 'Product P&L', 'can' => 'finance_sensitive.view_profit', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                            ['route' => 'admin.finance.settings', 'label' => 'Finance Settings', 'can' => 'finance_settings.view', 'icon' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4'],
                        ],
                        'Security' => [
                            ['route' => 'admin.fraud-lists', 'label' => 'Fraud Lists', 'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
                            ['route' => 'admin.login-attempts', 'label' => 'Login Attempts', 'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
                            ['route' => 'admin.activity-log', 'label' => 'Activity Log', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 8h6m-6 4h6'],
                        ],
                        'Administration' => [
                            ['route' => 'admin.staff', 'label' => 'Staff & Roles', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zM19.5 8.5v3m1.5-1.5h-3'],
                            ['route' => 'admin.roles', 'label' => 'Roles & Permissions', 'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
                            ['route' => 'admin.settings', 'label' => 'Settings', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
                        ],
                    ];
                @endphp

                @foreach ($navSections as $sectionTitle => $items)
                    @php
                        $visibleItems = collect($items)->filter(
                            fn ($i) => ! isset($i['can']) || auth()->user()->can($i['can'])
                        );
                    @endphp
                    @continue($visibleItems->isEmpty())
                    <div class="{{ $loop->first ? '' : 'mt-5' }}">
                        <p class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                            {{ $sectionTitle }}
                        </p>

                        <div class="space-y-0.5">
                            @foreach ($visibleItems as $item)
                                <a href="{{ route($item['route']) }}"
                                   @click="sidebarOpen = false"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all
                                          {{ request()->routeIs($item['route'])
                                              ? 'bg-primary-50 text-primary-700 font-semibold'
                                              : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900' }}">
                                    <svg class="w-5 h-5 flex-shrink-0 {{ request()->routeIs($item['route']) ? 'text-primary-600' : 'text-gray-400' }}"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/>
                                    </svg>
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            {{-- Admin Profile at bottom --}}
            <div class="px-4 py-4 border-t border-gray-100">
                <a href="{{ route('profile.edit') }}"
                   @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl p-1.5 -m-1.5 transition hover:bg-gray-50">
                    <div class="w-9 h-9 rounded-full bg-primary-100 flex items-center justify-center flex-shrink-0 text-primary-700 text-sm font-bold">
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
            <header class="bg-white border-b border-gray-100 px-4 lg:px-6 py-3 flex items-center gap-3 flex-shrink-0">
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

                    {{-- Notifications --}}
                    @livewire('admin.notification-bell')

                    {{-- Logout --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center gap-1.5 text-sm text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-xl transition font-medium">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span class="hidden sm:inline">Logout</span>
                        </button>
                    </form>
                </div>
            </header>

            {{-- Page --}}
            <main class="flex-1 overflow-y-auto p-4 lg:p-6 bg-gray-50">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
