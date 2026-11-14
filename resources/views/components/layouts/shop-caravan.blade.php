@props(['seo' => [], 'title' => null, 'description' => null])

@php
    $s = fn (string $key, $default = null) => \App\Models\Setting::get($key, $default);

    // ── Store identity (existing settings) ─────────────────────────────
    $storeName    = $s('store_name', 'ShopBD');
    $storeSlogan  = (string) $s('store_slogan', '');
    $storePhone   = (string) $s('store_phone', '');
    $storeEmail   = (string) $s('store_email', '');
    $storeAddress = (string) $s('store_address', '');
    $storeLogo    = $s('store_logo');
    $storeFavicon = $s('store_favicon');
    $whatsapp     = (string) $s('whatsapp', '');
    $freeAbove    = (float) $s('free_shipping_above', 0);

    // Admin → Settings → Checkout Fields: full Cart/Checkout pages on or off
    $fullCheckout = (bool) (int) $s('full_checkout_enabled', '1');

    // ── Caravan options (Admin → Settings → Appearance) ────────────────
    $logoSubtitle = (string) $s('caravan_logo_subtitle', '');
    $topbarText   = (string) ($s('caravan_topbar_text') ?: ($freeAbove > 0 ? 'Free delivery on orders over ৳ ' . number_format($freeAbove) : ''));
    $hotlineHours = (string) $s('caravan_hotline_hours', '');
    $tradeLicense = (string) $s('caravan_trade_license', '');

    // Shop name beside the logo image
    $nameDesktop     = (bool) (int) $s('caravan_name_show_desktop', '0');
    $nameMobile      = (bool) (int) $s('caravan_name_show_mobile', '0');
    $nameFooter      = (bool) (int) $s('caravan_name_show_footer', '0');
    $nameSizeDesktop = max(12, min(48, (int) $s('caravan_name_size_desktop', 22)));
    $nameSizeMobile  = max(10, min(32, (int) $s('caravan_name_size_mobile', 16)));
    $showHeaderName  = $storeLogo && ($nameDesktop || $nameMobile);
    $showFooterName  = $storeLogo && $nameFooter;
    $payments     = collect(explode(',', (string) $s('caravan_payment_methods', 'bKash,Nagad,Rocket,VISA,COD')))
                        ->map(fn ($m) => trim($m))->filter()->values();

    // Background image: admin upload, otherwise the template's default photo
    $bgDefault = 'https://images.unsplash.com/photo-1439405326854-014607f694d7?auto=format&fit=crop&w=1920&q=75';
    $bgPath    = $s('caravan_bg_image');
    $bgUrl     = $bgPath ? \Illuminate\Support\Facades\Storage::url($bgPath) : $bgDefault;

    // ── Navigation data (real categories) ──────────────────────────────
    // Footer "Shop" links keep using this list
    $navCategories = \App\Models\Category::parents()->active()->orderBy('name')->take(12)->get();

    // Menu bar: categories flagged "Show on Menu" in Admin → Categories (priority order)
    $menuCategories = \App\Models\Category::parents()
        ->active()
        ->onMenu()
        ->ordered()
        ->with('menuChildren')
        ->get();

    $accountUrl  = auth()->check()
        ? (auth()->user()->is_admin ? route('admin.dashboard') : route('customer.dashboard'))
        : route('login');

    $cssFile = public_path('css/caravan.css');
    $cssVer  = file_exists($cssFile) ? filemtime($cssFile) : 1;

    $socials = array_filter([
        'Facebook'  => $s('facebook'),
        'Instagram' => $s('instagram'),
        'X'         => $s('twitter'),
        'YouTube'   => $s('youtube'),
        'TikTok'    => $s('tiktok'),
    ]);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @include('components.layouts.partials.seo-meta')

    <script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js" async></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    @if ($storeFavicon)
        <link rel="icon" type="image/png" href="{{ \Illuminate\Support\Facades\Storage::url($storeFavicon) }}">
        <link rel="shortcut icon" href="{{ \Illuminate\Support\Facades\Storage::url($storeFavicon) }}">
    @else
        <link rel="icon" href="/favicon.ico">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/caravan.css') }}?v={{ $cssVer }}">
    <link rel="stylesheet" href="{{ asset('css/caravan-components.css') }}?v={{ @filemtime(public_path('css/caravan-components.css')) ?: 1 }}">
    <link rel="stylesheet" href="{{ asset('css/caravan-product.css') }}?v={{ @filemtime(public_path('css/caravan-product.css')) ?: 1 }}">
    <link rel="stylesheet" href="{{ asset('css/caravan-shop.css') }}?v={{ @filemtime(public_path('css/caravan-shop.css')) ?: 1 }}">
    <link rel="stylesheet" href="{{ asset('css/caravan-pages.css') }}?v={{ @filemtime(public_path('css/caravan-pages.css')) ?: 1 }}">
    <link rel="stylesheet" href="{{ asset('css/caravan-mobile.css') }}?v={{ @filemtime(public_path('css/caravan-mobile.css')) ?: 1 }}">
    <link rel="stylesheet" href="{{ asset('css/caravan-home.css') }}?v={{ @filemtime(public_path('css/caravan-home.css')) ?: 1 }}">
    @livewireStyles

    {{-- Keep Tailwind's primary-* palette in step with the Caravan blue so any
         not-yet-redesigned block (cart, checkout, quick-checkout) still looks right. --}}
    <style>
        :root {
            --color-primary-50: #EAF4FF;
            --color-primary-100: #D3E8FF;
            --color-primary-500: #3B8DF0;
            --color-primary-600: #0A5BC4;
            --color-primary-700: #084A9F;
            --color-primary-800: #052A5E;
            --cv-name-size-d: {{ $nameSizeDesktop }}px;
            --cv-name-size-m: {{ $nameSizeMobile }}px;
        }

        /* Shop name beside logo image: logo first, then name */
        .cv-logo.has-name { display: inline-flex; align-items: center; gap: 10px; min-width: 0; }
        .cv-logo.has-name img { flex-shrink: 0; }
        .cv-logo-name {
            font-size: var(--cv-name-size-d);
            font-weight: 700;
            line-height: 1.15;
            color: inherit;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            min-width: 0;
            max-width: min(100%, 320px);
        }
        @media (min-width: 769px) {
            .cv-logo-name--no-desktop { display: none; }
        }
        @media (max-width: 768px) {
            .cv-logo.has-name { gap: 8px; }
            .cv-logo-name { font-size: var(--cv-name-size-m); max-width: 42vw; }
            .cv-logo-name--no-mobile { display: none; }
        }

        /* Menu dropdown (subcategories) */
        .cv-dd { position: relative; display: inline-flex; align-items: center; gap: 2px; }
        .cv-dd-btn { background: none; border: 0; color: inherit; cursor: pointer; padding: 0 2px; font-size: 11px; line-height: 1; opacity: .8; }
        .cv-dd-menu { position: absolute; left: 0; top: 100%; z-index: 60; min-width: 200px; padding: 6px 0; background: #052A5E; border: 1px solid rgba(255,255,255,.18); border-radius: 12px; box-shadow: 0 12px 30px rgba(0,20,40,.45); }
        .cv-dd-menu a { display: block; padding: 9px 16px; white-space: nowrap; color: #e6f0ff; }
        .cv-dd-menu a:hover { background: rgba(255,255,255,.1); }
    </style>

    <x-analytics />
</head>
<body class="cv antialiased" data-theme="caravan"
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

    {{-- Ocean background --}}
    <div class="cv-sea" style="background-image: url('{{ $bgUrl }}'), linear-gradient(#0b5fb8, #073a7e 35%, #04224f 70%, #021634);"></div>
    <div class="cv-shade"></div>
    <div class="cv-rays"></div>
    <div class="cv-bub" id="cv-bub" aria-hidden="true"></div>

    {{-- Top bar --}}
    @if ($topbarText !== '' || $storePhone !== '')
        <div class="cv-top">
            <div class="cv-w">
                <span>@if ($topbarText !== '')🚚 {{ $topbarText }}@endif</span>
                @if ($storePhone !== '')
                    <span>Hotline: <b><a href="tel:{{ $storePhone }}">{{ $storePhone }}</a></b>@if ($hotlineHours !== '') ({{ $hotlineHours }})@endif</span>
                @endif
            </div>
        </div>
    @endif

    <x-shop.scroller placement="top" />
    
    {{-- Header --}}
    <header class="cv-header">
        <div class="cv-w cv-hd"
             x-data="{ searchOpen: false }"
             @keydown.escape.window="searchOpen = false"
             @click.outside="searchOpen = false">
            <a class="cv-logo {{ $showHeaderName ? 'has-name' : '' }}" href="{{ route('home') }}">
                @if ($storeLogo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($storeLogo) }}" alt="{{ $storeName }}">
                    @if ($showHeaderName)
                        <span class="cv-logo-name {{ $nameDesktop ? '' : 'cv-logo-name--no-desktop' }} {{ $nameMobile ? '' : 'cv-logo-name--no-mobile' }}">{{ $storeName }}</span>
                    @endif
                @else
                    {{ $storeName }}
                    @if ($logoSubtitle !== '')<small>{{ $logoSubtitle }}</small>@endif
                @endif
            </a>

            <div class="cv-search" :class="{ 'open': searchOpen }" wire:ignore>
                @livewire('shop.global-search')
            </div>

            <div class="cv-act">
                {{-- Mobile only: opens/closes the search bar --}}
                <button type="button" class="cv-sbtn"
                        @click="searchOpen = !searchOpen; if (searchOpen) $nextTick(() => $root.querySelector('.cv-search input')?.focus())"
                        :aria-expanded="searchOpen ? 'true' : 'false'"
                        aria-label="Search">
                    <svg x-show="!searchOpen" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <svg x-show="searchOpen" style="display:none" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
                <a href="{{ $accountUrl }}" aria-label="{{ auth()->check() ? 'My Dashboard' : 'Login' }}">
                    <svg viewBox="0 0 24 24"><path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7z"/></svg>
                    <span class="cv-lbl">{{ auth()->check() ? 'Account' : 'Login' }}</span>
                </a>
                <a href="{{ $fullCheckout ? route('cart') : '#' }}"
                   @unless ($fullCheckout) @click.prevent="quickCheckoutOpen = true" @endunless
                   aria-label="Cart">
                    <svg viewBox="0 0 24 24"><path d="M3 4h2l2.5 11h10L20 7H6.5M9 20a1 1 0 1 0 0 .1M17 20a1 1 0 1 0 0 .1"/></svg>
                    <span class="cv-lbl">Cart</span>
                    <div class="cv-cnt">@livewire('shop.cart-count')</div>
                </a>
            </div>
        </div>

        <nav class="cv-cats" aria-label="Categories">
            <div class="cv-w">
                <a href="{{ route('shop') }}">All products</a>
                @foreach ($menuCategories as $cat)
                    @if ($cat->menuChildren->isNotEmpty())
                        <div class="cv-dd"
                             x-data="{ open: false }"
                             @mouseenter="open = true"
                             @mouseleave="open = false"
                             @click.outside="open = false"
                             @keydown.escape="open = false">
                            <a href="{{ route('category', $cat->slug) }}">{{ $cat->name }}</a>
                            <button type="button" class="cv-dd-btn"
                                    @click="open = !open"
                                    :aria-expanded="open ? 'true' : 'false'"
                                    aria-label="Show {{ $cat->name }} subcategories">▾</button>
                            <div class="cv-dd-menu" x-show="open" x-cloak style="display: none;">
                                @foreach ($cat->menuChildren as $sub)
                                    <a href="{{ route('category', $sub->slug) }}">{{ $sub->name }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a href="{{ route('category', $cat->slug) }}">{{ $cat->name }}</a>
                    @endif
                @endforeach
                <a href="{{ route('flash-sale') }}" class="cv-flash">⚡ Flash Sale</a>
                <a href="{{ route('orders.track') }}">Track order</a>
                <a href="{{ route('policy.show', 'about-us') }}">About us</a>
                <a href="{{ route('policy.show', 'shipping-policy') }}">Delivery info</a>
            </div>
        </nav>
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
             class="cv-backdrop"
             @click="quickCheckoutOpen = false"></div>

        <div x-show="quickCheckoutOpen"
             x-transition:enter="transition ease-in-out duration-300 transform"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in-out duration-300 transform"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full"
             class="cv-dr">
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
            clearTimeout(window.__cvToast);
            window.__cvToast = setTimeout(() => show = false, 3000);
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
         class="cv-toast" role="status" style="display: none;">
        <span x-text="message"></span>
    </div>

    {{-- Page content --}}
    <main>
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="cv-footer">
        <div class="cv-w">
            <div class="cv-fg">
                <div>
                    <a class="cv-logo {{ $showFooterName ? 'has-name' : '' }}" href="{{ route('home') }}">
                        @if ($storeLogo)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($storeLogo) }}" alt="{{ $storeName }}">
                            @if ($showFooterName)
                                <span class="cv-logo-name">{{ $storeName }}</span>
                            @endif
                        @else
                            {{ $storeName }}
                        @endif
                    </a>
                    @if ($storeSlogan !== '')<p style="margin-top:10px">{{ $storeSlogan }}</p>@endif

                    @if ($payments->isNotEmpty())
                        <div class="cv-pay">
                            @foreach ($payments as $method)<span>{{ $method }}</span>@endforeach
                        </div>
                    @endif

                    @if (! empty($socials))
                        <div class="cv-social">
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

            <div class="cv-lg">
                <span>&copy; {{ date('Y') }} {{ $storeName }}. All rights reserved.</span>
                <span>
                    @if ($tradeLicense !== '')Trade licence: {{ $tradeLicense }} · @endif
                    Developed by <a href="https://jisan.openwindowbd.com" target="_blank" rel="noopener">Jisan Sheikh ↗</a>
                </span>
            </div>
        </div>
    </footer>

    {{-- Mobile bottom bar --}}
    <nav class="cv-mb" aria-label="Quick navigation">
        <a href="{{ route('home') }}">Home</a>
        <a href="{{ route('shop') }}">Shop</a>
        <a href="{{ $fullCheckout ? route('cart') : '#' }}"
           @unless ($fullCheckout) @click.prevent="quickCheckoutOpen = true" @endunless>Cart (<span class="cv-mb-count">@livewire('shop.cart-count')</span>)</a>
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

    <script>
        (function () {
            // Floating bubbles: rebuilt on every page view (idempotent)
            function initBubbles() {
                var box = document.getElementById('cv-bub');
                if (!box) return;
                box.innerHTML = '';
                for (var i = 0; i < 14; i++) {
                    var b = document.createElement('span'), z = 5 + Math.random() * 14;
                    b.style.cssText = 'left:' + (Math.random() * 100) + '%;width:' + z + 'px;height:' + z + 'px;' +
                        'animation-duration:' + (10 + Math.random() * 14) + 's;animation-delay:-' + (Math.random() * 20) + 's';
                    box.appendChild(b);
                }
            }

            // Scroll listener + navigate hook are bound once per browser session
            if (!window.__cvBound) {
                window.__cvBound = true;
                var tick = 0;
                window.addEventListener('scroll', function () {
                    if (tick) return;
                    tick = requestAnimationFrame(function () {
                        var max = document.documentElement.scrollHeight - window.innerHeight;
                        document.body.style.setProperty('--p', max > 0 ? window.scrollY / max : 0);
                        tick = 0;
                    });
                }, { passive: true });
                document.addEventListener('livewire:navigated', initBubbles);
            }

            initBubbles();
        })();
    </script>
</body>
</html>
