{{--
    Glass home page. Rendered from livewire/shop/home.blade.php when store_theme = glass.
    Data: $banners, $categories, $featured, $newest, $flashProducts, $reviews, $zones.
    Sections with no data are not rendered.
--}}
@php
    // Safety net: if the Home component does not load a dataset for this theme,
    // the matching section is simply hidden instead of crashing the page.
    $banners       = $banners ?? collect();
    $categories    = $categories ?? collect();
    $featured      = $featured ?? collect();
    $newest        = $newest ?? collect();
    $flashProducts = $flashProducts ?? collect();
    $reviews       = $reviews ?? collect();
    $zones         = $zones ?? collect();

    $s       = fn (string $key, $default = null) => \App\Models\Setting::get($key, $default);
    $storage = fn (?string $path) => $path ? \Illuminate\Support\Facades\Storage::url($path) : null;
    $money   = fn ($n) => '৳' . number_format((float) $n);

    // Glass option: its own value first, then the same Ocean Caravan option, then the default.
    $g = fn (string $key, $default = '') => (string) (($v = $s('glass_' . $key)) !== null && $v !== ''
        ? $v
        : $s('caravan_' . $key, $default));

    $storeName   = (string) $s('store_name', '');
    $storeSlogan = (string) $s('store_slogan', '');
    $storeLogo   = $storage($s('store_logo'));
    $freeAbove   = (float) $s('free_shipping_above', 0);
    $hasContact  = $s('store_phone') || $s('whatsapp');

    // ── Hero ──────────────────────────────────────────────────────────
    $heroTitle   = $g('hero_title') ?: $storeName;
    $heroText    = $g('hero_text') ?: $storeSlogan;
    $heroBtn1    = $g('hero_btn_primary') ?: 'Shop now';
    $heroBtn2    = $g('hero_btn_secondary');
    $heroEyebrow = ($storeName !== '' && $storeName !== $heroTitle) ? $storeName : 'Welcome';

    $heroSlides = $banners->where('banner_type', 'slider')
                          ->filter(fn ($b) => $b->getFirstMediaUrl('banners'))
                          ->values();

    // ── Story ─────────────────────────────────────────────────────────
    $storyTitle  = $g('story_title');
    $storyText   = $g('story_text');
    $storyImage  = $storage($s('glass_story_image') ?: $s('caravan_story_image'));
    $storyPoints = collect(preg_split('/\R/u', $g('story_points')))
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

