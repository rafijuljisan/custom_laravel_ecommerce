@php $__storeTheme = \App\Models\Setting::get('store_theme', 'indigo'); @endphp
@if ($__storeTheme === 'caravan')
    <x-layouts.shop-caravan :seo="$seo ?? []" :title="$title ?? null" :description="$description ?? null">
        {{ $slot }}
    </x-layouts.shop-caravan>
@elseif ($__storeTheme === 'glass')
    <x-layouts.shop-glass :seo="$seo ?? []" :title="$title ?? null" :description="$description ?? null">
        {{ $slot }}
    </x-layouts.shop-glass>
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- Fetch Dynamic Global Settings --}}
    @php
        $theme        = \App\Models\Setting::get('store_theme', 'indigo');
        $storeName    = \App\Models\Setting::get('store_name', 'ShopBD');
        $storeSlogan  = \App\Models\Setting::get('store_slogan', 'Your Trusted Online Medical Store');
        $storePhone   = \App\Models\Setting::get('store_phone', '01795228222');
        $storeEmail   = \App\Models\Setting::get('store_email', 'support@shopbd.com');
        $storeAddress = \App\Models\Setting::get('store_address', '123 E-commerce Avenue, Commercial Area, Dhaka 1212, Bangladesh');
        $storeLogo    = \App\Models\Setting::get('store_logo');
        $storeFavicon = \App\Models\Setting::get('store_favicon');

        // Shop name beside the logo image (Admin → Settings → Appearance)
        $nameDesktop     = (bool) (int) \App\Models\Setting::get('caravan_name_show_desktop', '0');
        $nameMobile      = (bool) (int) \App\Models\Setting::get('caravan_name_show_mobile', '0');
        $nameFooter      = (bool) (int) \App\Models\Setting::get('caravan_name_show_footer', '0');
        $nameSizeDesktop = max(12, min(48, (int) \App\Models\Setting::get('caravan_name_size_desktop', 22)));
        $nameSizeMobile  = max(10, min(32, (int) \App\Models\Setting::get('caravan_name_size_mobile', 16)));
        $showHeaderName  = $storeLogo && ($nameDesktop || $nameMobile);
        $showFooterName  = $storeLogo && $nameFooter;

        // Admin → Settings → Checkout Fields: full Cart/Checkout pages on or off
        $fullCheckout = (bool) (int) \App\Models\Setting::get('full_checkout_enabled', '1');

        // Categories flagged "Show on Menu" in Admin → Categories (priority order)
        $menuCategories = \App\Models\Category::parents()
            ->active()
            ->onMenu()
            ->ordered()
            ->with('menuChildren')
            ->get();

        // Ocean Glass theme assets (self-hosted background video + poster fallback)
        $themeVideoPath  = \App\Models\Setting::get('theme_video_desktop');
        $themePosterPath = \App\Models\Setting::get('theme_video_poster');
        $themeVideoUrl   = $themeVideoPath  ? Storage::url($themeVideoPath)  : null;
        $themePosterUrl  = $themePosterPath ? Storage::url($themePosterPath) : asset('images/theme/ocean-fallback.jpg');

        // SEO — pages can pass a $seo array; otherwise fall back to store-wide defaults
        // (never Laravel's config('app.name'), which is why sharing links showed "Laravel").
        $seoTitle       = ($seo['title'] ?? null) ?: ($title ?? ($storeName . ' - ' . $storeSlogan));
        $seoDescription = ($seo['description'] ?? null)
                            ?: ($description
                            ?? (\App\Models\Setting::get('seo_default_description')
                                ?: ($storeName . ' — ' . $storeSlogan . '. Quality products with fast delivery across Bangladesh.')));

        // Ignore the non-existent placeholder image that SeoService falls back to.
        $seoOgImage     = $seo['og_image'] ?? null;
        if ($seoOgImage && \Illuminate\Support\Str::contains($seoOgImage, 'images/og-default.jpg')) {
            $seoOgImage = null;
        }
        $seoOgImage     = $seoOgImage
                            ?: (\App\Models\Setting::get('seo_default_og_image') ?: ($storeLogo ?: null));
        $seoOgType      = $seo['og_type']     ?? 'website';
        $seoCanonical   = $seo['og_url']      ?? url()->current();
        $seoKeywords    = $seo['keywords']    ?? '';
        $seoSiteName    = $seo['site_name']   ?? $storeName;

        // Crawlers require an absolute image URL.
        if ($seoOgImage && ! \Illuminate\Support\Str::startsWith($seoOgImage, ['http://', 'https://'])) {
            $seoOgImage = \Illuminate\Support\Str::startsWith($seoOgImage, '/')
                ? url($seoOgImage)
                : url(Storage::url($seoOgImage));
        }

        // Clean text: no HTML, single spaces, sensible length.
        $seoTitle       = trim(strip_tags((string) $seoTitle));
        $seoDescription = \Illuminate\Support\Str::limit(
            trim(preg_replace('/\s+/u', ' ', strip_tags((string) $seoDescription))),
            200
        );
    @endphp

    {{-- ── SEO / Open Graph / Twitter (all values escaped by {{ }}) ── --}}
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    @if(!empty($seoKeywords))
        <meta name="keywords" content="{{ is_array($seoKeywords) ? implode(', ', $seoKeywords) : $seoKeywords }}">
    @endif
    <link rel="canonical" href="{{ $seoCanonical }}">

    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
    <meta property="og:type" content="{{ $seoOgType }}">
    <meta property="og:site_name" content="{{ $seoSiteName }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoCanonical }}">

    <meta name="twitter:card" content="{{ $seoOgImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">

    @if($seoOgImage)
        <meta property="og:image" content="{{ $seoOgImage }}">
        <meta property="og:image:secure_url" content="{{ $seoOgImage }}">
        <meta property="og:image:alt" content="{{ $seoTitle }}">
        <meta name="twitter:image" content="{{ $seoOgImage }}">
    @endif

    @foreach(($seo['schemas'] ?? []) as $schema)
        <script type="application/ld+json">{!! is_string($schema) ? $schema : json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach

    <script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js" async></script>
    {{-- Inter Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Favicon --}}
    @php $favicon = \App\Models\Setting::get('store_favicon'); @endphp
    @if($favicon)
        <link rel="icon" type="image/png" href="{{ Storage::url($favicon) }}">
        <link rel="shortcut icon" href="{{ Storage::url($favicon) }}">
    @else
        <link rel="icon" href="/favicon.ico">
    @endif
    {{-- First-load boot screen: styled inline so it works before app.css loads --}}
    <style>[x-cloak] { display: none !important; }</style>
    <noscript><style>#boot { display: none !important; }</style></noscript>
    <script>
        (function (d) {
            // Only on the very first full page load (wire:navigate keeps window.__booted)
            if (window.__booted) return;

            var root = d.documentElement;
            root.classList.add('booting');

            function done() {
                if (window.__booted) return;
                window.__booted = true;
                root.classList.add('boot-done');
                setTimeout(function () {
                    root.classList.remove('booting', 'boot-done');
                }, 320);
            }

            // DOMContentLoaded fires after render-blocking CSS and deferred JS (Vite) are ready
            if (d.readyState !== 'loading') {
                requestAnimationFrame(done);
            } else {
                d.addEventListener('DOMContentLoaded', function () {
                    requestAnimationFrame(function () { requestAnimationFrame(done); });
                });
            }

            // Failsafe: never keep visitors waiting more than 3 seconds
            setTimeout(done, 3000);
        })(document);
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/page-loader.css') }}?v={{ @filemtime(public_path('css/page-loader.css')) ?: 1 }}">
    @livewireStyles

    {{-- Dynamic Theme Variables --}}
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
        @elseif($theme === 'likey')
            :root {
                --color-primary-50: #F4F9F0;
                --color-primary-100: #E3F1D8;
                --color-primary-500: #7BBC3A; /* Logo Light Green */
                --color-primary-600: #659B2F;
                --color-primary-700: #3B621E;
                --color-primary-800: #113A24; /* Logo Dark Green */
            }
        @elseif($theme === 'ocean')
            :root {
                --color-primary-50: #E0F2FE;
                --color-primary-100: #BAE6FD;
                --color-primary-500: #38BDF8;
                --color-primary-600: #0EA5E9;
                --color-primary-700: #0284C7;
                --color-primary-800: #075985;
                --ocean-bg: #03203f;
                --ocean-text: #d8e2ff;
                --ocean-text-muted: #a9c3e8;
            }
        @endif

        body { font-family: 'Inter', 'Hind Siliguri', system-ui, sans-serif; }

        /* ── Header (premium redesign) ───────────────────────────── */
        .hd-accent {
            height: 3px;
            background: linear-gradient(90deg, var(--color-primary-500), var(--color-primary-700) 55%, #f97316);
        }

        /* Nav link with animated underline */
        .hd-link {
            position: relative;
            display: inline-flex;
            align-items: center;
            height: 100%;
            font-size: 15px;
            font-weight: 600;
            white-space: nowrap;
            transition: color .2s ease;
        }
        .hd-link::after {
            content: "";
            position: absolute;
            left: 0; right: 0; bottom: 0;
            height: 3px;
            border-radius: 3px 3px 0 0;
            background: var(--color-primary-600);
            transform: scaleX(0);
            transition: transform .25s ease;
        }
        .hd-link:hover::after,
        .hd-link.is-active::after { transform: scaleX(1); }

        /* Flash sale pill */
        .hd-flash { background: linear-gradient(135deg, #f97316, #ef4444); }
        .hd-flash svg { animation: hd-bolt 1.6s ease-in-out infinite; }
        @keyframes hd-bolt {
            0%, 100% { transform: scale(1) rotate(0deg); }
            50%      { transform: scale(1.18) rotate(-8deg); }
        }

        /* Call button pulse */
        .hd-ring { animation: hd-ring 2.2s ease-out infinite; }
        @keyframes hd-ring {
            0%   { box-shadow: 0 0 0 0 rgba(16,185,129,.55); }
            70%  { box-shadow: 0 0 0 10px rgba(16,185,129,0); }
            100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); }
        }
        @media (prefers-reduced-motion: reduce) {
            .hd-ring, .hd-flash svg { animation: none; }
        }

        /* Shop name beside the logo image (sizes come from Admin → Settings) */
        :root {
            --sn-d: {{ $nameSizeDesktop }}px;
            --sn-m: {{ $nameSizeMobile }}px;
        }
        .shop-name {
            font-size: var(--sn-d);
            font-weight: 700;
            line-height: 1.15;
            min-width: 0;
            transition: font-size .3s ease;
        }
        .shop-name--header {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: min(100%, 320px);
        }
        .shop-name--header.is-scrolled { font-size: calc(var(--sn-d) * .85); }
        .shop-name--footer { overflow-wrap: anywhere; }

        @media (min-width: 769px) {
            .shop-name--no-desktop { display: none; }
        }
        @media (max-width: 768px) {
            .shop-name { font-size: var(--sn-m); }
            .shop-name--header { max-width: 42vw; }
            .shop-name--header.is-scrolled { font-size: calc(var(--sn-m) * .85); }
            .shop-name--no-mobile { display: none; }
            /* Mobile logo is left-aligned in a flex row: let it shrink instead of overflowing */
            .shop-logo-link { min-width: 0; }
        }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 4px; }
        /* Hide scrollbar for mobile tabs */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
        }

        /* Page loader styles live in public/css/page-loader.css */
    </style>

    @if($theme === 'ocean')
    <style>
        /* ============================================================
           OCEAN GLASS THEME -- video background + liquid-glass chrome.
           Everything here is scoped so it only ever applies when
           data-theme="ocean" is on the body element. Shop/product
           content rendered in the main slot is left untouched.
           ============================================================ */
        body[data-theme="ocean"] { background: var(--ocean-bg); }

        .video-bg-wrap {
            position: fixed;
            inset: 0;
            z-index: -50;
            overflow: hidden;
            pointer-events: none;
            background: var(--ocean-bg) center center / cover no-repeat;
        }
        .video-bg-video {
            position: absolute;
            top: 50%;
            left: 50%;
            min-width: 100%;
            min-height: 100%;
            transform: translate(-50%, -50%);
            object-fit: cover;
            opacity: 0;
            transition: opacity 0.8s ease;
        }
        .video-bg-video.is-ready { opacity: 1; }

        .glass-water {
            background: linear-gradient(135deg, rgba(196,240,255,0.22) 0%, rgba(140,220,255,0.08) 30%, rgba(8,80,130,0.30) 65%, rgba(4,40,75,0.42) 100%);
            backdrop-filter: blur(28px) saturate(220%) brightness(1.05);
            -webkit-backdrop-filter: blur(28px) saturate(220%) brightness(1.05);
            border: 1px solid rgba(210,245,255,0.3);
            box-shadow: 0 12px 34px rgba(0,20,40,0.4), inset 0 1.5px 2px rgba(255,255,255,0.4);
        }
        .glass-water-subtle {
            background: linear-gradient(135deg, rgba(200,240,255,0.16) 0%, rgba(160,230,255,0.05) 45%, rgba(8,60,100,0.28) 100%);
            backdrop-filter: blur(18px) saturate(200%);
            -webkit-backdrop-filter: blur(18px) saturate(200%);
            border: 1px solid rgba(210,245,255,0.22);
        }
        .glass-orb {
            background: radial-gradient(circle at 35% 30%, rgba(255,255,255,0.5) 0%, rgba(150,225,255,0.25) 40%, rgba(6,60,100,0.3) 80%);
            border: 1.5px solid rgba(220,248,255,0.45);
            box-shadow: 0 8px 20px rgba(0,40,75,0.35), inset 0 2px 4px rgba(255,255,255,0.6);
        }
        .text-luminous { text-shadow: 0 2px 8px rgba(0,10,25,0.75); }

        /* Readable text inside the glass chrome (header / off-canvas sidebar / footer / mobile nav) */
        [data-theme="ocean"] header,
        [data-theme="ocean"] footer,
        [data-theme="ocean"] #site-sidebar,
        [data-theme="ocean"] #mobile-bottom-nav { color: var(--ocean-text); }

        [data-theme="ocean"] header .text-gray-600,
        [data-theme="ocean"] header .text-gray-800,
        [data-theme="ocean"] footer .text-gray-500,
        [data-theme="ocean"] footer .text-gray-600,
        [data-theme="ocean"] footer .text-gray-700,
        [data-theme="ocean"] #site-sidebar .text-gray-600,
        [data-theme="ocean"] #site-sidebar .text-gray-400,
        [data-theme="ocean"] footer .text-primary-900 {
            color: var(--ocean-text-muted) !important;
        }

        [data-theme="ocean"] header .border-gray-100,
        [data-theme="ocean"] header .border-gray-200,
        [data-theme="ocean"] footer .border-primary-100,
        [data-theme="ocean"] footer .border-primary-200\/50,
        [data-theme="ocean"] #site-sidebar .border-gray-100,
        [data-theme="ocean"] #site-sidebar .border-gray-200 {
            border-color: rgba(255,255,255,0.15) !important;
        }

        [data-theme="ocean"] .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.25); }

        /* ============================================================
           Checkout-flow pages: cart, checkout, flash sale, order success,
           quick checkout. Opt in by adding class "ocean-page" to the root.
           ============================================================ */

        /* Muted borders and dividers */
        [data-theme="ocean"] .ocean-page .border-gray-100 { border-color: rgba(255,255,255,0.15); }
        [data-theme="ocean"] .ocean-page .divide-gray-100 > :not([hidden]) ~ :not([hidden]) { border-color: rgba(255,255,255,0.15); }

        /* White cards become liquid glass */
        [data-theme="ocean"] .ocean-page .bg-white.border-gray-100 {
            background: linear-gradient(135deg, rgba(196,240,255,0.22) 0%, rgba(140,220,255,0.08) 30%, rgba(8,80,130,0.30) 65%, rgba(4,40,75,0.42) 100%);
            backdrop-filter: blur(28px) saturate(220%) brightness(1.05);
            -webkit-backdrop-filter: blur(28px) saturate(220%) brightness(1.05);
            border-color: rgba(210,245,255,0.3);
            box-shadow: 0 12px 34px rgba(0,20,40,0.4), inset 0 1.5px 2px rgba(255,255,255,0.4);
        }

        /* Translucent tinted rows (bg-gray-50/60, bg-primary-50/50 ...) */
        [data-theme="ocean"] .ocean-page :is(div, a, section, li)[class*="bg-gray-50/"],
        [data-theme="ocean"] .ocean-page :is(div, a, section, li)[class*="bg-primary-50/"] {
            background: rgba(255,255,255,0.08);
        }

        /* Light text on glass */
        [data-theme="ocean"] .ocean-page :is(.text-gray-900, .text-gray-800, .text-gray-700, .text-gray-600) { color: var(--ocean-text); }
        [data-theme="ocean"] .ocean-page :is(.text-gray-500, .text-gray-400) { color: var(--ocean-text-muted); }

        /* Form controls stay light and readable */
        [data-theme="ocean"] .ocean-page :is(input, textarea, select) { color: #1f2937; }

        /* Light surfaces inside the page (qty steppers, modals, white buttons)
           keep dark text */
        [data-theme="ocean"] .ocean-page :is(.bg-gray-50, .bg-white.border-gray-200, .bg-white.shadow-2xl) :is(.text-gray-900, .text-gray-800, .text-gray-700, .text-gray-600),
        [data-theme="ocean"] .ocean-page :is(.bg-gray-50, .bg-white.border-gray-200, .bg-white.shadow-2xl):is(.text-gray-900, .text-gray-800, .text-gray-700, .text-gray-600) {
            color: #1f2937;
        }
        [data-theme="ocean"] .ocean-page :is(.bg-gray-50, .bg-white.border-gray-200, .bg-white.shadow-2xl) :is(.text-gray-500, .text-gray-400),
        [data-theme="ocean"] .ocean-page :is(.bg-gray-50, .bg-white.border-gray-200, .bg-white.shadow-2xl):is(.text-gray-500, .text-gray-400) {
            color: #6b7280;
        }
    </style>
    @endif

    <x-analytics />
</head>
<body class="bg-white text-gray-800 antialiased pb-16 lg:pb-0" data-theme="{{ $theme }}" x-data="{ sidebarOpen: false, mobileSearchOpen: false, scrolled: false, quickCheckoutOpen: false }"
      x-init="$watch('quickCheckoutOpen', (value) => { if (value && window.Livewire) { Livewire.dispatch('quick-checkout-opened'); } })"
      @scroll.window="scrolled = (window.pageYOffset > 150) ? true : (window.pageYOffset < 50 ? false : scrolled)"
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

    @if($theme === 'ocean')
        {{-- Ocean Glass background. Poster shows instantly; JS attaches the real
             <video> source only on desktop, so mobile never downloads it. --}}
        <div class="video-bg-wrap" id="theme-video-wrap" style="background-image:url('{{ $themePosterUrl }}')">
            <video class="video-bg-video" id="theme-bg-video" muted loop playsinline preload="none" poster="{{ $themePosterUrl }}"></video>
        </div>
    @endif

    {{-- First-load skeleton (hidden unless <html class="booting">) --}}
    @include('components.layouts.partials.boot-skeleton')

    {{-- Page loader: per-page skeletons (initial load + wire:navigate transitions) --}}
    @include('components.layouts.partials.page-skeleton')

        @php
        $whatsappNum = preg_replace('/\D/', '', (string) \App\Models\Setting::get('whatsapp', ''));
        $freeAbove   = (float) \App\Models\Setting::get('free_shipping_above', 999);
        $isOcean     = $theme === 'ocean';
        $accountUrl  = auth()->check()
            ? (auth()->user()->is_admin ? route('admin.dashboard') : route('customer.dashboard'))
            : route('login');
    @endphp

    {{-- ══ Trust bar ═════════════════════════════════════════════════ --}}
    <div class="{{ $isOcean ? 'glass-water-subtle !border-x-0 !border-t-0' : 'bg-primary-800' }} text-white text-[13px] font-medium">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between gap-4">

            {{-- Mobile: one short message --}}
            <p class="sm:hidden w-full text-center truncate">
                @if ($freeAbove > 0)
                    🚚 ৳{{ number_format($freeAbove) }}+ অর্ডারে ফ্রি ডেলিভারি
                @else
                    💵 ক্যাশ অন ডেলিভারি
                @endif
            </p>

            {{-- Tablet / desktop --}}
            <ul class="hidden sm:flex items-center gap-5 lg:gap-8 min-w-0 truncate">
                <li>🚚 সারা বাংলাদেশে হোম ডেলিভারি</li>
                <li>💵 ক্যাশ অন ডেলিভারি</li>
                @if ($freeAbove > 0)
                    <li class="hidden md:block">🎁 ৳{{ number_format($freeAbove) }}+ অর্ডারে ফ্রি ডেলিভারি</li>
                @endif
            </ul>

            <div class="hidden sm:flex items-center gap-5 shrink-0">
                <a href="{{ route('orders.track') }}" class="hover:underline">📦 অর্ডার ট্র্যাক করুন</a>
                @if ($storeEmail)
                    <a href="mailto:{{ $storeEmail }}" class="hidden lg:inline hover:underline">✉️ {{ $storeEmail }}</a>
                @endif
            </div>
        </div>
    </div>

    <x-shop.scroller placement="top" />
    
    {{-- ══ Main header ═══════════════════════════════════════════════ --}}
    <header class="{{ $isOcean ? 'glass-water !border-x-0 !border-t-0' : 'bg-white/95 backdrop-blur-md border-b border-gray-200' }} sticky top-0 z-40 transition-shadow duration-300"
            :class="scrolled ? 'shadow-lg' : 'shadow-sm'">

        <div class="hd-accent"></div>

        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Row 1: menu · logo · search · actions --}}
            <div class="flex items-center gap-3 lg:gap-6 transition-all duration-300"
                 :class="scrolled ? 'h-16' : 'h-[68px] lg:h-[88px]'">

                {{-- Mobile hamburger --}}
                <button type="button" @click="sidebarOpen = true"
                        class="lg:hidden -ml-2 w-11 h-11 shrink-0 flex items-center justify-center rounded-xl text-gray-800 hover:bg-primary-500/10 hover:text-primary-600 transition"
                        aria-label="Open menu">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16"/></svg>
                </button>

                {{-- Desktop: categories button (only while scrolled, when the menu row is collapsed) --}}
                <button type="button" @click="sidebarOpen = true"
                        x-show="scrolled" x-cloak style="display: none;"
                        class="hidden lg:inline-flex items-center gap-2 h-11 px-4 rounded-full bg-primary-600 hover:bg-primary-700 text-white text-[15px] font-bold shadow-sm transition shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    Categories
                </button>

                {{-- Logo (+ optional shop name from Admin → Settings) --}}
                <a href="{{ route('home') }}"
                   class="shop-logo-link {{ $showHeaderName ? 'has-name' : '' }} flex items-center gap-2.5 min-w-0 shrink">
                    @if ($storeLogo)
                        <img src="{{ Storage::url($storeLogo) }}" alt="{{ $storeName }}"
                             height="48"
                             class="object-contain shrink-0 transition-all duration-300"
                             :class="scrolled ? 'h-8 lg:h-9' : 'h-9 sm:h-11 lg:h-12'">
                        @if ($showHeaderName)
                            <span class="shop-name shop-name--header text-gray-800 {{ $nameDesktop ? '' : 'shop-name--no-desktop' }} {{ $nameMobile ? '' : 'shop-name--no-mobile' }}"
                                  :class="{ 'is-scrolled': scrolled }">{{ $storeName }}</span>
                        @endif
                    @else
                        <span class="font-extrabold tracking-tight text-primary-700 truncate transition-all duration-300"
                              :class="scrolled ? 'text-xl lg:text-2xl' : 'text-2xl lg:text-3xl'">{{ $storeName }}</span>
                    @endif
                </a>

                {{-- Desktop search (always visible, stays while scrolling) --}}
                <div class="hidden lg:flex flex-1 justify-center items-center px-2 xl:px-6" wire:ignore>
                    <div class="w-full max-w-3xl">
                        @livewire('shop.global-search')
                    </div>
                </div>

                {{-- Actions --}}
                <div class="ml-auto flex items-center gap-2 sm:gap-3 shrink-0">

                    {{-- Call to order (icon only on mobile / laptop, full pill on xl screens) --}}
                    @if ($storePhone)
                        <a href="tel:{{ $storePhone }}" aria-label="Call {{ $storePhone }}"
                           class="flex items-center gap-3 shrink-0 rounded-full xl:pr-5 xl:border xl:border-gray-200 xl:hover:border-emerald-400 xl:hover:bg-emerald-500/10 transition">
                            <span class="hd-ring flex items-center justify-center w-11 h-11 rounded-full bg-emerald-500 text-white shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            </span>
                            <span class="hidden xl:block leading-tight">
                                <span class="block text-[12px] font-medium text-gray-600">অর্ডার করতে কল করুন</span>
                                <span class="block text-[16px] font-extrabold tracking-tight text-gray-800">{{ $storePhone }}</span>
                            </span>
                        </a>
                    @endif

                    {{-- WhatsApp (only if a number is saved in Settings) --}}
                    @if ($whatsappNum)
                        <a href="https://wa.me/{{ $whatsappNum }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"
                           class="hidden lg:flex w-11 h-11 items-center justify-center rounded-full bg-[#25D366] text-white shadow-sm hover:brightness-110 transition shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                        </a>
                    @endif

                    {{-- Account (desktop; mobile uses the bottom bar) --}}
                    <a href="{{ $accountUrl }}"
                       class="hidden lg:flex items-center gap-3 shrink-0 rounded-full xl:pr-3 hover:bg-primary-500/10 transition"
                       title="{{ auth()->check() ? 'My Dashboard' : 'Login' }}">
                        <span class="flex items-center justify-center w-11 h-11 rounded-full border border-gray-200 text-gray-800">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <span class="hidden xl:block leading-tight">
                            <span class="block text-[12px] font-medium text-gray-600">{{ auth()->check() ? 'Welcome back' : 'Hello, Guest' }}</span>
                            <span class="block text-[15px] font-bold text-gray-800">{{ auth()->check() ? 'My Account' : 'Login' }}</span>
                        </span>
                    </a>

                    {{-- Cart --}}
                    <a href="{{ $fullCheckout ? route('cart') : '#' }}"
                       @unless ($fullCheckout) @click.prevent="quickCheckoutOpen = true" @endunless
                       aria-label="Cart"
                       class="flex items-center gap-2 h-11 px-3 sm:px-5 rounded-full bg-primary-600 hover:bg-primary-700 text-white text-[15px] font-bold shadow-sm hover:shadow-md transition shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        <span class="hidden sm:inline">Cart</span>
                        <span class="min-w-[22px] h-[22px] px-1 rounded-full bg-white text-primary-700 text-[12px] font-extrabold flex items-center justify-center">
                            @livewire('shop.cart-count')
                        </span>
                    </a>
                </div>
            </div>

            {{-- Row 2 (mobile): search bar. Visible at top of page; reopened by the bottom-bar Search button --}}
            <div x-show="!scrolled || mobileSearchOpen"
                 x-transition.opacity.duration.200ms
                 class="lg:hidden pb-3"
                 wire:ignore>
                @livewire('shop.global-search', ['key' => 'mobile-search'])
            </div>
        </div>

        {{-- Row 2 (desktop): category menu. Collapses while scrolled --}}
        <div class="hidden lg:block border-t border-gray-100"
             x-show="!scrolled"
             x-transition.opacity.duration.200ms>
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
                <nav class="flex items-stretch gap-7 h-[52px]" aria-label="Main">

                    <button type="button" @click="sidebarOpen = true"
                            class="self-center inline-flex items-center gap-2.5 h-10 px-5 rounded-full bg-primary-600 hover:bg-primary-700 text-white text-[15px] font-bold shadow-sm transition shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        All Categories
                    </button>

                    <a href="{{ route('home') }}"
                       class="hd-link {{ request()->routeIs('home') ? 'is-active text-primary-600' : 'text-gray-600 hover:text-primary-600' }}">Home</a>

                    {{-- Menu categories (Admin → Categories → Show on Menu) --}}
                    @foreach ($menuCategories as $menuCat)
                        @php $catActive = request()->is('category/' . $menuCat->slug); @endphp

                        @if ($menuCat->menuChildren->isNotEmpty())
                            <div class="relative flex items-stretch"
                                 x-data="{ open: false }"
                                 @mouseenter="open = true"
                                 @mouseleave="open = false"
                                 @click.outside="open = false"
                                 @keydown.escape="open = false">

                                <a href="{{ route('category', $menuCat->slug) }}"
                                   class="hd-link {{ $catActive ? 'is-active text-primary-600' : 'text-gray-600 hover:text-primary-600' }}">
                                    {{ $menuCat->name }}
                                </a>
                                <button type="button" @click.prevent="open = !open"
                                        class="self-center -mr-1 ml-1 p-1 text-gray-600 hover:text-primary-600 transition"
                                        :aria-expanded="open ? 'true' : 'false'"
                                        aria-label="Show {{ $menuCat->name }} subcategories">
                                    <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                </button>

                                <div x-show="open" x-cloak style="display: none;"
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100"
                                     x-transition:leave-end="opacity-0"
                                     class="absolute left-0 top-full z-50">
                                    <ul class="min-w-[240px] py-2 rounded-2xl shadow-xl {{ $isOcean ? 'glass-water' : 'bg-white border border-gray-100' }}">
                                        @foreach ($menuCat->menuChildren as $menuSub)
                                            <li>
                                                <a href="{{ route('category', $menuSub->slug) }}"
                                                   class="flex items-center gap-2 mx-2 px-3 py-2.5 rounded-xl text-[15px] font-medium text-gray-600 transition {{ $isOcean ? 'hover:bg-white/10' : 'hover:bg-primary-50 hover:text-primary-700' }}">
                                                    {{ $menuSub->name }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @else
                            <a href="{{ route('category', $menuCat->slug) }}"
                               class="hd-link {{ $catActive ? 'is-active text-primary-600' : 'text-gray-600 hover:text-primary-600' }}">
                                {{ $menuCat->name }}
                            </a>
                        @endif
                    @endforeach

                    <a href="{{ route('shop') }}"
                       class="hd-link {{ request()->routeIs('shop') ? 'is-active text-primary-600' : 'text-gray-600 hover:text-primary-600' }}">Shop</a>

                    {{-- Right side --}}
                    <div class="ml-auto flex items-stretch gap-6">
                        <a href="{{ route('orders.track') }}"
                           class="hd-link {{ request()->routeIs('orders.track') ? 'is-active text-primary-600' : 'text-gray-600 hover:text-primary-600' }}">Track Order</a>

                        <a href="{{ route('flash-sale') }}"
                           class="hd-flash self-center inline-flex items-center gap-1.5 h-10 px-5 rounded-full text-white text-[15px] font-bold shadow-sm hover:shadow-md hover:-translate-y-px transition">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            Flash Sale
                        </a>
                    </div>
                </nav>
            </div>
        </div>
    </header>

        {{-- ══ Category drawer ═══════════════════════════════════════════ --}}
    @php
        $sidebarCategories = \App\Models\Category::parents()
            ->active()
            ->with(['children' => fn ($q) => $q->active()])
            ->get();
    @endphp

    <div x-show="sidebarOpen" style="display: none;"
         x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen)"
         @keydown.escape.window="sidebarOpen = false"
         role="dialog" aria-modal="true" aria-label="Categories">

        {{-- Backdrop --}}
        <div x-show="sidebarOpen"
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[54] bg-black/55 backdrop-blur-sm"
             @click="sidebarOpen = false"></div>

        {{-- Panel --}}
        <aside x-show="sidebarOpen"
               id="site-sidebar"
               x-transition:enter="transition ease-out duration-300 transform"
               x-transition:enter-start="-translate-x-full"
               x-transition:enter-end="translate-x-0"
               x-transition:leave="transition ease-in duration-200 transform"
               x-transition:leave-start="translate-x-0"
               x-transition:leave-end="-translate-x-full"
               class="fixed inset-y-0 left-0 z-[55] flex w-[88vw] max-w-[360px] flex-col shadow-2xl {{ $isOcean ? 'glass-water' : 'bg-white' }}">

            {{-- Header: brand + close + account --}}
            <div class="shrink-0 bg-gradient-to-br from-primary-800 via-primary-700 to-primary-600 px-5 pt-5 pb-5 text-white">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('home') }}" class="min-w-0" @click="sidebarOpen = false">
                        @if ($storeLogo)
                            <span class="inline-flex items-center rounded-xl bg-white px-3 py-1.5 shadow-sm">
                                <img src="{{ Storage::url($storeLogo) }}" alt="{{ $storeName }}" class="h-8 max-w-[170px] object-contain">
                            </span>
                        @else
                            <span class="block truncate text-2xl font-extrabold tracking-tight">{{ $storeName }}</span>
                        @endif
                    </a>
                    <button type="button" @click="sidebarOpen = false"
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/15 transition hover:bg-white/25"
                            aria-label="Close menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Account card --}}
                <div class="mt-4 rounded-2xl bg-white/12 p-3 ring-1 ring-white/20">
                    @auth
                        <a href="{{ $accountUrl }}" class="flex items-center gap-3" @click="sidebarOpen = false">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-lg font-extrabold text-primary-700">
                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name ?? 'U', 0, 1)) }}
                            </span>
                            <span class="min-w-0 flex-1 leading-tight">
                                <span class="block text-[13px] text-white/80">স্বাগতম</span>
                                <span class="block truncate text-[16px] font-bold">{{ auth()->user()->name }}</span>
                            </span>
                            <svg class="h-5 w-5 shrink-0 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @else
                        <p class="mb-2.5 text-[14px] font-medium text-white/90">লগইন করে অর্ডার ট্র্যাক করুন ও দ্রুত কেনাকাটা করুন</p>
                        <div class="grid grid-cols-2 gap-2.5">
                            <a href="{{ route('login') }}" @click="sidebarOpen = false"
                               class="flex h-11 items-center justify-center rounded-xl bg-white text-[15px] font-bold text-primary-700 transition hover:bg-primary-50">
                                লগইন
                            </a>
                            <a href="{{ route('register') }}" @click="sidebarOpen = false"
                               class="flex h-11 items-center justify-center rounded-xl border border-white/60 text-[15px] font-bold text-white transition hover:bg-white/15">
                                রেজিস্টার
                            </a>
                        </div>
                    @endauth
                </div>
            </div>

            {{-- Scrollable body --}}
            <div class="sidebar-scroll flex-1 overflow-y-auto"
                 x-data="{
                     q: '',
                     get none() {
                         const t = this.q.trim().toLowerCase();
                         if (!t) return false;
                         return ![...this.$refs.list.children].some(li => (li.dataset.name || '').includes(t));
                     }
                 }"
                 x-init="$watch('sidebarOpen', v => { if (!v) q = '' })">

                {{-- Quick tiles --}}
                <div class="grid grid-cols-2 gap-3 p-4">
                    <a href="{{ route('home') }}" @click="sidebarOpen = false"
                       class="flex items-center gap-3 rounded-2xl border border-gray-100 bg-gray-50 px-3 py-3 transition hover:border-primary-200 hover:bg-primary-50">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-xl shadow-sm">🏠</span>
                        <span class="text-[15px] font-bold text-gray-800">Home</span>
                    </a>
                    <a href="{{ route('flash-sale') }}" @click="sidebarOpen = false"
                       class="flex items-center gap-3 rounded-2xl bg-gradient-to-br from-orange-500 to-red-500 px-3 py-3 text-white shadow-sm transition hover:shadow-md">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/25 text-xl">⚡</span>
                        <span class="text-[15px] font-bold">Flash Sale</span>
                    </a>
                    <a href="{{ route('shop') }}" @click="sidebarOpen = false"
                       class="flex items-center gap-3 rounded-2xl border border-gray-100 bg-gray-50 px-3 py-3 transition hover:border-primary-200 hover:bg-primary-50">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-xl shadow-sm">🛍️</span>
                        <span class="text-[15px] font-bold text-gray-800">All Products</span>
                    </a>
                    <a href="{{ route('orders.track') }}" @click="sidebarOpen = false"
                       class="flex items-center gap-3 rounded-2xl border border-gray-100 bg-gray-50 px-3 py-3 transition hover:border-primary-200 hover:bg-primary-50">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-xl shadow-sm">📦</span>
                        <span class="text-[15px] font-bold text-gray-800">Track Order</span>
                    </a>
                </div>

                {{-- Categories --}}
                <div class="px-4 pb-6">
                    <div class="mb-3 flex items-baseline justify-between">
                        <h3 class="text-[17px] font-extrabold text-gray-800">ক্যাটেগরি</h3>
                        <span class="text-[13px] font-semibold text-gray-500">{{ $sidebarCategories->count() }} টি</span>
                    </div>

                    {{-- Live filter --}}
                    <div class="relative mb-3">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="search" x-model="q" placeholder="ক্যাটেগরি খুঁজুন..."
                               class="h-12 w-full rounded-xl border border-gray-200 bg-gray-50 pl-11 pr-4 text-[16px] text-gray-800 placeholder-gray-400 transition focus:border-primary-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                    </div>

                    <ul x-ref="list" class="space-y-1.5">
                        @foreach ($sidebarCategories as $cat)
                            @php
                                $hasChildren = $cat->children->isNotEmpty();
                                $childActive = $cat->children->contains(fn ($c) => request()->is('category/' . $c->slug));
                                $isActive    = request()->is('category/' . $cat->slug);
                                $searchText  = \Illuminate\Support\Str::lower($cat->name . ' ' . $cat->children->pluck('name')->implode(' '));
                            @endphp

                            <li x-data="{ expanded: {{ $childActive || $isActive ? 'true' : 'false' }} }"
                                data-name="{{ $searchText }}"
                                x-show="!q.trim() || $el.dataset.name.includes(q.trim().toLowerCase())"
                                class="overflow-hidden rounded-2xl border transition {{ $isActive || $childActive ? 'border-primary-200 bg-primary-50/70' : 'border-gray-100 bg-white' }}">

                                <div class="flex items-center">
                                    <a href="{{ route('category', $cat->slug) }}" @click="sidebarOpen = false"
                                       class="group flex min-w-0 flex-1 items-center gap-3 px-3 py-2.5">
                                        @if ($cat->image)
                                            <img src="{{ asset('storage/' . $cat->image) }}" alt="{{ $cat->name }}" loading="lazy"
                                                 class="h-11 w-11 shrink-0 rounded-xl border border-gray-100 bg-white object-cover">
                                        @else
                                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary-100 text-[17px] font-extrabold text-primary-700">
                                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($cat->name, 0, 1)) }}
                                            </span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block truncate text-[16px] font-semibold leading-snug {{ $isActive ? 'text-primary-700' : 'text-gray-800 group-hover:text-primary-600' }} transition">{{ $cat->name }}</span>
                                            @if ($hasChildren)
                                                <span class="block text-[12px] font-medium text-gray-500">{{ $cat->children->count() }} টি সাব-ক্যাটেগরি</span>
                                            @endif
                                        </span>
                                    </a>

                                    @if ($hasChildren)
                                        <button type="button" @click.prevent="expanded = !expanded"
                                                class="mr-1.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-gray-500 transition hover:bg-primary-500/10 hover:text-primary-600"
                                                :aria-expanded="(expanded || q.trim()) ? 'true' : 'false'"
                                                aria-label="Toggle {{ $cat->name }} subcategories">
                                            <svg class="h-5 w-5 transition-transform duration-200" :class="{ 'rotate-180': expanded || q.trim() }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                    @else
                                        <span class="mr-4 text-gray-300">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                        </span>
                                    @endif
                                </div>

                                @if ($hasChildren)
                                    <ul x-show="expanded || q.trim()" x-collapse x-cloak style="display: none;"
                                        class="mx-4 mb-3 space-y-0.5 border-l-2 border-primary-200 pl-3">
                                        <li>
                                            <a href="{{ route('category', $cat->slug) }}" @click="sidebarOpen = false"
                                               class="flex min-h-[44px] items-center rounded-lg px-3 text-[15px] font-bold text-primary-600 transition hover:bg-primary-500/10">
                                                সব দেখুন →
                                            </a>
                                        </li>
                                        @foreach ($cat->children as $sub)
                                            @php $subActive = request()->is('category/' . $sub->slug); @endphp
                                            <li>
                                                <a href="{{ route('category', $sub->slug) }}" @click="sidebarOpen = false"
                                                   class="flex min-h-[44px] items-center rounded-lg px-3 text-[15px] font-medium transition {{ $subActive ? 'bg-primary-500/10 font-bold text-primary-700' : 'text-gray-600 hover:bg-primary-500/10 hover:text-primary-700' }}">
                                                    {{ $sub->name }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <p x-show="none" x-cloak style="display: none;" class="py-8 text-center text-[15px] font-medium text-gray-500">
                        কিছু পাওয়া যায়নি। অন্য নামে খুঁজুন।
                    </p>
                </div>
            </div>

            {{-- Footer: contact --}}
            <div class="shrink-0 border-t border-gray-200 p-4 {{ $isOcean ? 'glass-water-subtle' : 'bg-gray-50' }}">
                <p class="mb-2.5 text-[13px] font-semibold text-gray-500">সাহায্য লাগলে যোগাযোগ করুন</p>
                <div class="flex gap-2.5">
                    @if ($storePhone)
                        <a href="tel:{{ $storePhone }}"
                           class="flex h-12 min-w-0 flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-500 px-3 text-[15px] font-bold text-white shadow-sm transition hover:bg-emerald-600">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span class="truncate">{{ $storePhone }}</span>
                        </a>
                    @endif
                    @if ($whatsappNum)
                        <a href="https://wa.me/{{ $whatsappNum }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"
                           class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#25D366] text-white shadow-sm transition hover:brightness-110">
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                        </a>
                    @endif
                </div>
            </div>
        </aside>
    </div>

    {{-- Floating Quick Checkout Button (always visible, all pages, reactive) --}}
    @livewire('shop.quick-checkout-button')

    {{-- Quick Checkout Sidebar --}}
    <div x-show="quickCheckoutOpen" style="display: none;">
        {{-- Backdrop --}}
        <div x-show="quickCheckoutOpen"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-black/50 z-[60] backdrop-blur-sm"
             @click="quickCheckoutOpen = false"></div>

        {{-- Sidebar Panel --}}
        <div x-show="quickCheckoutOpen"
             x-transition:enter="transition ease-in-out duration-300 transform"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in-out duration-300 transform"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full"
             class="fixed inset-y-0 right-0 w-full sm:w-[400px] {{ $theme === 'ocean' ? 'glass-water' : 'bg-white' }} z-[60] flex flex-col shadow-2xl">
            @livewire('shop.quick-checkout')
        </div>
    </div>

    {{-- Dynamic Cart Toast Notification --}}
    <div x-data="{
            show: {{ session()->has('cart_success') ? 'true' : 'false' }},
            message: '{{ session('cart_success') ?? 'Item added to your cart!' }}'
         }"
        @cart-updated.window="
            show = true;
            message = 'Item added to your cart!';
            setTimeout(() => show = false, 3000);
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
            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
        </div>
        <span x-text="message"></span>
    </div>

    {{-- Page Content --}}
    <main>
        {{ $slot }}
    </main>

    {{-- Redesigned Lite Primary Footer --}}
    <footer class="{{ $theme === 'ocean' ? 'glass-water' : 'bg-primary-50 border-primary-100' }} text-gray-700 mt-16 font-sans rounded-t-[40px] relative border-t">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-6">

            {{-- Main 5-Column Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 lg:gap-6 mb-12">

                {{-- Column 1: Brand & About --}}
                <div class="lg:col-span-1">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 mb-4 group max-w-full">
                        @if($storeLogo)
                            <img src="{{ Storage::url($storeLogo) }}" alt="{{ $storeName }}" class="h-10 object-contain shrink-0 transition-transform group-hover:scale-105">
                            @if($showFooterName)
                                <span class="shop-name shop-name--footer line-clamp-2 text-primary-800 group-hover:text-primary-600 transition-colors">{{ $storeName }}</span>
                            @endif
                        @else
                            <span class="text-primary-800 font-extrabold text-3xl italic tracking-tight group-hover:text-primary-600 transition-colors">{{ $storeName }}</span>
                        @endif
                    </a>
                    <p class="text-sm text-gray-600 leading-relaxed mb-6 pe-4 font-medium">
                        {{ $storeSlogan }}<br><br>
                        We provide a premium online shopping experience offering a wide range of quality products with fast delivery across Bangladesh.
                    </p>

                    {{-- Dynamic Social Icons --}}
                    @php
                        $socialLinks = [
                            'facebook' => ['url' => \App\Models\Setting::get('facebook'), 'icon' => '<path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.469h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.469h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>'],
                            'instagram' => ['url' => \App\Models\Setting::get('instagram'), 'icon' => '<path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>'],
                            'twitter' => ['url' => \App\Models\Setting::get('twitter'), 'icon' => '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>'],
                            'youtube' => ['url' => \App\Models\Setting::get('youtube'), 'icon' => '<path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>'],
                        ];
                    @endphp
                    <div class="flex flex-wrap gap-3">
                        @foreach($socialLinks as $platform => $data)
                            @if($data['url'])
                                <a href="{{ $data['url'] }}" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-full bg-white border border-primary-200 flex items-center justify-center text-primary-600 hover:bg-primary-600 hover:text-white hover:border-primary-600 shadow-sm transition-all transform hover:-translate-y-1">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">{!! $data['icon'] !!}</svg>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Column 2: Quick Links --}}
                <div>
                    <h4 class="text-primary-900 font-extrabold mb-5 text-sm tracking-wider uppercase">Quick Links</h4>
                    <ul class="space-y-3 text-sm font-medium">
                        <li><a href="{{ route('shop') }}" class="hover:text-primary-600 transition-colors">All Products</a></li>
                        <li><a href="#" class="hover:text-primary-600 transition-colors">Campaigns</a></li>
                        <li><a href="#" class="hover:text-primary-600 transition-colors">Gallery</a></li>
                        <li><a href="{{ route('orders.track') }}" class="hover:text-primary-600 transition-colors">Track Order</a></li>
                        <li><a href="{{ route('policy.show', 'about-us') }}">About Us</a></li>
                        <li><a href="{{ route('policy.show', 'contact-us') }}">Contact Us</a></li>
                    </ul>
                </div>

                {{-- Column 3: My Account --}}
                <div>
                    <h4 class="text-primary-900 font-extrabold mb-5 text-sm tracking-wider uppercase">My Account</h4>
                    <ul class="space-y-3 text-sm font-medium">
                        <li><a href="{{ auth()->check() ? (auth()->user()->is_admin ? route('admin.dashboard') : route('customer.dashboard')) : route('login') }}" class="hover:text-primary-600 transition-colors">My Dashboard</a></li>
                        <li><a href="#" class="hover:text-primary-600 transition-colors">My Orders</a></li>
                        @if ($fullCheckout)
                            <li><a href="{{ route('cart') }}" class="hover:text-primary-600 transition-colors">Shopping Cart</a></li>
                        @endif
                        @guest
                            <li><a href="{{ route('login') }}" class="hover:text-primary-600 transition-colors">Login</a></li>
                            <li><a href="{{ route('register') }}" class="hover:text-primary-600 transition-colors">Register</a></li>
                        @endguest
                    </ul>
                </div>

                {{-- Column 4: Pages --}}
                <div>
                    <h4 class="text-primary-900 font-extrabold mb-5 text-sm tracking-wider uppercase">Policies</h4>
                    <ul class="space-y-3 text-sm font-medium">
                        <li><a href="{{ route('policy.show', 'privacy-policy') }}" class="hover:text-primary-600 transition-colors">Privacy Policy</a></li>
                        <li><a href="{{ route('policy.show', 'return-policy') }}" class="hover:text-primary-600 transition-colors">Return & Refund Policy</a></li>
                        <li><a href="{{ route('policy.show', 'shipping-policy') }}" class="hover:text-primary-600 transition-colors">Shipping Policy</a></li>
                        <li><a href="{{ route('policy.show', 'terms-conditions') }}" class="hover:text-primary-600 transition-colors">Terms & Conditions</a></li>
                    </ul>
                </div>

                {{-- Column 5: Contact Info --}}
                <div>
                    <h4 class="text-primary-900 font-extrabold mb-5 text-sm tracking-wider uppercase">Contact Info</h4>
                    <ul class="space-y-4 text-sm font-medium">
                        <li class="flex items-start gap-3 group">
                            <svg class="w-5 h-5 text-primary-500 group-hover:text-primary-700 transition-colors shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span class="group-hover:text-primary-900 transition-colors">{{ $storeAddress }}</span>
                        </li>
                        <li class="flex items-center gap-3 group">
                            <svg class="w-5 h-5 text-primary-500 group-hover:text-primary-700 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <a href="tel:{{ $storePhone }}" class="group-hover:text-primary-900 transition-colors">{{ $storePhone }}</a>
                        </li>
                        <li class="flex items-center gap-3 group">
                            <svg class="w-5 h-5 text-primary-500 group-hover:text-primary-700 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <a href="mailto:{{ $storeEmail }}" class="group-hover:text-primary-900 transition-colors">{{ $storeEmail }}</a>
                        </li>
                        @if(\App\Models\Setting::get('whatsapp'))
                        <li class="flex items-center gap-3 group">
                            <svg class="w-5 h-5 text-primary-500 group-hover:text-primary-700 transition-colors shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                            <a href="https://wa.me/{{ str_replace(['+', '-', ' '], '', \App\Models\Setting::get('whatsapp')) }}" target="_blank" class="group-hover:text-primary-900 transition-colors">{{ \App\Models\Setting::get('whatsapp') }}</a>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>

            {{-- Payment Gateways Row --}}
            <div class="border-t border-primary-200/50 pt-8 pb-4">
                @php
                    $paymentMethods = [
                        [
                            'name' => 'bKash',
                            'image' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTANnfskizPpsud3n9FmkrBBIwxKxZdNqoSPA&s'
                        ],
                        [
                            'name' => 'Nagad',
                            'image' => 'https://download.logo.wine/logo/Nagad/Nagad-Logo.wine.png'
                        ],
                        [
                            'name' => 'Rocket',
                            'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/45/Rocket_mobile_banking_logo.svg/330px-Rocket_mobile_banking_logo.svg.png'
                        ],
                        [
                            'name' => 'Upay',
                            'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d5/Upay_logo.svg/500px-Upay_logo.svg.png'
                        ],
                        [
                            'name' => 'Visa',
                            'image' => 'https://download.logo.wine/logo/Visa_Inc./Visa_Inc.-Logo.wine.png'
                        ],
                        [
                            'name' => 'Mastercard',
                            'image' => 'https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg'
                        ],
                        [
                            'name' => 'SSLCommerz',
                            'image' => 'https://sslcommerz.com/wp-content/uploads/2021/11/logo.png'
                        ],
                        [
                            'name' => 'Cellfin',
                            'image' => 'https://i0.wp.com/www.bankingnewsbd.com/wp-content/uploads/2023/10/Islami-Bank-CellFin.jpg?fit=600%2C351&ssl=1'
                        ],
                    ];
                @endphp

                <div class="flex flex-wrap justify-center items-center gap-1.5 sm:gap-3">
    @foreach($paymentMethods as $payment)
        <div class="bg-white px-2 py-1.5 sm:px-3 sm:py-2 rounded-lg flex items-center justify-center border border-primary-100 min-w-[48px] sm:min-w-[60px] h-8 sm:h-10 hover:border-primary-300 shadow-sm transition-colors">
                            <img
                                src="{{ $payment['image'] }}"
                                alt="{{ $payment['name'] }} Logo"
                                class="h-full w-auto object-contain max-h-8 hover:scale-105 transition-transform duration-300"
                            >
                        </div>
                    @endforeach
                </div>

                <p class="text-center text-xs text-primary-800 mt-5 uppercase tracking-[0.25em] font-bold">
                    100% Secure Checkout
                </p>
            </div>

            {{-- Bottom Copyright Row --}}
            <div class="border-t border-primary-200/50 mt-6 pt-6 flex flex-col md:flex-row justify-between items-center gap-4 text-sm font-medium text-gray-500">
                <p>&copy; {{ date('Y') }} {{ $storeName }}. All Rights Reserved.</p>
                <p>Developed by <a href="https://jisan.openwindowbd.com" class="text-primary-600 hover:text-primary-800 font-bold transition-colors inline-flex items-center gap-1">Jisan Sheikh ↗</a></p>
            </div>
        </div>

        {{-- Scroll to top button --}}
        <button @click="window.scrollTo({top: 0, behavior: 'smooth'})"
                class="absolute bottom-6 right-6 lg:bottom-10 lg:right-10 w-12 h-12 bg-primary-600 hover:bg-primary-700 text-white rounded-full flex items-center justify-center transition-all transform hover:-translate-y-1 shadow-lg shadow-primary-900/30">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
        </button>
    </footer>

    {{-- Mobile Bottom Sticky Menu --}}
    <nav id="mobile-bottom-nav" class="lg:hidden fixed bottom-0 left-0 w-full {{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-primary-500' }} text-white z-50 shadow-[0_-4px_10px_rgba(0,0,0,0.1)]">
        <div class="flex justify-between items-center px-2 py-1">
            <a href="{{ route('home') }}" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span class="text-[10px] mt-1 font-semibold tracking-wide">HOME</span>
            </a>
            <button @click="sidebarOpen = true" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                <span class="text-[10px] mt-1 font-semibold tracking-wide">MENU</span>
            </button>
            <a href="{{ $fullCheckout ? route('cart') : '#' }}"
               @unless ($fullCheckout) @click.prevent="quickCheckoutOpen = true" @endunless
               class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition relative">
                <div class="relative">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    <div class="absolute -top-1.5 -right-2.5 bg-gray-900 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center border border-primary-500 px-1">
                        @livewire('shop.cart-count')
                    </div>
                </div>
                <span class="text-[10px] mt-1 font-semibold tracking-wide">CART</span>
            </a>
            <button @click="mobileSearchOpen = !mobileSearchOpen; window.scrollTo({top: 0, behavior: 'smooth'})" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span class="text-[10px] mt-1 font-semibold tracking-wide">SEARCH</span>
            </button>
            <a href="{{ auth()->check() ? (auth()->user()->is_admin ? route('admin.dashboard') : route('customer.dashboard')) : route('login') }}" class="flex flex-col items-center justify-center w-full py-2 hover:bg-white/10 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span class="text-[10px] mt-1 font-semibold tracking-wide">ACCOUNT</span>
            </a>
        </div>
    </nav>

    <livewire:shop.variant-picker />

    <x-visitor-tracker />

    @livewireScripts
    @stack('scripts')  {{-- ← add this --}}

    <script>
        (function () {
            var SHOW_DELAY = 200;   // ms: navigation must take longer than this before the skeleton shows
            var FAILSAFE   = 4000;  // ms: the loader never stays longer than this on first load

            function el() { return document.getElementById('page-loader'); }

            // Place the overlay below the sticky header and above the mobile bottom bar
            function measure() {
                var l = el();
                if (!l) return;
                var header = document.querySelector('body > header');
                var nav    = document.getElementById('mobile-bottom-nav');
                var top    = header ? Math.max(0, Math.round(header.getBoundingClientRect().bottom)) : 0;
                var bottom = (nav && getComputedStyle(nav).display !== 'none') ? nav.offsetHeight : 0;
                l.style.setProperty('--pl-top', top + 'px');
                l.style.setProperty('--pl-bottom', bottom + 'px');
            }

            // Which skeleton belongs to a URL (map comes from the #pl-routes JSON)
            function pick(url) {
                var routes = { exact: {}, prefix: {} };
                try { routes = JSON.parse(document.getElementById('pl-routes').textContent); } catch (e) {}
                try {
                    var path = new URL(url, location.href).pathname.replace(/\/+$/, '') || '/';
                    if (routes.exact[path]) return routes.exact[path];
                    for (var p in routes.prefix) {
                        if (path.indexOf(p) === 0) return routes.prefix[p];
                    }
                } catch (e) {}
                return 'generic';
            }

            function hide(instant) {
                var l = el();
                clearTimeout(window.__plDelay);
                clearTimeout(window.__plFail);
                if (!l) return;
                l.style.transition = instant ? 'none' : '';
                l.classList.add('is-hidden');
                window.__plShown = false;
            }

            function show(skel) {
                var l = el();
                if (!l) return;
                measure();
                l.style.transition = '';
                l.setAttribute('data-skel', skel);
                l.classList.remove('is-hidden');
                window.__plShown = true;
                clearTimeout(window.__plFail);
                window.__plFail = setTimeout(function () { hide(false); }, 8000);
            }

            // Document-level listeners are bound once per browser session
            var first = !window.__plBound;
            if (first) {
                window.__plBound = true;

                window.addEventListener('load', function () { hide(false); });
                window.addEventListener('resize', function () {
                    var l = el();
                    if (l && !l.classList.contains('is-hidden')) measure();
                });

                document.addEventListener('livewire:navigate', function (e) {
                    var skel = pick(e.detail && e.detail.url);
                    clearTimeout(window.__plDelay);
                    window.__plDelay = setTimeout(function () { show(skel); }, SHOW_DELAY);
                });

                document.addEventListener('livewire:navigated', function () {
                    var l = el();
                    if (l && !l.classList.contains('is-hidden')) hide(!window.__plShown);
                    else clearTimeout(window.__plDelay);
                });
            }

            // Runs on the first load AND again after every wire:navigate body swap
            measure();
            if (first) {
                window.__plFail = setTimeout(function () { hide(false); }, FAILSAFE);
                if (document.readyState === 'complete') hide(false);
            } else {
                hide(!window.__plShown);
            }
        })();
    </script>

    @if($theme === 'ocean')
    <script>
        (function () {
            var video = document.getElementById('theme-bg-video');
            if (!video) return;

            var videoUrl   = @json($themeVideoUrl);
            var isDesktop  = window.matchMedia('(min-width: 1024px)').matches;

            // Mobile, or no video uploaded yet: keep the poster image only.
            if (!isDesktop || !videoUrl) return;

            var source = document.createElement('source');
            source.src = videoUrl;
            source.type = 'video/mp4';
            video.appendChild(source);

            video.addEventListener('loadeddata', function () {
                video.classList.add('is-ready');
            });
            video.addEventListener('error', function () {
                video.classList.remove('is-ready'); // silently stay on the poster
            });

            video.load();
            video.play().catch(function () {
                // Autoplay blocked — poster stays visible, no error surfaced to the visitor.
            });
        })();
    </script>
    @endif
</body>
</html>
@endif
