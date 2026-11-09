<div>
@if (\App\Models\Setting::get('store_theme', 'indigo') === 'caravan')
    @include('livewire.shop.themes.caravan.home')
@elseif (\App\Models\Setting::get('store_theme', 'indigo') === 'glass')
    @include('livewire.shop.themes.glass.home')
@else
<div>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        .scrollbar-none::-webkit-scrollbar { display: none; }
        .scrollbar-none { -ms-overflow-style: none; scrollbar-width: none; }

        /* Ken-Burns style slow zoom on the active hero slide */
        @keyframes hm-zoom { from { transform: scale(1); } to { transform: scale(1.06); } }
        .hm-zoom { animation: hm-zoom 6s ease-out forwards; }

        @media (prefers-reduced-motion: reduce) {
            .hm-zoom { animation: none; }
        }
    </style>

    @php
        // Same setting key used by the layout and the product card partial.
        $theme   = \App\Models\Setting::get('store_theme', 'indigo');
        $isOcean = $theme === 'ocean';

        // Shared class helpers (keeps Ocean Glass working everywhere)
        $card  = $isOcean ? 'glass-water-subtle' : 'bg-white border border-gray-100';
        $title = $isOcean ? 'text-luminous text-white' : 'text-gray-900';
        $muted = $isOcean ? 'text-white/70' : 'text-gray-500';
        $pill  = $isOcean
            ? 'border border-white/30 text-white hover:bg-white/10'
            : 'border border-gray-200 bg-white text-gray-700 hover:border-primary-300 hover:text-primary-600';

        $freeAbove   = (float) \App\Models\Setting::get('free_shipping_above', 0);
        $storePhone  = (string) \App\Models\Setting::get('store_phone', '');
        $whatsappNum = preg_replace('/\D/', '', (string) \App\Models\Setting::get('whatsapp', ''));

        // Banners
        $activeBanners = $banners->where('is_active', true)->sortBy('sort_order')->values();
        $sliderBanners = $activeBanners->where('banner_type', 'slider')->values();
        $sides         = $activeBanners->where('banner_type', 'side')->values()->take(2);
        $hasSide       = $sides->isNotEmpty();
    @endphp

    {{-- ══ 1. Hero ═══════════════════════════════════════════════════ --}}
    <section class="{{ $isOcean ? '' : 'bg-white' }} pt-3 pb-1">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid gap-3 lg:gap-4 lg:h-[480px] {{ $hasSide ? 'lg:grid-cols-4' : '' }}">

                {{-- Slider --}}
                <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gray-800 group lg:h-full {{ $hasSide ? 'lg:col-span-3' : '' }}"
                     x-data="{
                        current: 0,
                        total: {{ max($sliderBanners->count(), 1) }},
                        timer: null,
                        x0: 0,
                        start() { if (this.total > 1) { this.stop(); this.timer = setInterval(() => this.next(), 5500); } },
                        stop()  { clearInterval(this.timer); },
                        next()  { this.current = (this.current + 1) % this.total; },
                        prev()  { this.current = (this.current - 1 + this.total) % this.total; },
                        go(i)   { this.current = i; },
                        swipe(e) {
                            const d = e.changedTouches[0].clientX - this.x0;
                            if (Math.abs(d) > 40) { d < 0 ? this.next() : this.prev(); }
                            this.start();
                        }
                     }"
                     x-init="start()"
                     @mouseenter="stop()"
                     @mouseleave="start()"
                     @touchstart.passive="x0 = $event.touches[0].clientX; stop()"
                     @touchend="swipe($event)">

                    {{-- Mobile height spacer (desktop height comes from the grid) --}}
                    <div class="lg:hidden" style="padding-bottom: 52%;"></div>

                    @forelse ($sliderBanners as $i => $banner)
                        @php $bannerImg = $banner->getFirstMediaUrl('banners'); @endphp
                        <div x-show="current === {{ $i }}"
                             x-transition:enter="transition-opacity duration-700 ease-in-out"
                             x-transition:enter-start="opacity-0"
                             x-transition:enter-end="opacity-100"
                             x-transition:leave="transition-opacity duration-700 ease-in-out"
                             x-transition:leave-start="opacity-100"
                             x-transition:leave-end="opacity-0"
                             @if ($i !== 0) style="display: none;" @endif
                             class="absolute inset-0">

                            @if ($bannerImg)
                                <img src="{{ $bannerImg }}" alt="{{ $banner->title }}"
                                     @if ($i > 0) loading="lazy" @endif
                                     class="absolute inset-0 w-full h-full object-cover object-center"
                                     :class="{ 'hm-zoom': current === {{ $i }} }">
                            @endif

                            @if ($banner->title || $banner->link_url)
                                <div class="absolute inset-0 bg-gradient-to-r from-black/65 via-black/20 to-transparent flex items-center px-5 sm:px-10 lg:px-14">
                                    <div class="text-white max-w-[75%] sm:max-w-lg">
                                        @if ($banner->title)
                                            <h2 class="text-xl sm:text-3xl lg:text-5xl font-extrabold leading-tight drop-shadow-lg line-clamp-3">
                                                {{ $banner->title }}
                                            </h2>
                                        @endif
                                        @if ($banner->link_url)
                                            <a href="{{ $banner->link_url }}"
                                               class="mt-3 sm:mt-6 inline-flex items-center gap-2 h-10 sm:h-12 px-5 sm:px-8 rounded-full bg-white text-gray-900 text-sm sm:text-base font-bold shadow-lg hover:bg-primary-600 hover:text-white transition">
                                                এখনই কিনুন
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-primary-800 via-primary-700 to-gray-900">
                            <div class="text-center text-white px-6">
                                <h2 class="text-2xl sm:text-4xl lg:text-5xl font-extrabold mb-3">আমাদের শপে স্বাগতম</h2>
                                <p class="text-primary-100 text-base sm:text-lg mb-6">সেরা দামে মানসম্মত পণ্য, সারা বাংলাদেশে হোম ডেলিভারি।</p>
                                <a href="{{ route('shop') }}"
                                   class="inline-flex items-center h-12 px-8 rounded-full bg-white text-primary-700 text-base font-bold shadow-lg hover:bg-gray-100 transition">
                                    পণ্য দেখুন
                                </a>
                            </div>
                        </div>
                    @endforelse

                    @if ($sliderBanners->count() > 1)
                        {{-- Dots --}}
                        <div class="absolute bottom-3 sm:bottom-5 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2 rounded-full bg-black/25 px-3 py-1.5 backdrop-blur-sm">
                            @foreach ($sliderBanners as $i => $b)
                                <button type="button" @click="go({{ $i }})" aria-label="Slide {{ $i + 1 }}"
                                        class="rounded-full transition-all duration-300 focus:outline-none"
                                        :class="current === {{ $i }} ? 'w-7 h-2.5 bg-white' : 'w-2.5 h-2.5 bg-white/50 hover:bg-white/80'"></button>
                            @endforeach
                        </div>

                        {{-- Arrows (desktop) --}}
                        <button type="button" @click="prev()" aria-label="Previous"
                                class="hidden sm:flex absolute left-4 top-1/2 -translate-y-1/2 z-20 w-11 h-11 items-center justify-center rounded-full bg-white/90 text-gray-800 shadow-lg opacity-0 group-hover:opacity-100 hover:bg-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" @click="next()" aria-label="Next"
                                class="hidden sm:flex absolute right-4 top-1/2 -translate-y-1/2 z-20 w-11 h-11 items-center justify-center rounded-full bg-white/90 text-gray-800 shadow-lg opacity-0 group-hover:opacity-100 hover:bg-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    @endif
                </div>

                {{-- Side banners: 2-up row on mobile, stacked column on desktop --}}
                @if ($hasSide)
                    <div class="grid {{ $sides->count() > 1 ? 'grid-cols-2' : 'grid-cols-1' }} gap-3 lg:flex lg:flex-col lg:gap-4">
                        @foreach ($sides as $sideBanner)
                            @php $sideImg = $sideBanner->getFirstMediaUrl('banners'); @endphp
                            <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl {{ $isOcean ? 'glass-water-subtle' : 'bg-gray-100' }} group lg:flex-1">
                                <div class="lg:hidden" style="padding-bottom: 70%;"></div>

                                @if ($sideImg)
                                    <img src="{{ $sideImg }}" alt="{{ $sideBanner->title }}" loading="lazy"
                                         class="absolute inset-0 w-full h-full object-cover object-center transition-transform duration-500 group-hover:scale-105">
                                @endif

                                @if ($sideBanner->title)
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent flex flex-col justify-end p-3 sm:p-5">
                                        <h3 class="text-white font-extrabold text-sm sm:text-lg leading-snug drop-shadow line-clamp-2">{{ $sideBanner->title }}</h3>
                                        @if ($sideBanner->link_url)
                                            <span class="mt-2 self-start rounded-full bg-white px-3.5 py-1 text-xs sm:text-sm font-bold text-gray-900 shadow">দেখুন →</span>
                                        @endif
                                    </div>
                                @endif

                                @if ($sideBanner->link_url)
                                    <a href="{{ $sideBanner->link_url }}" class="absolute inset-0 z-10" aria-label="{{ $sideBanner->title ?: 'View' }}"></a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ══ 2. Trust strip ════════════════════════════════════════════ --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 mt-4">
        <div class="{{ $card }} rounded-2xl shadow-sm overflow-hidden grid grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['icon' => 'ti-truck-delivery', 'title' => 'সারা দেশে হোম ডেলিভারি', 'sub' => $freeAbove > 0 ? '৳' . number_format($freeAbove) . '-এর বেশি অর্ডারে ফ্রি' : 'দ্রুত ও নির্ভরযোগ্য ডেলিভারি', 'color' => 'text-blue-600',   'bg' => 'bg-blue-50'],
                ['icon' => 'ti-cash',            'title' => 'ক্যাশ অন ডেলিভারি',      'sub' => 'পণ্য হাতে পেয়ে টাকা দিন',                                                                              'color' => 'text-emerald-600', 'bg' => 'bg-emerald-50'],
                ['icon' => 'ti-refresh',         'title' => 'সহজ রিটার্ন',             'sub' => '৭ দিনের রিটার্ন পলিসি',                                                                                 'color' => 'text-violet-600', 'bg' => 'bg-violet-50'],
                ['icon' => 'ti-headset',         'title' => 'সাপোর্ট',                  'sub' => 'যেকোনো সময় কল করুন',                                                                                   'color' => 'text-amber-600',  'bg' => 'bg-amber-50'],
            ] as $i => $badge)
                <div class="flex items-center gap-3 px-4 sm:px-5 py-4 sm:py-5
                            {{ $i % 2 === 0 ? ($isOcean ? 'border-r border-white/15' : 'border-r border-gray-100') : '' }}
                            {{ $i === 1 ? ($isOcean ? 'lg:border-r lg:border-white/15' : 'lg:border-r lg:border-gray-100') : '' }}
                            {{ $i >= 2 ? ($isOcean ? 'border-t border-white/15 lg:border-t-0' : 'border-t border-gray-100 lg:border-t-0') : '' }}">
                    <div class="w-11 h-11 sm:w-12 sm:h-12 shrink-0 rounded-xl {{ $badge['bg'] }} flex items-center justify-center">
                        <i class="ti {{ $badge['icon'] }} {{ $badge['color'] }} text-2xl"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[14px] sm:text-[15px] font-bold leading-tight {{ $isOcean ? 'text-white' : 'text-gray-800' }}">{{ $badge['title'] }}</p>
                        <p class="text-[12px] sm:text-[13px] font-medium mt-0.5 leading-snug {{ $muted }}">{{ $badge['sub'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ══ 3. Categories ═════════════════════════════════════════════ --}}
    @if ($categories->isNotEmpty())
        <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-2">
            <div class="flex items-end justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold {{ $title }}">ক্যাটেগরি অনুযায়ী কিনুন</h2>
                    <div class="w-12 h-1 bg-primary-500 rounded-full mt-2"></div>
                </div>
                <a href="{{ route('shop') }}" class="shrink-0 inline-flex items-center gap-1 h-10 px-4 rounded-full text-sm font-bold transition {{ $pill }}">
                    সব দেখুন
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="relative" x-data="{ el: null }" x-init="el = $el.querySelector('.cat-scroll')">
                <button type="button" @click="el.scrollBy({ left: -320, behavior: 'smooth' })" aria-label="Previous categories"
                        class="hidden sm:flex absolute left-0 top-1/2 -translate-y-1/2 -translate-x-4 z-10 w-10 h-10 items-center justify-center rounded-full shadow-md transition {{ $isOcean ? 'glass-water-subtle text-white' : 'bg-white border border-gray-200 text-gray-600 hover:text-primary-600 hover:border-primary-300' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                </button>

                <div class="cat-scroll flex gap-3 sm:gap-4 overflow-x-auto scrollbar-none snap-x snap-mandatory -mx-4 px-4 sm:mx-0 sm:px-0 pb-2">
                    @foreach ($categories->whereNull('parent_id') as $cat)
                        @php
                            $img   = $cat->image ? Storage::url($cat->image) : null;
                            $count = ($cat->products_count ?? 0) + $cat->children->sum('products_count');
                        @endphp
                        <a href="{{ route('category', $cat->slug) }}"
                           class="group shrink-0 snap-start w-[104px] sm:w-[128px] flex flex-col items-center gap-2.5 rounded-2xl {{ $card }} px-2 py-4 hover:border-primary-300 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">

                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full overflow-hidden bg-primary-50 ring-2 ring-primary-100 group-hover:ring-primary-400 transition">
                                @if ($img)
                                    <img src="{{ $img }}" alt="{{ $cat->name }}" loading="lazy"
                                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-2xl font-extrabold text-primary-600">
                                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($cat->name, 0, 1)) }}
                                    </div>
                                @endif
                            </div>

                            <div class="text-center w-full">
                                <p class="text-[13px] sm:text-[15px] font-bold leading-tight line-clamp-2 transition-colors group-hover:text-primary-600 {{ $isOcean ? 'text-white/90' : 'text-gray-800' }}">{{ $cat->name }}</p>
                                @if ($count > 0)
                                    <p class="text-[12px] mt-1 {{ $isOcean ? 'text-white/50' : 'text-gray-400' }}">{{ $count }} টি পণ্য</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>

                <button type="button" @click="el.scrollBy({ left: 320, behavior: 'smooth' })" aria-label="Next categories"
                        class="hidden sm:flex absolute right-0 top-1/2 -translate-y-1/2 translate-x-4 z-10 w-10 h-10 items-center justify-center rounded-full shadow-md transition {{ $isOcean ? 'glass-water-subtle text-white' : 'bg-white border border-gray-200 text-gray-600 hover:text-primary-600 hover:border-primary-300' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </section>
    @endif

    {{-- ══ 4. Flash sale ═════════════════════════════════════════════ --}}
    @php $flashProducts = \App\Models\Product::with(['images', 'category'])->activeFlashSale()->where('is_active', true)->take(10)->get(); @endphp
    @if ($flashProducts->isNotEmpty())
        <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-2">
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-red-500 via-orange-500 to-amber-500 p-4 sm:p-6 lg:p-8 shadow-xl">
                <div class="pointer-events-none absolute -top-16 -right-16 w-64 h-64 rounded-full bg-white/10 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-20 -left-10 w-56 h-56 rounded-full bg-black/10 blur-2xl"></div>

                <div class="relative flex items-center justify-between gap-3 mb-5">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-2xl backdrop-blur-sm">⚡</span>
                        <div class="min-w-0">
                            <h2 class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xl sm:text-2xl font-extrabold text-white">
                                ফ্ল্যাশ সেল
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-red-600">
                                    <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> লাইভ
                                </span>
                            </h2>
                            <p class="text-sm font-medium text-white/90">সীমিত সময়ের বিশেষ অফার, স্টক শেষ হওয়ার আগেই কিনুন</p>
                        </div>
                    </div>
                    <a href="{{ route('flash-sale') }}"
                       class="shrink-0 inline-flex items-center gap-1 h-10 px-4 rounded-full bg-white text-sm font-bold text-red-600 shadow hover:bg-red-50 transition">
                        সব দেখুন
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                <div class="relative grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4">
                    @foreach ($flashProducts as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ══ 5. Featured products ══════════════════════════════════════ --}}
    @if ($featured->isNotEmpty())
        <section class="mt-8 py-8 {{ $isOcean ? '' : 'bg-gray-50 border-y border-gray-200/60' }}">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between gap-3 mb-5">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold {{ $title }}">জনপ্রিয় পণ্য</h2>
                        <div class="w-12 h-1 bg-primary-500 rounded-full mt-2"></div>
                    </div>
                    <a href="{{ route('shop') }}" class="shrink-0 inline-flex items-center gap-1 h-10 px-4 rounded-full text-sm font-bold transition {{ $pill }}">
                        সব দেখুন
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4">
                    @foreach ($featured as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ══ 6. Promo banner ═══════════════════════════════════════════ --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 {{ $featured->isNotEmpty() ? 'pt-0' : 'pt-8' }} pb-2 {{ $featured->isNotEmpty() ? 'mt-8' : '' }}">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-primary-800 via-primary-700 to-primary-600 p-6 sm:p-10 shadow-xl flex flex-col md:flex-row items-center justify-between gap-6 md:gap-10"
             x-data="{ copied: false }">
            <div class="pointer-events-none absolute -top-16 -right-16 w-64 h-64 rounded-full bg-white/5 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-16 -left-16 w-48 h-48 rounded-full bg-black/10 blur-2xl"></div>

            <div class="relative z-10 text-center md:text-left text-white max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/15 px-3.5 py-1.5 text-xs font-bold tracking-wide mb-4">
                    <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                    সীমিত সময়ের অফার
                </span>
                <h3 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold leading-tight mb-3">প্রথম অর্ডারেই ২০% ছাড়!</h3>
                <p class="text-primary-100 text-base">
                    চেকআউটে এই কোডটি ব্যবহার করুন:
                    <button type="button"
                            @click="navigator.clipboard && navigator.clipboard.writeText('WELCOME20'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="ml-1 inline-flex items-center gap-2 rounded-lg border border-dashed border-white/50 bg-white/15 px-3 py-1.5 text-sm font-extrabold tracking-widest text-white hover:bg-white/25 transition"
                            aria-label="Copy coupon code">
                        WELCOME20
                        <span class="text-xs font-semibold tracking-normal" x-text="copied ? '✓ কপি হয়েছে' : 'কপি'"></span>
                    </button>
                </p>
            </div>

            <a href="{{ route('shop') }}"
               class="relative z-10 shrink-0 inline-flex items-center gap-2 h-14 px-9 rounded-full bg-white text-primary-700 text-base font-extrabold shadow-lg hover:bg-gray-50 hover:shadow-xl transition">
                অফার দেখুন
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    </section>

    {{-- ══ 7. New arrivals ═══════════════════════════════════════════ --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-2">
        <div class="flex items-end justify-between gap-3 mb-5">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold {{ $title }}">নতুন পণ্য</h2>
                <div class="w-12 h-1 bg-primary-500 rounded-full mt-2"></div>
            </div>
            <a href="{{ route('shop') }}" class="shrink-0 inline-flex items-center gap-1 h-10 px-4 rounded-full text-sm font-bold transition {{ $pill }}">
                সব দেখুন
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4">
            @foreach ($newest as $product)
                @include('livewire.shop.partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>

    {{-- ══ 8. How to order ═══════════════════════════════════════════ --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-2">
        <div class="text-center mb-6">
            <h2 class="text-xl sm:text-2xl font-extrabold {{ $title }}">অর্ডার করবেন যেভাবে</h2>
            <p class="mt-1.5 text-[15px] font-medium {{ $muted }}">মাত্র ৩টি সহজ ধাপে, কোনো আগাম টাকা ছাড়াই</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach ([
                ['n' => '১', 'icon' => 'ti-shopping-cart',   'title' => 'পণ্য বেছে নিন',          'text' => 'পছন্দের পণ্যটি খুঁজে নিয়ে "অর্ডার করুন" বাটনে ক্লিক করুন।'],
                ['n' => '২', 'icon' => 'ti-edit',            'title' => 'নাম, ঠিকানা ও নম্বর দিন', 'text' => 'আপনার নাম, মোবাইল নম্বর ও ঠিকানা লিখে অর্ডার কনফার্ম করুন।'],
                ['n' => '৩', 'icon' => 'ti-package',         'title' => 'হাতে পেয়ে টাকা দিন',     'text' => 'আমরা কল করে নিশ্চিত করব। পণ্য হাতে পেয়ে ডেলিভারি ম্যানকে টাকা দিন।'],
            ] as $step)
                <div class="relative rounded-2xl {{ $card }} p-6 shadow-sm">
                    <span class="absolute -top-4 left-6 flex h-9 w-9 items-center justify-center rounded-full bg-primary-600 text-base font-extrabold text-white shadow-md">{{ $step['n'] }}</span>
                    <div class="flex items-start gap-4 pt-2">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary-50">
                            <i class="ti {{ $step['icon'] }} text-2xl text-primary-600"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-[17px] font-bold {{ $isOcean ? 'text-white' : 'text-gray-900' }}">{{ $step['title'] }}</h3>
                            <p class="mt-1 text-[15px] leading-relaxed {{ $muted }}">{{ $step['text'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ══ 9. Call / WhatsApp ════════════════════════════════════════ --}}
    @if ($storePhone !== '' || $whatsappNum !== '')
        <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-4">
            <div class="rounded-3xl bg-gradient-to-r from-emerald-600 to-emerald-500 p-6 sm:p-8 shadow-xl flex flex-col md:flex-row items-center justify-between gap-5">
                <div class="text-center md:text-left text-white">
                    <h3 class="text-xl sm:text-2xl font-extrabold">অর্ডার করতে সমস্যা হচ্ছে?</h3>
                    <p class="mt-1 text-[15px] font-medium text-white/90">আমাদের কল করুন বা মেসেজ দিন, আমরা সাহায্য করব।</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
                    @if ($storePhone !== '')
                        <a href="tel:{{ $storePhone }}"
                           class="inline-flex h-14 items-center justify-center gap-2.5 rounded-full bg-white px-8 text-lg font-extrabold text-emerald-700 shadow-lg hover:bg-emerald-50 transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            {{ $storePhone }}
                        </a>
                    @endif
                    @if ($whatsappNum !== '')
                        <a href="https://wa.me/{{ $whatsappNum }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex h-14 items-center justify-center gap-2.5 rounded-full bg-[#25D366] px-8 text-lg font-extrabold text-white ring-2 ring-white/60 shadow-lg hover:brightness-110 transition">
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                            WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </section>
    @endif
</div>
@endif
</div>