<div class="gl-home">

    {{-- ══ HERO ══════════════════════════════════════════════════════ --}}
    <section class="gl-hero">
        <div class="gl-w">
            <div class="gl-hero-p gl-glass">

                <div class="gl-hero-copy">
                    <span class="gl-eye">{{ $heroEyebrow }}</span>
                    @if ($heroTitle !== '')<h1>{{ $heroTitle }}</h1>@endif
                    @if ($heroText !== '')<p class="gl-hero-sub">{{ $heroText }}</p>@endif

                    <div class="gl-hero-cta">
                        <a class="gl-btn gl-btn-glint" href="{{ route('shop') }}">{{ $heroBtn1 }}</a>
                        @if ($heroBtn2 !== '' && $hasStory)
                            <a class="gl-btn gl-btn-ghost" href="#story">{{ $heroBtn2 }}</a>
                        @endif
                    </div>
                </div>

                <div class="gl-hero-vis">
                    @if ($heroSlides->isNotEmpty())
                        <div class="gl-frame"
                             x-data="{
                                i: 0, n: {{ $heroSlides->count() }}, t: null,
                                init() { if (this.n > 1) this.t = setInterval(() => this.i = (this.i + 1) % this.n, 5000); },
                                destroy() { clearInterval(this.t); }
                             }">
                            <div class="gl-frame-in">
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
                                    <div class="gl-dots">
                                        @foreach ($heroSlides as $k => $banner)
                                            <button type="button" aria-label="Slide {{ $k + 1 }}"
                                                    :class="{ 'on': i === {{ $k }} }" @click="i = {{ $k }}"></button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="gl-orb" aria-hidden="true">
                            @if ($storeLogo)
                                <img src="{{ $storeLogo }}" alt="">
                            @else
                                <span>{{ mb_strtoupper(mb_substr($storeName !== '' ? $storeName : 'S', 0, 1)) }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ══ TRUST STRIP ═══════════════════════════════════════════════ --}}
    @if (count($trust) > 0)
        <div class="gl-w gl-reveal">
            <div class="gl-trust-in gl-glass">
                @foreach ($trust as $item)
                    <div class="gl-ti">
                        <svg viewBox="0 0 24 24" aria-hidden="true">{!! $item['icon'] !!}</svg>
                        <p><b>{{ $item['title'] }}</b>@if ($item['sub'] !== '')<span>{{ $item['sub'] }}</span>@endif</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ══ SHOP BY CATEGORY ══════════════════════════════════════════ --}}
    @if ($categories->isNotEmpty())
        <section class="gl-sec">
            <div class="gl-w">
                <div class="gl-sh gl-reveal">
                    <h2>Shop by category</h2>
                    <a class="gl-more" href="{{ route('shop') }}">View all</a>
                </div>
                <div class="gl-tiles">
                    @foreach ($categories->take(8) as $cat)
                        @php
                            $img   = $storage($cat->image);
                            $count = ($cat->products_count ?? 0) + $cat->children->sum('products_count');
                        @endphp
                        <a class="gl-tile gl-reveal" href="{{ route('category', $cat->slug) }}">
                            <span class="gl-tile-img">
                                @if ($img)
                                    <img src="{{ $img }}" alt="{{ $cat->name }}" loading="lazy">
                                @else
                                    <em aria-hidden="true">{{ mb_strtoupper(mb_substr($cat->name, 0, 1)) }}</em>
                                @endif
                            </span>
                            <span class="gl-tile-name">{{ $cat->name }}@if ($count > 0)<small>{{ $count }} {{ \Illuminate\Support\Str::plural('product', $count) }}</small>@endif</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ══ FEATURED ══════════════════════════════════════════════════ --}}
    @if ($featured->isNotEmpty())
        <section class="gl-sec gl-sec-tight">
            <div class="gl-w">
                <div class="gl-sh gl-reveal">
                    <h2>Best sellers</h2>
                    <a class="gl-more" href="{{ route('shop') }}">View all</a>
                </div>
                <div class="gl-grid">
                    @foreach ($featured as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ══ FLASH SALE ════════════════════════════════════════════════ --}}
    @if ($flashProducts->isNotEmpty())
        <section class="gl-sec gl-sec-tight">
            <div class="gl-w">
                <div class="gl-flash gl-reveal">
                    <div class="gl-sh">
                        <h2>⚡ Flash sale</h2>
                        <a class="gl-more" href="{{ route('flash-sale') }}">View all</a>
                    </div>
                    <div class="gl-grid">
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
        <section class="gl-sec" id="story">
            <div class="gl-w">
                <div class="gl-story gl-glass gl-reveal {{ $storyImage ? '' : 'gl-solo' }}">
                    @if ($storyImage)
                        <div class="gl-story-ph"><img src="{{ $storyImage }}" alt="{{ $storyTitle }}" loading="lazy"></div>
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
        <section class="gl-sec gl-sec-tight">
            <div class="gl-w">
                <div class="gl-sh gl-reveal">
                    <h2>New arrivals</h2>
                    <a class="gl-more" href="{{ route('shop') }}">View all</a>
                </div>
                <div class="gl-grid">
                    @foreach ($newest as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ══ REVIEWS ═══════════════════════════════════════════════════ --}}
    @if ($reviews->isNotEmpty())
        <section class="gl-sec">
            <div class="gl-w">
                <div class="gl-sh gl-reveal">
                    <h2>What customers say</h2>
                </div>
                <div class="gl-revs">
                    @foreach ($reviews as $review)
                        @php $reviewer = trim((string) $review->reviewer_name) ?: 'Customer'; @endphp
                        <div class="gl-rev gl-glass gl-reveal">
                            <span class="gl-st" aria-label="{{ $review->rating }} out of 5">
                                @for ($i = 1; $i <= 5; $i++){{ $i <= $review->rating ? '★' : '☆' }}@endfor
                            </span>
                            <p>{{ \Illuminate\Support\Str::limit($review->body, 200) }}</p>
                            <div class="gl-rev-who">
                                <span class="gl-rev-av" aria-hidden="true">{{ mb_strtoupper(mb_substr($reviewer, 0, 1)) }}</span>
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
        <section class="gl-sec gl-sec-tight" id="delivery">
            <div class="gl-w">
                <div class="gl-sh gl-reveal">
                    <h2>Delivery charges</h2>
                </div>
                <div class="gl-dl">
                    @foreach ($zones as $zone)
                        <div class="gl-glass gl-reveal">
                            <b>
                                {{ $money($zone->base_charge) }}
                                @if (($zone->per_kg_charge ?? 0) > 0)<small style="font-size:13px;font-weight:400"> + {{ $money($zone->per_kg_charge) }}/kg</small>@endif
                            </b>
                            {{ $zone->name }}
                        </div>
                    @endforeach
                    @if ($freeAbove > 0)
                        <div class="gl-glass gl-reveal gl-dl-free"><b>Free</b>On orders over {{ $money($freeAbove) }}</div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ══ CLOSING CALL TO ACTION ════════════════════════════════════ --}}
    <section class="gl-sec gl-sec-tight">
        <div class="gl-w">
            <div class="gl-end gl-glass gl-reveal">
                <div>
                    <h2>Browse the full collection</h2>
                    <p>{{ $storeSlogan !== '' ? $storeSlogan : 'Find your next favourite from everything we have in stock.' }}</p>
                </div>
                <a class="gl-btn" href="{{ route('shop') }}">Shop all products</a>
            </div>
        </div>
    </section>

</div>
