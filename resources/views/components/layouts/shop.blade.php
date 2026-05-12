<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- SEO Meta Tags --}}
    <title>{{ $title ?? 'ShopBD - Your Trusted Online Medical Store' }}</title>
    <meta name="description" content="{{ $description ?? 'ShopBD is your trusted online store for daily care, medicines, healthcare products, and medical equipment in Bangladesh.' }}">
    <meta name="keywords" content="pharmacy, medical equipment, daily care, online store bangladesh, healthcare, medicine">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <link rel="canonical" href="{{ url()->current() }}" />

    {{-- Open Graph / Facebook --}}
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $title ?? 'ShopBD - Online Medical Store' }}">
    <meta property="og:description" content="{{ $description ?? 'Shop top-quality medical supplies and daily care products online.' }}">
    <meta property="og:image" content="{{ asset('images/og-image.jpg') }}"> {{-- Add a real default image path later --}}

    {{-- Twitter --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ url()->current() }}">
    <meta name="twitter:title" content="{{ $title ?? 'ShopBD - Online Medical Store' }}">
    <meta name="twitter:description" content="{{ $description ?? 'Shop top-quality medical supplies and daily care products online.' }}">
    <meta name="twitter:image" content="{{ asset('images/twitter-image.jpg') }}">

    {{-- Inter Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    {{-- Dynamic Theme Variables --}}
    @php
        $theme = \App\Models\Setting::get('store_theme', 'indigo');
    @endphp
    <style>
        :root {
            /* Fallback/Default Indigo */
            --color-primary-50: #EEF2FF;
            --color-primary-100: #E0E7FF;
            --color-primary-500: #6366F1;
            --color-primary-600: #4F46E5;
            --color-primary-700: #4338CA;
            --color-primary-800: #3730A3;
        }

        @if($theme === 'blue')
            :root {
                --color-primary-50: #EFF6FF;
                --color-primary-100: #DBEAFE;
                --color-primary-500: #3B82F6;
                --color-primary-600: #2563EB;
                --color-primary-700: #1D4ED8;
                --color-primary-800: #1E40AF;
            }
        @elseif($theme === 'orange')
            :root {
                --color-primary-50: #FFF7ED;
                --color-primary-100: #FFEDD5;
                --color-primary-500: #F97316;
                --color-primary-600: #EA580C;
                --color-primary-700: #C2410C;
                --color-primary-800: #9A3412;
            }
        @elseif($theme === 'green')
            :root {
                --color-primary-50: #ECFDF5;
                --color-primary-100: #D1FAE5;
                --color-primary-500: #10B981;
                --color-primary-600: #059669;
                --color-primary-700: #047857;
                --color-primary-800: #065F46;
            }
        @elseif($theme === 'red')
            :root {
                --color-primary-50: #FFF1F2;
                --color-primary-100: #FFE4E6;
                --color-primary-500: #F43F5E;
                --color-primary-600: #E11D48;
                --color-primary-700: #BE123C;
                --color-primary-800: #9F1239;
            }
        @endif
        /* Force Inter font everywhere */
        body {
            font-family: 'Inter', sans-serif;
        }
        /* Custom scrollbar for sidebar */
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 4px; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 antialiased pb-16 lg:pb-0" x-data="{ sidebarOpen: false, mobileSearchOpen: false, scrolled: false }"
      @scroll.window="scrolled = (window.pageYOffset > 150) ? true : (window.pageYOffset < 50 ? false : scrolled)">

    {{-- Top Bar Utility --}}
    <div class="bg-gray-100 text-gray-600 text-[11px] font-medium py-1.5 border-b border-gray-200 hidden sm:block">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <div class="flex gap-4">
                <span>📞 01795228222</span>
                <span>✉️ support@shopbd.com</span>
            </div>
            <span>Free shipping on orders over ৳999</span>
        </div>
    </div>

    {{-- Main Header --}}
    <header class="bg-white border-b border-gray-200 sticky top-0 z-40 shadow-sm">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-4 lg:gap-8" :class="scrolled ? 'h-16' : 'h-20'">

                {{-- Mobile Hamburger --}}
                <button @click="sidebarOpen = true" class="lg:hidden p-2 -ml-2 text-gray-600 hover:text-primary-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>

                {{-- Logo Placeholder --}}
                <a href="{{ route('home') }}" class="flex-shrink-0 flex items-center gap-2">
                    <span class="font-bold text-primary-600 italic tracking-tight" :class="scrolled ? 'text-2xl' : 'text-3xl'">ShopBD</span>
                </a>

                {{-- Desktop Search Bar (Hidden on scroll) --}}
                {{-- Desktop Search Bar (Hidden on scroll) --}}
                <div class="hidden lg:flex flex-1 max-w-3xl"
                    x-show="!scrolled"
                    style="display: none;">

                    <div class="flex w-full rounded-md border border-gray-300 overflow-hidden focus-within:ring-1 focus-within:ring-primary-600 focus-within:border-primary-600">
                        <input type="text" placeholder="I am shopping for..."
                               class="w-full px-4 py-2.5 text-sm outline-none text-gray-700 placeholder-gray-400"
                               @keydown.enter="window.location.href = '/shop?q=' + $event.target.value">
                        <button class="bg-primary-600 text-white px-6 py-2.5 hover:bg-primary-700 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Navigation Links (Shown in top bar ONLY on scroll) --}}
                <nav class="hidden lg:flex items-center gap-6"
                    x-show="scrolled"
                    style="display: none;">

                    <a href="{{ route('home') }}" class="text-[14px] font-semibold transition {{ request()->routeIs('home') ? 'text-primary-600' : 'text-gray-600 hover:text-primary-600' }}">Home</a>
                    <a href="#" class="text-[14px] font-bold text-orange-500 hover:opacity-80 transition">Flash Sale</a>
                    <a href="{{ route('shop') }}" class="text-[14px] font-semibold transition {{ request()->routeIs('shop') ? 'text-primary-600' : 'text-gray-600 hover:text-primary-600' }}">Shop</a>
                    <button @click="sidebarOpen = true" class="text-[14px] font-semibold text-gray-600 hover:text-primary-600 transition flex items-center gap-1">
                        All Categories <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                </nav>

                {{-- Right Actions --}}
                <div class="flex items-center gap-3 lg:gap-5 shrink-0 ml-auto">

                    {{-- Search Icon (Shown on mobile OR on desktop when scrolled) --}}
                    <button @click="mobileSearchOpen = !mobileSearchOpen" class="p-2 text-gray-600 hover:text-primary-600" :class="{ 'lg:hidden': !scrolled }">
                        <svg class="w-5 h-5 lg:w-6 lg:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </button>

                    {{-- Auth Links (Desktop) --}}
                    <div class="hidden lg:flex items-center gap-1.5 text-sm text-gray-600">
                        @auth
                            @if (auth()->user()->is_admin)
                                <a href="{{ route('admin.dashboard') }}" class="hover:text-primary-600 font-medium transition">Dashboard</a>
                            @else
                                <a href="{{ route('customer.dashboard') }}" class="hover:text-primary-600 font-medium transition">Dashboard</a>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="hover:text-primary-600 font-medium transition">Login</a>
                            <span class="text-gray-300">|</span>
                            <a href="{{ route('register') }}" class="hover:text-primary-600 font-medium transition">Registration</a>
                        @endauth
                    </div>

                    {{-- Cart Button (Relative positioned for absolute badge) --}}
                    <div class="relative inline-block">
                        <a href="{{ route('cart') }}" class="flex items-center gap-2 bg-primary-600 text-white px-3 lg:px-4 py-2 lg:py-2.5 rounded-md hover:bg-primary-700 transition group">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                            <span class="font-medium text-sm hidden sm:block">Cart</span>

                            {{-- Count shown as text ONLY on desktop when scrolled --}}
                            <span class="font-medium text-sm hidden sm:block" x-show="scrolled" x-cloak style="display: none;">
                                (@livewire('shop.cart-count'))
                            </span>
                        </a>

                        {{-- Red Notification Badge --}}
                        {{-- Shows everywhere initially. On scroll, it gets 'sm:hidden' (hides on desktop, stays on mobile) --}}
                        <div :class="{ 'sm:hidden': scrolled }" class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center border border-white px-1 shadow-sm">
                            @livewire('shop.cart-count')
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mobile Search Dropdown (Also used for desktop when scrolled) --}}
            <div x-show="mobileSearchOpen" class="pb-4">
                <div class="flex w-full rounded-md border border-gray-300 overflow-hidden focus-within:ring-1 focus-within:ring-primary-600 focus-within:border-primary-600">
                    <input type="text" placeholder="I am shopping for..."
                           class="w-full px-4 py-2 text-sm outline-none"
                           @keydown.enter="window.location.href = '/shop?q=' + $event.target.value">
                    <button class="bg-primary-600 text-white px-5 py-2 hover:bg-primary-700 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Desktop Secondary Menu Bar (Hidden on scroll) --}}
        <div class="hidden lg:block border-t border-gray-100 bg-white" x-show="!scrolled">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
                <nav class="flex items-center gap-8 h-[46px]">
                    <button @click="sidebarOpen = true" class="flex items-center gap-2 text-[14px] font-bold text-gray-800 hover:text-primary-600 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        All Categories
                    </button>

                    <div class="h-4 w-px bg-gray-300"></div>

                    <a href="{{ route('home') }}" class="text-[14px] font-semibold transition {{ request()->routeIs('home') ? 'text-primary-600' : 'text-gray-600 hover:text-primary-600' }}">Home</a>
                    <a href="#" class="text-[14px] font-bold text-orange-500 hover:opacity-80 transition">Flash Sale</a>
                    <a href="{{ route('shop') }}" class="text-[14px] font-semibold transition {{ request()->routeIs('shop') ? 'text-primary-600' : 'text-gray-600 hover:text-primary-600' }}">All Categories</a>
                    <a href="#" class="text-[14px] font-semibold text-gray-600 hover:text-primary-600 transition">Services</a>
                    <a href="#" class="text-[14px] font-semibold text-gray-600 hover:text-primary-600 transition">Upload Prescription</a>
                    <a href="{{ route('orders.track') }}" class="text-[14px] font-semibold text-gray-600 hover:text-primary-600 transition">Track Order</a>
                    <a href="#" class="text-[14px] font-semibold text-gray-600 hover:text-primary-600 transition">Blog</a>
                </nav>
            </div>
        </div>
    </header>

    {{-- Dynamic Slide-out Sidebar (Desktop & Mobile) --}}
    <div x-show="sidebarOpen" style="display: none;">
        {{-- Backdrop --}}
        <div x-show="sidebarOpen"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-black/50 z-50 backdrop-blur-sm"
             @click="sidebarOpen = false"></div>

        {{-- Sidebar Panel --}}
        <div x-show="sidebarOpen"
             x-transition:enter="transition ease-in-out duration-300 transform"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in-out duration-300 transform"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full"
             class="fixed inset-y-0 left-0 w-[300px] bg-white z-50 flex flex-col shadow-2xl">

            {{-- Sidebar Header --}}
            <div class="bg-primary-600 px-5 py-4 flex items-center justify-between text-white shrink-0">
                <span class="text-2xl font-bold italic tracking-tight">ShopBD</span>
                <button @click="sidebarOpen = false" class="p-1.5 hover:bg-white/20 rounded-lg transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto sidebar-scroll pb-6">
                {{-- Auth Buttons --}}
                <div class="p-5 grid grid-cols-2 gap-3 border-b border-gray-100">
                    <a href="{{ route('login') }}" class="bg-primary-600 text-white text-center py-2.5 rounded-md font-semibold text-sm hover:bg-primary-700 shadow-sm transition">Login</a>
                    <a href="{{ route('register') }}" class="bg-white border border-primary-600 text-primary-600 text-center py-2.5 rounded-md font-semibold text-sm hover:bg-primary-50 transition">Register</a>
                </div>

                {{-- Quick Links --}}
                <ul class="py-2 border-b border-gray-100">
                    <li><a href="{{ route('home') }}" class="flex items-center gap-3 px-5 py-3 text-gray-600 hover:bg-gray-50 transition text-sm font-medium"><span class="text-gray-400 w-5 flex justify-center">🏠</span> Home</a></li>
                    <li><a href="#" class="flex items-center gap-3 px-5 py-3 text-orange-500 hover:bg-orange-50 transition text-sm font-bold"><span class="w-5 flex justify-center">⚡</span> Flash Sale</a></li>
                    <li><a href="#" class="flex items-center gap-3 px-5 py-3 text-gray-600 hover:bg-gray-50 transition text-sm font-medium"><span class="text-gray-400 w-5 flex justify-center">🔬</span> Services</a></li>
                    <li><a href="#" class="flex items-center gap-3 px-5 py-3 text-gray-600 hover:bg-gray-50 transition text-sm font-medium"><span class="text-gray-400 w-5 flex justify-center">☁️</span> Upload Prescription</a></li>
                </ul>

                {{-- Categories --}}
                <div class="py-5">
                    <p class="px-5 text-[11px] font-bold text-gray-400 mb-3 uppercase tracking-widest">Categories</p>
                    <ul class="space-y-0.5">
                        @foreach(\App\Models\Category::whereNull('parent_id')->where('is_active', true)->get() as $cat)
                        <li>
                            <a href="{{ route('category', $cat->slug) }}" class="flex items-center justify-between px-5 py-2.5 text-gray-600 hover:bg-gray-50 hover:text-primary-600 transition text-[14px] font-medium group">
                                <div class="flex items-center gap-3">
                                    <span class="text-gray-400 group-hover:text-primary-600 w-5 flex justify-center transition">💊</span>
                                    {{ $cat->name }}
                                </div>
                                <svg class="w-4 h-4 text-gray-300 group-hover:text-primary-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Sidebar Footer --}}
            <div class="p-5 border-t border-gray-200 bg-gray-50 shrink-0">
                <p class="text-sm font-medium text-gray-700 mb-1">Phone: <span class="font-normal text-gray-600">01795228222</span></p>
                <p class="text-sm font-medium text-gray-700">Email: <span class="font-normal text-gray-600">support@shopbd.com</span></p>
            </div>
        </div>
    </div>

