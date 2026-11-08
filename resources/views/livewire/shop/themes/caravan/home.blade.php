{{--
    Ocean Caravan home page. Rendered from livewire/shop/home.blade.php when
    store_theme = caravan. Data: $banners, $categories, $featured, $newest,
    $flashProducts, $reviews, $zones. Sections with no data are not rendered.
--}}
@php
    $s       = fn (string $key, $default = null) => \App\Models\Setting::get($key, $default);
    $storage = fn (?string $path) => $path ? \Illuminate\Support\Facades\Storage::url($path) : null;
    $money   = fn ($n) => '৳' . number_format((float) $n);

    $storeName   = (string) $s('store_name', '');
    $storeSlogan = (string) $s('store_slogan', '');
    $freeAbove   = (float) $s('free_shipping_above', 0);
    $hasContact  = $s('store_phone') || $s('whatsapp');

    // ── Hero ──────────────────────────────────────────────────────────
    $heroTitle = (string) ($s('caravan_hero_title') ?: $storeName);
    $heroText  = (string) ($s('caravan_hero_text') ?: $storeSlogan);
    $heroBtn1  = (string) ($s('caravan_hero_btn_primary') ?: 'Shop now');
    $heroBtn2  = (string) $s('caravan_hero_btn_secondary');
    $heroBg    = $storage($s('caravan_hero_image'))
                    ?? 'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?auto=format&fit=crop&w=1920&q=75';
    $heroEyebrow = ($storeName !== '' && $storeName !== $heroTitle) ? $storeName : 'Welcome aboard';

    $heroSlides = $banners->where('banner_type', 'slider')
                          ->filter(fn ($b) => $b->getFirstMediaUrl('banners'))
                          ->values();

    // ── Story ─────────────────────────────────────────────────────────
    $storyTitle  = (string) $s('caravan_story_title');
    $storyText   = (string) $s('caravan_story_text');
    $storyImage  = $storage($s('caravan_story_image'));
    $storyPoints = collect(preg_split('/\R/u', (string) $s('caravan_story_points', '')))
                        ->map(fn ($l) => trim($l))->filter()->values();
    $hasStory    = $storyTitle !== '' || $storyText !== '' || $storyPoints->isNotEmpty();

    // ── Trust strip: only claims backed by real settings/data ─────────
    $minZone = $zones->min('base_charge');
    $trust = array_values(array_filter([
        $zones->isNotEmpty() ? [
            'title' => 'Delivery across the country',
            'sub'   => $minZone !== null ? 'Starting from ' . $money($minZone) : '',
            'icon'  => '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7zM7 19a1.5 1.5 0 1 0 0 .1M17 19a1.5 1.5 0 1 0 0 .1"/>',
        ] : null,
        [
            'title' => 'Cash on Delivery',
            'sub'   => 'Pay when you receive',
            'icon'  => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>',
        ],
        $freeAbove > 0 ? [
            'title' => 'Free delivery',
            'sub'   => 'On orders over ' . $money($freeAbove),
            'icon'  => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        ] : null,
        $hasContact ? [
            'title' => 'Easy support',
            'sub'   => 'Call or WhatsApp',
            'icon'  => '<path d="M4 12a8 8 0 0 1 16 0v4a2 2 0 0 1-2 2h-1v-6h3M7 18H6a2 2 0 0 1-2-2v-4h3z"/>',
        ] : null,
    ]));
@endphp

