<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-gray-50 font-sans antialiased" x-data="{ mobileMenu: false, searchOpen: false }">

    {{-- Top Bar --}}
    <div class="bg-gray-900 text-gray-300 text-xs py-2 px-4 text-center hidden sm:block">
        Free shipping on orders over ৳999 &nbsp;|&nbsp; Call: +880-1700-000000
    </div>

    {{-- Navbar --}}
    <nav class="bg-white shadow-sm sticky top-0 z-40 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">

                {{-- Logo --}}
                <a href="{{ route('home') }}" class="flex items-center gap-2 flex-shrink-0">
                    <div class="w-8 h-8 bg-indigo-600 rounded-lg flex items-center justify-center">
                        <span class="text-white font-bold text-sm">S</span>
                    </div>
                    <span class="text-xl font-bold text-gray-900">ShopBD</span>
                </a>

                {{-- Desktop Nav --}}
                <div class="hidden md:flex items-center gap-6">
                    <a href="{{ route('home') }}"
                       class="text-sm font-medium {{ request()->routeIs('home') ? 'text-indigo-600' : 'text-gray-600 hover:text-indigo-600' }} transition">
                        Home
                    </a>
                    <a href="{{ route('shop') }}"
                       class="text-sm font-medium {{ request()->routeIs('shop') ? 'text-indigo-600' : 'text-gray-600 hover:text-indigo-600' }} transition">
                        Shop
                    </a>
                    @foreach(\App\Models\Category::whereNull('parent_id')->where('is_active', true)->take(4)->get() as $cat)
                        <a href="{{ route('category', $cat->slug) }}"
                           class="text-sm font-medium text-gray-600 hover:text-indigo-600 transition">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>

                {{-- Right Actions --}}
                <div class="flex items-center gap-2">

                    {{-- Search toggle --}}
                    <button @click="searchOpen = !searchOpen"
                            class="p-2 rounded-xl text-gray-500 hover:bg-gray-100 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>

                    {{-- Cart --}}
                    <a href="{{ route('cart') }}" class="relative p-2 rounded-xl text-gray-500 hover:bg-gray-100 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        @livewire('shop.cart-count')
                    </a>

                    {{-- Auth --}}
                    @auth
                        <a href="{{ route('admin.dashboard') }}"
                           class="hidden sm:flex items-center gap-1.5 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-2 rounded-xl transition">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="hidden sm:flex text-sm font-medium text-gray-600 hover:text-indigo-600 transition">
                            Login
                        </a>
                    @endauth

                    {{-- Mobile menu toggle --}}
                    <button @click="mobileMenu = !mobileMenu"
                            class="md:hidden p-2 rounded-xl text-gray-500 hover:bg-gray-100 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Search Bar --}}
        <div x-show="searchOpen" x-transition class="border-t border-gray-100 bg-white px-4 py-3">
            <div class="max-w-2xl mx-auto relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" placeholder="Search products..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       @keydown.enter="window.location.href = '/shop?q=' + $event.target.value">
            </div>
        </div>

        {{-- Mobile Menu --}}
        <div x-show="mobileMenu" x-transition class="md:hidden border-t border-gray-100 bg-white px-4 py-3 space-y-1">
            <a href="{{ route('home') }}" class="block py-2 text-sm font-medium text-gray-700 hover:text-indigo-600">Home</a>
            <a href="{{ route('shop') }}" class="block py-2 text-sm font-medium text-gray-700 hover:text-indigo-600">Shop</a>
            @foreach(\App\Models\Category::whereNull('parent_id')->where('is_active', true)->take(6)->get() as $cat)
                <a href="{{ route('category', $cat->slug) }}" class="block py-2 text-sm font-medium text-gray-700 hover:text-indigo-600">
                    {{ $cat->name }}
                </a>
            @endforeach
            <div class="pt-2 border-t border-gray-100">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="block py-2 text-sm font-medium text-indigo-600">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="block py-2 text-sm font-medium text-indigo-600">Login</a>
                    <a href="{{ route('register') }}" class="block py-2 text-sm font-medium text-gray-700">Register</a>
                @endauth
            </div>
        </div>
    </nav>

    {{-- Flash Toast --}}
    @if (session('cart_success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             x-transition
             class="fixed top-20 right-4 z-50 bg-green-600 text-white text-sm font-medium px-4 py-3 rounded-xl shadow-lg flex items-center gap-2">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('cart_success') }}
        </div>
    @endif

    {{-- Page Content --}}
    <main>
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="bg-gray-900 text-gray-400 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <div class="w-8 h-8 bg-indigo-500 rounded-lg flex items-center justify-center">
                            <span class="text-white font-bold text-sm">S</span>
                        </div>
                        <span class="text-white font-bold text-lg">ShopBD</span>
                    </div>
                    <p class="text-sm leading-relaxed">Your trusted online store in Bangladesh. Quality products, fast delivery.</p>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('home') }}" class="hover:text-white transition">Home</a></li>
                        <li><a href="{{ route('shop') }}" class="hover:text-white transition">Shop</a></li>
                        <li><a href="{{ route('cart') }}" class="hover:text-white transition">Cart</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-4">Categories</h4>
                    <ul class="space-y-2 text-sm">
                        @foreach(\App\Models\Category::whereNull('parent_id')->where('is_active', true)->take(5)->get() as $cat)
                            <li><a href="{{ route('category', $cat->slug) }}" class="hover:text-white transition">{{ $cat->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-4">Contact</h4>
                    <ul class="space-y-2 text-sm">
                        <li>📞 +880-1700-000000</li>
                        <li>📧 info@shopbd.com</li>
                        <li>📍 Dhaka, Bangladesh</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-10 pt-6 text-center text-xs">
                &copy; {{ date('Y') }} ShopBD. All rights reserved.
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