{{-- Dynamic & Session Cart Toast Notification --}}
    <div x-data="{
            show: {{ session()->has('cart_success') ? 'true' : 'false' }},
            message: '{{ session('cart_success') ?? 'Item added to your cart!' }}'
         }"
         @cart-updated.window="show = true; message = 'Item added to your cart!'; setTimeout(() => show = false, 3000)"
         x-init="if(show) setTimeout(() => show = false, 3000)"
         x-show="show"
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="translate-x-full opacity-0"
         x-transition:enter-end="translate-x-0 opacity-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="translate-x-0 opacity-100"
         x-transition:leave-end="translate-x-full opacity-0"
         class="fixed top-24 right-4 sm:right-6 z-[100] bg-primary-600 text-white text-sm font-bold px-5 py-4 rounded-xl shadow-2xl flex items-center gap-3 border border-primary-500"
         style="display: none;">

        <div class="bg-white/20 rounded-full p-1.5 shrink-0">
            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <span x-text="message"></span>
    </div>

    {{-- Page Content --}}
    <main class="min-h-screen">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="bg-gray-900 text-gray-400 mt-16 font-sans rounded-t-[40px] relative">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-6">

            {{-- Main 5-Column Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 lg:gap-6 mb-12">

                {{-- Column 1: Brand & About --}}
                <div class="lg:col-span-1">
                    <a href="{{ route('home') }}" class="inline-block mb-4 group">
                        <span class="text-white font-bold text-3xl italic tracking-tight group-hover:text-primary-500 transition-colors">ShopBD</span>
                    </a>
                    <p class="text-sm leading-relaxed mb-6 pe-4">
                        ShopBD provides a premium online shopping experience. We offer a wide range of quality products with fast delivery across Bangladesh. Trusted e-commerce at your doorstep.
                    </p>
                    {{-- Social Icons --}}
                    <div class="flex gap-3">
                        <a href="#" class="w-8 h-8 rounded-full bg-gray-800 flex items-center justify-center text-white hover:bg-primary-600 hover:shadow-lg hover:shadow-primary-900/50 transition-all transform hover:-translate-y-1">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.469h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.469h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                        <a href="#" class="w-8 h-8 rounded-full bg-gray-800 flex items-center justify-center text-white hover:bg-primary-600 hover:shadow-lg hover:shadow-primary-900/50 transition-all transform hover:-translate-y-1">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                        </a>
                        <a href="#" class="w-8 h-8 rounded-full bg-gray-800 flex items-center justify-center text-white hover:bg-primary-600 hover:shadow-lg hover:shadow-primary-900/50 transition-all transform hover:-translate-y-1">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                        </a>
                    </div>
                </div>

                {{-- Column 2: Quick Links --}}
                <div>
                    <h4 class="text-white font-bold mb-5 text-sm tracking-wider uppercase">Quick Links</h4>
                    <ul class="space-y-3 text-sm">
                        <li><a href="{{ route('shop') }}" class="hover:text-primary-500 transition-colors">All Products</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">Campaigns</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">Blog</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">Gallery</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">Track Order</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">About Us</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">Contact Us</a></li>
                    </ul>
                </div>

                {{-- Column 3: My Account --}}
                <div>
                    <h4 class="text-white font-bold mb-5 text-sm tracking-wider uppercase">My Account</h4>
                    <ul class="space-y-3 text-sm">
                        <li><a href="#" class="hover:text-primary-500 transition-colors">My Account</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">My Orders</a></li>
                        <li><a href="{{ route('cart') }}" class="hover:text-primary-500 transition-colors">Shopping Cart</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-primary-500 transition-colors">Login</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-primary-500 transition-colors">Register</a></li>
                    </ul>
                </div>

                {{-- Column 4: Pages --}}
                <div>
                    <h4 class="text-white font-bold mb-5 text-sm tracking-wider uppercase">Pages</h4>
                    <ul class="space-y-3 text-sm">
                        <li><a href="#" class="hover:text-primary-500 transition-colors">About Us</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">ShopBD Official</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">Privacy Policy</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">Return & Refund Policy</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">Shipping Policy</a></li>
                        <li><a href="#" class="hover:text-primary-500 transition-colors">Terms & Conditions</a></li>
                    </ul>
                </div>

                {{-- Column 5: Contact Info --}}
                <div>
                    <h4 class="text-white font-bold mb-5 text-sm tracking-wider uppercase">Contact Info</h4>
                    <ul class="space-y-4 text-sm">
                        <li class="flex items-start gap-3 group">
                            <svg class="w-5 h-5 text-gray-500 group-hover:text-primary-500 transition-colors shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span class="group-hover:text-white transition-colors">123 E-commerce Avenue, Commercial Area, Dhaka 1212, Bangladesh</span>
                        </li>
                        <li class="flex items-center gap-3 group">
                            <svg class="w-5 h-5 text-gray-500 group-hover:text-primary-500 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span class="group-hover:text-white transition-colors">01795228222</span>
                        </li>
                        <li class="flex items-center gap-3 group">
                            <svg class="w-5 h-5 text-gray-500 group-hover:text-primary-500 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span class="group-hover:text-white transition-colors">support@shopbd.com</span>
                        </li>
                        <li class="flex items-center gap-3 group">
                            <svg class="w-5 h-5 text-gray-500 group-hover:text-primary-500 transition-colors shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                            <span class="group-hover:text-white transition-colors">01795228222</span>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Payment Gateways Row (Official Logos) --}}
            <div class="border-t border-gray-800 pt-8 pb-4">
                @php
                    $paymentMethods = [
                        ['name' => 'bKash', 'image' => 'https://scripts.pay.bka.sh/logo/bkash_logo.svg'],
                        ['name' => 'Nagad', 'image' => 'https://download.logo.wine/logo/nagad/nagad-logo.png'],
                        ['name' => 'Rocket', 'image' => 'https://seeklogo.com/images/D/dutch-bangla-rocket-logo-B4D104E752-seeklogo.com.png'],
                        ['name' => 'Upay', 'image' => 'https://seeklogo.com/images/U/upay-logo-1C380BEF6E-seeklogo.com.png'],
                        ['name' => 'VISA', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/5/5e/Visa_Inc._logo.svg'],
                        ['name' => 'MasterCard', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg'],
                        ['name' => 'Amex', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/f/fa/American_Express_logo_%282018%29.svg'],
                        ['name' => 'DBBL', 'image' => 'https://seeklogo.com/images/D/dutch-bangla-bank-logo-8A1C504DF2-seeklogo.com.png'],
                    ];
                @endphp
                <div class="flex flex-wrap justify-center items-center gap-3">
                    @foreach($paymentMethods as $payment)
                        <div class="bg-white px-3 py-2 rounded-lg flex items-center justify-center border border-gray-700 min-w-[60px] h-10 hover:border-primary-500 transition-colors">
                            <img src="{{ $payment['image'] }}" alt="{{ $payment['name'] }} Logo" class="h-full w-auto object-contain max-h-6 grayscale hover:grayscale-0 transition-all duration-300" onerror="this.outerHTML='<span class=\'text-gray-800 text-[10px] font-bold\'>{{ $payment['name'] }}</span>'">
                        </div>
                    @endforeach
                </div>
                <p class="text-center text-xs text-gray-600 mt-4 uppercase tracking-widest font-bold">100% Secure Checkout</p>
            </div>

            {{-- Bottom Copyright Row --}}
            <div class="border-t border-gray-800 mt-6 pt-6 flex flex-col md:flex-row justify-between items-center gap-4 text-sm text-gray-500">
                <p>&copy; {{ date('Y') }} ShopBD. All Rights Reserved.</p>
                <p>Developed by <a href="https://jisan.openwindowbd.com" class="text-white hover:text-primary-500 font-semibold transition-colors inline-flex items-center gap-1">Jisan Sheikh ↗</a></p>
            </div>
        </div>

        {{-- Scroll to top button --}}
        <button @click="window.scrollTo({top: 0, behavior: 'smooth'})"
                class="absolute bottom-6 right-6 w-12 h-12 bg-primary-600 hover:bg-primary-700 text-white rounded-full flex items-center justify-center transition-all transform hover:-translate-y-1 shadow-lg shadow-primary-900/30">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
        </button>
    </footer>
    {{-- Mobile Bottom Sticky Menu --}}
    <nav class="lg:hidden fixed bottom-0 left-0 w-full bg-primary-500 text-white z-50 shadow-[0_-4px_10px_rgba(0,0,0,0.1)]">
        <div class="flex justify-between items-center px-2 py-1">

            {{-- Home --}}
            <a href="{{ route('home') }}" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span class="text-[10px] mt-1 font-semibold tracking-wide">HOME</span>
            </a>

            {{-- Menu (Triggers Alpine Sidebar) --}}
            <button @click="sidebarOpen = true" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                <span class="text-[10px] mt-1 font-semibold tracking-wide">MENU</span>
            </button>

            {{-- Cart --}}
            <a href="{{ route('cart') }}" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition relative">
                <div class="relative">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    {{-- Dark Badge to contrast against primary background --}}
                    <div class="absolute -top-1.5 -right-2.5 bg-gray-900 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center border border-primary-500 px-1">
                        @livewire('shop.cart-count')
                    </div>
                </div>
                <span class="text-[10px] mt-1 font-semibold tracking-wide">CART</span>
            </a>

            {{-- Search (Triggers Alpine Search Dropdown & scrolls up) --}}
            <button @click="mobileSearchOpen = !mobileSearchOpen; window.scrollTo({top: 0, behavior: 'smooth'})" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span class="text-[10px] mt-1 font-semibold tracking-wide">SEARCH</span>
            </button>

            {{-- Account --}}
            @auth
                <a href="{{ auth()->user()->is_admin ? route('admin.dashboard') : route('customer.dashboard') }}" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span class="text-[10px] mt-1 font-semibold tracking-wide">ACCOUNT</span>
                </a>
            @else
                <a href="{{ route('login') }}" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span class="text-[10px] mt-1 font-semibold tracking-wide">ACCOUNT</span>
                </a>
            @endauth

        </div>
    </nav>

    @livewireScripts
</body>
</html>