<div class="cv-home">

    {{-- Sailboat symbol reused by the hero fleet and the fallback art --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
        <defs>
            <symbol id="cv-ship" viewBox="0 0 120 100">
                <path d="M57 8v62H16z" fill="#fff" fill-opacity=".95"/>
                <path d="M63 22v48h38z" fill="#bfe3ff" fill-opacity=".85"/>
                <path d="M8 76h104l-16 18H24z" fill="#0b3a7e" stroke="#8fd0ff" stroke-width="2" stroke-linejoin="round"/>
                <path d="M60 4v72" stroke="#8fd0ff" stroke-width="2.5" stroke-linecap="round"/>
            </symbol>
        </defs>
    </svg>

    {{-- ══ HERO ══════════════════════════════════════════════════════ --}}
    <section class="cv-h" style="background-image: url('{{ $heroBg }}'), linear-gradient(#1b78d0, #0a4a9a);">
        <div class="cv-w cv-h-in">

            <div class="cv-h-copy">
                <span class="cv-h-eye">⚓ {{ $heroEyebrow }}</span>
                @if ($heroTitle !== '')<h1>{{ $heroTitle }}</h1>@endif
                @if ($heroText !== '')<p class="cv-h-sub">{{ $heroText }}</p>@endif

                <div class="cv-h-cta">
                    <a class="cv-btn" href="{{ route('shop') }}">{{ $heroBtn1 }} <span aria-hidden="true">→</span></a>
                    @if ($heroBtn2 !== '' && $hasStory)
                        <a class="cv-btn cv-btn-o" href="#story">{{ $heroBtn2 }}</a>
                    @endif
                </div>
            </div>

            <div class="cv-h-vis">
                @if ($heroSlides->isNotEmpty())
                    <div class="cv-frame"
                         x-data="{
                            i: 0, n: {{ $heroSlides->count() }}, t: null,
                            init() { if (this.n > 1) this.t = setInterval(() => this.i = (this.i + 1) % this.n, 5000); },
                            destroy() { clearInterval(this.t); }
                         }">
                        <div class="cv-frame-in">
                            @foreach ($heroSlides as $k => $banner)
                                @php $url = $banner->getFirstMediaUrl('banners'); @endphp
                                <div x-show="i === {{ $k }}"
                                     x-transition:enter="transition-opacity duration-700"
                                     x-transition:enter-start="opacity-0"
                                     x-transition:enter-end="opacity-100"
                                     x-transition:leave="transition-opacity duration-700"
                                     x-transition:leave-start="opacity-100"
                                     x-transition:leave-end="opacity-0"
                                     @if ($k > 0) style="display:none" @endif>
                                    @if ($banner->link_url)
                                        <a href="{{ $banner->link_url }}"><img src="{{ $url }}" alt="{{ $banner->title }}" @if ($k > 0) loading="lazy" @endif></a>
                                    @else
                                        <img src="{{ $url }}" alt="{{ $banner->title }}" @if ($k > 0) loading="lazy" @endif>
                                    @endif
                                </div>
                            @endforeach

                            @if ($heroSlides->count() > 1)
                                <div class="cv-frame-dots">
                                    @foreach ($heroSlides as $k => $banner)
                                        <button type="button" aria-label="Slide {{ $k + 1 }}"
                                                :class="{ 'on': i === {{ $k }} }" @click="i = {{ $k }}"></button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="cv-h-art" aria-hidden="true">
                        <svg viewBox="0 0 120 100"><use href="#cv-ship"/></svg>
                    </div>
                @endif
            </div>
        </div>

        {{-- Waves + sailing fleet (the "caravan") --}}
        <svg class="cv-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path fill="rgba(5,40,92,.55)" d="M0 40C120 10 240 10 360 40S600 70 720 40C840 10 960 10 1080 40S1320 70 1440 40V90H0z"/></svg>
        <div class="cv-h-fleet" aria-hidden="true">
            <span class="cv-h-ship" style="--w:74px;--d:78s;--l:-8s"><svg viewBox="0 0 120 100"><use href="#cv-ship"/></svg></span>
            <span class="cv-h-ship" style="--w:50px;--d:96s;--l:-44s;--o:.75"><svg viewBox="0 0 120 100"><use href="#cv-ship"/></svg></span>
            <span class="cv-h-ship" style="--w:62px;--d:86s;--l:-62s;--o:.85"><svg viewBox="0 0 120 100"><use href="#cv-ship"/></svg></span>
            <span class="cv-h-ship" style="--w:40px;--d:110s;--l:-30s;--o:.6"><svg viewBox="0 0 120 100"><use href="#cv-ship"/></svg></span>
        </div>
        <svg class="cv-wave cv-wave-b" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path fill="rgba(5,40,92,.8)" d="M0 50C160 80 280 80 400 50S640 20 720 50C880 80 1000 80 1120 50S1360 20 1440 50V90H0z"/></svg>
    </section>

    {{-- ══ TRUST STRIP ═══════════════════════════════════════════════ --}}
    @if (count($trust) > 0)
        <div class="cv-h-trust">
            <div class="cv-w">
                <div class="cv-h-trust-in">
                    @foreach ($trust as $item)
                        <div class="cv-h-ti">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $item['icon'] !!}</svg>
                            <p><b>{{ $item['title'] }}</b>@if ($item['sub'] !== '')<span>{{ $item['sub'] }}</span>@endif</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ══ SHOP BY CATEGORY ══════════════════════════════════════════ --}}
    @if ($categories->isNotEmpty())
        <section class="cv-sec">
            <div class="cv-w">
                <div class="cv-s-head">
                    <div><span class="cv-s-eye">Browse</span><h2>Shop by category</h2></div>
                    <a class="cv-s-more" href="{{ route('shop') }}">View all →</a>
                </div>
                <div class="cv-tiles">
                    @foreach ($categories->take(8) as $cat)
                        @php
                            $img   = $storage($cat->image);
                            $count = ($cat->products_count ?? 0) + $cat->children->sum('products_count');
                        @endphp
                        <a class="cv-tile" href="{{ route('category', $cat->slug) }}">
                            <span class="cv-tile-img">
                                @if ($img)
                                    <img src="{{ $img }}" alt="{{ $cat->name }}" loading="lazy">
                                @else
                                    <em aria-hidden="true">{{ mb_strtoupper(mb_substr($cat->name, 0, 1)) }}</em>
                                @endif
                            </span>
                            <span class="cv-tile-name">{{ $cat->name }}@if ($count > 0)<small>{{ $count }} {{ \Illuminate\Support\Str::plural('product', $count) }}</small>@endif</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ══ FEATURED ══════════════════════════════════════════════════ --}}
    @if ($featured->isNotEmpty())
        <section class="cv-sec cv-sec-tight">
            <div class="cv-w">
                <div class="cv-s-head">
                    <div><span class="cv-s-eye">Top picks</span><h2>Best sellers</h2></div>
                    <a class="cv-s-more" href="{{ route('shop') }}">View all →</a>
                </div>
                <div class="cv-grid">
                    @foreach ($featured as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ══ FLASH SALE ════════════════════════════════════════════════ --}}
    @if ($flashProducts->isNotEmpty())
        <section class="cv-sec cv-sec-tight">
            <div class="cv-w">
                <div class="cv-s-flash">
                    <div class="cv-s-head">
                        <div><span class="cv-s-eye cv-s-eye-hot">Limited time</span><h2>⚡ Flash sale</h2></div>
                        <a class="cv-s-more cv-s-more-hot" href="{{ route('flash-sale') }}">View all →</a>
                    </div>
                    <div class="cv-grid">
                        @foreach ($flashProducts as $product)
                            @include('livewire.shop.partials.product-card', ['product' => $product])
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ══ STORY ═════════════════════════════════════════════════════ --}}
    @if ($hasStory)
        <section class="cv-sec" id="story">
            <div class="cv-w">
                <div class="cv-why {{ $storyImage ? '' : 'cv-solo' }}">
                    @if ($storyImage)
                        <div class="cv-why-ph"><img src="{{ $storyImage }}" alt="{{ $storyTitle }}" loading="lazy"></div>
                    @endif
                    <div>
                        @if ($storyTitle !== '')<h2>{{ $storyTitle }}</h2>@endif
                        @if ($storyText !== '')<p>{!! nl2br(e($storyText)) !!}</p>@endif
                        @if ($storyPoints->isNotEmpty())
                            <ul>@foreach ($storyPoints as $point)<li>{{ $point }}</li>@endforeach</ul>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ══ NEW ARRIVALS ══════════════════════════════════════════════ --}}
    @if ($newest->isNotEmpty())
        <section class="cv-sec cv-sec-tight">
            <div class="cv-w">
                <div class="cv-s-head">
                    <div><span class="cv-s-eye">Just landed</span><h2>New arrivals</h2></div>
                    <a class="cv-s-more" href="{{ route('shop') }}">View all →</a>
                </div>
                <div class="cv-grid">
                    @foreach ($newest as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ══ REVIEWS ═══════════════════════════════════════════════════ --}}
    @if ($reviews->isNotEmpty())
        <section class="cv-sec">
            <div class="cv-w">
                <div class="cv-s-head">
                    <div><span class="cv-s-eye">Happy customers</span><h2>What customers say</h2></div>
                </div>
                <div class="cv-rv">
                    @foreach ($reviews as $review)
                        @php $reviewer = trim((string) $review->reviewer_name) ?: 'Customer'; @endphp
                        <div>
                            <span class="cv-st" aria-label="{{ $review->rating }} out of 5">
                                @for ($i = 1; $i <= 5; $i++){{ $i <= $review->rating ? '★' : '☆' }}@endfor
                            </span>
                            <p>{{ \Illuminate\Support\Str::limit($review->body, 200) }}</p>
                            <div class="cv-r-who">
                                <span class="cv-r-av" aria-hidden="true">{{ mb_strtoupper(mb_substr($reviewer, 0, 1)) }}</span>
                                <span>
                                    <b>{{ $reviewer }}</b>
                                    <small>{{ $review->created_at->diffForHumans() }}</small>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ══ DELIVERY CHARGES ══════════════════════════════════════════ --}}
    @if ($zones->isNotEmpty() || $freeAbove > 0)
        <section class="cv-sec cv-sec-tight" id="delivery">
            <div class="cv-w">
                <div class="cv-s-head">
                    <div><span class="cv-s-eye">Shipping</span><h2>Delivery charges</h2></div>
                </div>
                <div class="cv-dl">
                    @foreach ($zones as $zone)
                        <div>
                            <b>
                                {{ $money($zone->base_charge) }}
                                @if (($zone->per_kg_charge ?? 0) > 0)<small style="font-size:13px;font-weight:400"> + {{ $money($zone->per_kg_charge) }}/kg</small>@endif
                            </b>
                            {{ $zone->name }}
                        </div>
                    @endforeach
                    @if ($freeAbove > 0)
                        <div class="cv-dl-free"><b>Free</b>On orders over {{ $money($freeAbove) }}</div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ══ CLOSING CTA ═══════════════════════════════════════════════ --}}
    <section class="cv-sec cv-sec-tight">
        <div class="cv-w">
            <div class="cv-s-cta">
                <div>
                    <h2>Ready to set sail?</h2>
                    <p>{{ $storeSlogan !== '' ? $storeSlogan : 'Explore the full collection and find your next favourite.' }}</p>
                </div>
                <a class="cv-btn" href="{{ route('shop') }}">Browse all products <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>

</div>
