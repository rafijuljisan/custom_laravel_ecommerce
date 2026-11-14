@props(['seo' => [], 'title' => null, 'description' => null])

@php
    $s = fn (string $key, $default = null) => \App\Models\Setting::get($key, $default);

    // Glass option: its own value first, then the same Ocean Caravan option, then the default.
    $g = fn (string $key, $default = '') => (string) (($v = $s('glass_' . $key)) !== null && $v !== ''
        ? $v
        : $s('caravan_' . $key, $default));

    // ── Look (Admin → Settings → Appearance → Glass) ────────────────────
    $style = (string) $s('glass_style', 'dark');
    if (! in_array($style, ['light', 'dark', 'aurora', 'liquid', 'sunset', 'rosegold', 'graphite', 'emerald', 'holo', 'luxe', 'likey'], true)) {
        $style = 'dark';
    }

    // ── Store identity ──────────────────────────────────────────────────
    $storeName    = $s('store_name', 'ShopBD');
    $storeSlogan  = (string) $s('store_slogan', '');
    $storePhone   = (string) $s('store_phone', '');
    $storeEmail   = (string) $s('store_email', '');
    $storeAddress = (string) $s('store_address', '');
    $storeLogo    = $s('store_logo');
    $storeFavicon = $s('store_favicon');
    $whatsapp     = (string) $s('whatsapp', '');
    $freeAbove    = (float) $s('free_shipping_above', 0);

    $fullCheckout = (bool) (int) $s('full_checkout_enabled', '1');

    // ── Header / footer options ─────────────────────────────────────────
    $logoSubtitle = $g('logo_subtitle');
    $topbarText   = $g('topbar_text') ?: ($freeAbove > 0 ? 'Free delivery on orders over ৳ ' . number_format($freeAbove) : '');
    $hotlineHours = $g('hotline_hours');
    $tradeLicense = $g('trade_license');
    $payments     = collect(explode(',', $g('payment_methods', 'bKash,Nagad,Rocket,VISA,COD')))
                        ->map(fn ($m) => trim($m))->filter()->values();

    // Shop name beside the logo image (shared "all themes" settings)
    $nameDesktop     = (bool) (int) $s('caravan_name_show_desktop', '0');
    $nameMobile      = (bool) (int) $s('caravan_name_show_mobile', '0');
    $nameFooter      = (bool) (int) $s('caravan_name_show_footer', '0');
    $nameSizeDesktop = max(12, min(48, (int) $s('caravan_name_size_desktop', 22)));
    $nameSizeMobile  = max(10, min(32, (int) $s('caravan_name_size_mobile', 16)));
    $showHeaderName  = $storeLogo && ($nameDesktop || $nameMobile);
    $showFooterName  = $storeLogo && $nameFooter;

    // Optional photo under the animated background
    $bgPath = $s('glass_bg_image');
    $bgUrl  = $bgPath ? \Illuminate\Support\Facades\Storage::url($bgPath) : null;

    // ── Navigation data ─────────────────────────────────────────────────
    $navCategories = \App\Models\Category::parents()->active()->orderBy('name')->take(12)->get();

    $menuCategories = \App\Models\Category::parents()
        ->active()
        ->onMenu()
        ->ordered()
        ->with('menuChildren')
        ->get();

    $accountUrl = auth()->check()
        ? (auth()->user()->is_admin ? route('admin.dashboard') : route('customer.dashboard'))
        : route('login');


    $socials = array_filter([
        'Facebook'  => $s('facebook'),
        'Instagram' => $s('instagram'),
        'X'         => $s('twitter'),
        'YouTube'   => $s('youtube'),
        'TikTok'    => $s('tiktok'),
    ]);

    $css = fn (string $file) => asset('css/' . $file) . '?v=' . (@filemtime(public_path('css/' . $file)) ?: 1);

@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-gl-style="{{ $style }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    @include('components.layouts.partials.seo-meta')

    <script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js" async></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">

    @if ($storeFavicon)
        <link rel="icon" type="image/png" href="{{ \Illuminate\Support\Facades\Storage::url($storeFavicon) }}">
        <link rel="shortcut icon" href="{{ \Illuminate\Support\Facades\Storage::url($storeFavicon) }}">
    @else
        <link rel="icon" href="/favicon.ico">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet" href="{{ $css('glass.css') }}">
    <link rel="stylesheet" href="{{ $css('glass-components.css') }}">
    <link rel="stylesheet" href="{{ $css('glass-home.css') }}">
    <link rel="stylesheet" href="{{ $css('glass-pages.css') }}">
    <link rel="stylesheet" href="{{ $css('glass-shop.css') }}">
    <link rel="stylesheet" href="{{ $css('glass-product.css') }}">
    @livewireStyles

    <x-analytics />
</head>
<body class="cv gl antialiased" data-theme="glass" data-gl-style="{{ $style }}"
      style="--gl-name-d: {{ $nameSizeDesktop }}px; --gl-name-m: {{ $nameSizeMobile }}px;"
      x-data="{ quickCheckoutOpen: false }"
      x-init="$watch('quickCheckoutOpen', (value) => { if (value && window.Livewire) { Livewire.dispatch('quick-checkout-opened'); } })"
      @buy-now-clicked.window="quickCheckoutOpen = true"
      @quick-order-placed.window="quickCheckoutOpen = false"
      @checkout-initiated.window="
        if (window.trackEvent) {
            window.trackEvent('begin_checkout', {
                value: $event.detail.value,
                currency: $event.detail.currency,
                content_ids: $event.detail.contentIds,
                num_items: $event.detail.numItems
            }, $event.detail.eventId);
        }
      ">

    <a class="gl-skip" href="#gl-main">Skip to content</a>

    {{-- Animated background --}}
    <div class="gl-bg" aria-hidden="true">
        @if ($bgUrl)<div class="gl-bg-img" style="background-image: url('{{ $bgUrl }}')"></div>@endif
        <i class="gl-blob gl-b1"></i><i class="gl-blob gl-b2"></i><i class="gl-blob gl-b3"></i>
    </div>

    {{-- Top bar --}}
    @if ($topbarText !== '' || $storePhone !== '')
        <div class="gl-top">
            <div class="gl-w">
                <span>{{ $topbarText }}</span>
                @if ($storePhone !== '')
                    <span>Hotline: <b><a href="tel:{{ $storePhone }}">{{ $storePhone }}</a></b>@if ($hotlineHours !== '') ({{ $hotlineHours }})@endif</span>
                @endif
            </div>
        </div>
    @endif

    <x-shop.scroller placement="top" />
    {{-- Header --}}
    <header class="gl-header">
        <div class="gl-w">
            <div class="gl-hd gl-glass"
                 x-data="{ searchOpen: false }"
                 @keydown.escape.window="searchOpen = false"
                 @click.outside="searchOpen = false">
                <a class="gl-logo {{ $showHeaderName ? 'has-name' : '' }}" href="{{ route('home') }}">
                    @if ($storeLogo)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($storeLogo) }}" alt="{{ $storeName }}">
                        @if ($showHeaderName)
                            <span class="gl-logo-name {{ $nameDesktop ? '' : 'gl-logo-name--no-desktop' }} {{ $nameMobile ? '' : 'gl-logo-name--no-mobile' }}">{{ $storeName }}</span>
                        @endif
                    @else
                        {{ $storeName }}
                        @if ($logoSubtitle !== '')<small>{{ $logoSubtitle }}</small>@endif
                    @endif
                </a>

                <div class="gl-search" :class="{ 'open': searchOpen }" wire:ignore>
                    @livewire('shop.global-search')
                </div>

                <div class="gl-act">
                    {{-- Mobile only: opens/closes the search bar --}}
                    <button type="button" class="gl-sbtn"
                            @click="searchOpen = !searchOpen; if (searchOpen) $nextTick(() => $root.querySelector('.gl-search input')?.focus())"
                            :aria-expanded="searchOpen ? 'true' : 'false'"
                            aria-label="Search">
                        <svg x-show="!searchOpen" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                        <svg x-show="searchOpen" style="display:none" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                    <a href="{{ $accountUrl }}" aria-label="{{ auth()->check() ? 'My Dashboard' : 'Login' }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7z"/></svg>
                        <span class="gl-lbl">{{ auth()->check() ? 'Account' : 'Login' }}</span>
                    </a>
                    <a href="{{ $fullCheckout ? route('cart') : '#' }}"
                       @unless ($fullCheckout) @click.prevent="quickCheckoutOpen = true" @endunless
                       aria-label="Cart">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.5 11h10L20 7H6.5M9 20a1 1 0 1 0 0 .1M17 20a1 1 0 1 0 0 .1"/></svg>
                        <span class="gl-lbl">Cart</span>
                        <div class="gl-cnt">@livewire('shop.cart-count')</div>
                    </a>
                </div>
            </div>

            <nav class="gl-cats" aria-label="Categories">
                <div class="gl-cats-in">
                    <a href="{{ route('shop') }}">All products</a>
                    @foreach ($menuCategories as $cat)
                        @if ($cat->menuChildren->isNotEmpty())
                            <div class="gl-dd"
                                 x-data="{ open: false }"
                                 @mouseenter="open = true"
                                 @mouseleave="open = false"
                                 @click.outside="open = false"
                                 @keydown.escape="open = false">
                                <a href="{{ route('category', $cat->slug) }}">{{ $cat->name }}</a>
                                <button type="button" class="gl-dd-btn"
                                        @click="open = !open"
                                        :aria-expanded="open ? 'true' : 'false'"
                                        aria-label="Show {{ $cat->name }} subcategories">▾</button>
                                <div class="gl-dd-menu" x-show="open" x-cloak style="display: none;">
                                    <div class="gl-dd-in">
                                        @foreach ($cat->menuChildren as $sub)
                                            <a href="{{ route('category', $sub->slug) }}">{{ $sub->name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <a href="{{ route('category', $cat->slug) }}">{{ $cat->name }}</a>
                        @endif
                    @endforeach
                    <a href="{{ route('flash-sale') }}" class="gl-flash-link">⚡ Flash Sale</a>
                    <a href="{{ route('orders.track') }}">Track order</a>
                    <a href="{{ route('policy.show', 'about-us') }}">About us</a>
                    <a href="{{ route('policy.show', 'shipping-policy') }}">Delivery info</a>
                </div>
            </nav>
        </div>
    </header>

    {{-- Floating quick-checkout button + drawer (existing Livewire components) --}}
    @livewire('shop.quick-checkout-button')

    <div x-show="quickCheckoutOpen" style="display: none;">
        <div x-show="quickCheckoutOpen"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="gl-backdrop"
             @click="quickCheckoutOpen = false"></div>

        <div x-show="quickCheckoutOpen"
             x-transition:enter="transition ease-in-out duration-300 transform"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in-out duration-300 transform"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full"
             class="gl-dr">
            @livewire('shop.quick-checkout')
        </div>
    </div>

    {{-- Add-to-cart toast --}}
    <div x-data="{
            show: @js(session()->has('cart_success')),
            message: @js(session('cart_success') ?? 'Item added to your cart!')
         }"
         @cart-updated.window="
            show = true;
            message = 'Item added to your cart!';
            clearTimeout(window.__glToast);
            window.__glToast = setTimeout(() => show = false, 3000);
            if (window.trackEvent && $event.detail.price) {
                window.trackEvent('add_to_cart', {
                    content_ids: [$event.detail.productId],
                    content_name: $event.detail.name,
                    content_type: 'product',
                    value: $event.detail.price * $event.detail.quantity,
                    currency: $event.detail.currency
                }, $event.detail.eventId);
            }
         "
         x-init="if (show) setTimeout(() => show = false, 3000)"
         x-show="show"
         x-transition.opacity.duration.300ms
         class="gl-toast" role="status" style="display: none;">
        <span x-text="message"></span>
    </div>

    {{-- Page content --}}
    <main id="gl-main">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="gl-footer">
        <div class="gl-w">
            <div class="gl-fp gl-glass">
                <div class="gl-fg">
                    <div>
                        <a class="gl-logo {{ $showFooterName ? 'has-name' : '' }}" href="{{ route('home') }}">
                            @if ($storeLogo)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($storeLogo) }}" alt="{{ $storeName }}">
                                @if ($showFooterName)
                                    <span class="gl-logo-name">{{ $storeName }}</span>
                                @endif
                            @else
                                {{ $storeName }}
                            @endif
                        </a>
                        @if ($storeSlogan !== '')<p style="margin-top:10px">{{ $storeSlogan }}</p>@endif

                        @if ($payments->isNotEmpty())
                            <div class="gl-pay">
                                @foreach ($payments as $method)<span>{{ $method }}</span>@endforeach
                            </div>
                        @endif

                        @if (! empty($socials))
                            <div class="gl-social">
                                @foreach ($socials as $label => $url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div>
                        <h4>Shop</h4>
                        <ul>
                            <li><a href="{{ route('shop') }}">All products</a></li>
                            <li><a href="{{ route('flash-sale') }}">Flash sale</a></li>
                            @foreach ($navCategories->take(4) as $cat)
                                <li><a href="{{ route('category', $cat->slug) }}">{{ $cat->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>

                    <div>
                        <h4>Help</h4>
                        <ul>
                            <li><a href="{{ route('policy.show', 'shipping-policy') }}">Delivery info</a></li>
                            <li><a href="{{ route('policy.show', 'return-policy') }}">Return policy</a></li>
                            <li><a href="{{ route('orders.track') }}">Track order</a></li>
                            <li><a href="{{ route('policy.show', 'privacy-policy') }}">Privacy policy</a></li>
                            <li><a href="{{ route('policy.show', 'terms-conditions') }}">Terms &amp; conditions</a></li>
                            <li><a href="{{ route('policy.show', 'about-us') }}">About us</a></li>
                            <li><a href="{{ route('policy.show', 'contact-us') }}">Contact us</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4>Contact</h4>
                        <ul>
                            @if ($storePhone !== '')<li>Hotline: <a href="tel:{{ $storePhone }}">{{ $storePhone }}</a></li>@endif
                            @if ($whatsapp !== '')
                                <li>WhatsApp: <a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsapp) }}" target="_blank" rel="noopener noreferrer">{{ $whatsapp }}</a></li>
                            @endif
                            @if ($storeEmail !== '')<li>Email: <a href="mailto:{{ $storeEmail }}">{{ $storeEmail }}</a></li>@endif
                            @if ($storeAddress !== '')<li>{{ $storeAddress }}</li>@endif
                        </ul>
                    </div>
                </div>

                <div class="gl-lg">
                    <span>&copy; {{ date('Y') }} {{ $storeName }}. All rights reserved.</span>
                    <span>
                        @if ($tradeLicense !== '')Trade licence: {{ $tradeLicense }} · @endif
                        Developed by <a href="https://jisan.openwindowbd.com" target="_blank" rel="noopener">Jisan Sheikh ↗</a>
                    </span>
                </div>
            </div>
        </div>
    </footer>

    {{-- Mobile dock --}}
    <nav class="gl-mb gl-glass" aria-label="Quick navigation">
        <a href="{{ route('home') }}">Home</a>
        <a href="{{ route('shop') }}">Shop</a>
        <a href="{{ $fullCheckout ? route('cart') : '#' }}"
           @unless ($fullCheckout) @click.prevent="quickCheckoutOpen = true" @endunless>Cart (<span class="gl-mb-count">@livewire('shop.cart-count')</span>)</a>
        @if ($storePhone !== '')
            <a href="tel:{{ $storePhone }}">Call</a>
        @else
            <a href="{{ $accountUrl }}">Account</a>
        @endif
    </nav>

    <livewire:shop.variant-picker />

    <x-visitor-tracker />

    @livewireScripts
    @stack('scripts')
</body>
</html>
