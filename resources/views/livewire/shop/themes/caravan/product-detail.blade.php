{{--
    Ocean Caravan product detail. Included from livewire/shop/product-detail.blade.php
    when store_theme = caravan. Uses the same Livewire actions and variables as the
    classic page. Extra data from ProductDetail::caravanData(): $zones, $freeShippingAbove.
--}}
@php
    $s     = fn (string $key, $default = null) => \App\Models\Setting::get($key, $default);
    $money = fn ($n) => '৳' . str_replace('.00', '', number_format((float) $n, 2));

    $zones             = $zones ?? collect();
    $freeShippingAbove = (float) ($freeShippingAbove ?? 0);

    $mediaImages = $product->getMedia('images');
    $images = $mediaImages->isNotEmpty()
        ? $mediaImages->map(fn ($m) => (object) ['url' => $m->getUrl(), 'alt_text' => $m->name ?? $product->name])->values()
        : $product->images->map(fn ($img) => (object) ['url' => $img->url, 'alt_text' => $img->alt_text ?? $product->name])->values();

    $isFlash   = $product->isActiveFlashSale();
    $flashPct  = ($isFlash && $product->base_price > 0)
        ? (int) round((($product->base_price - $product->flash_price) / $product->base_price) * 100) : 0;
    $isOut     = $product->isOutOfStock();
    $selVariant = $selectedVariantId ? $product->variants->firstWhere('id', $selectedVariantId) : null;
    // Variant price range until a variant is chosen (null = single price).
    $priceRange = $selectedVariantId ? null : $product->price_range;
    $lineTotal  = ($priceRange['min'] ?? $effectivePrice) * $quantity;
    $freeNow   = $freeShippingAbove > 0 && $lineTotal >= $freeShippingAbove;

    $payments = collect(explode(',', (string) $s('caravan_payment_methods', 'bKash,Nagad,Rocket,VISA,COD')))
                    ->map(fn ($m) => trim($m))->filter()->values();

    $tabs = array_values(array_filter([
        $product->description ? ['id' => 'description', 'label' => 'Description'] : null,
        $product->attributes->isNotEmpty() ? ['id' => 'specs', 'label' => 'Specifications'] : null,
        $product->faqs->isNotEmpty() ? ['id' => 'faq', 'label' => 'FAQ'] : null,
        ['id' => 'reviews', 'label' => 'Reviews' . ($product->review_count > 0 ? ' (' . $product->review_count . ')' : '')],
    ]));

    $shareUrl   = urlencode(request()->fullUrl());
    $shareTitle = urlencode($product->name);
    $sortedReviews = $product->approvedReviews->sortByDesc('rating')->values();
@endphp

<div class="cv-w"
     x-data="{
        active: {{ (int) ($activeImageIndex ?? 0) }},
        modalOpen: false,
        tab: '{{ $tabs[0]['id'] }}',
        get count() { return {{ $images->count() }}; },
        showTab(t) { this.tab = t; this.$nextTick(() => document.getElementById('cv-tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' })); }
     }"
     @variant-image-selected.window="active = $event.detail.index">

    {{-- Breadcrumb --}}
    <nav class="cv-crumb" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a> /
        <a href="{{ route('shop') }}">Shop</a> /
        @if ($product->category)
            <a href="{{ route('category', $product->category->slug) }}">{{ $product->category->name }}</a> /
        @endif
        <b>{{ $product->name }}</b>
    </nav>

    <div class="cv-pd">

        {{-- ══ GALLERY ═══════════════════════════════════════════════ --}}
        <div class="cv-gal" wire:ignore>
            <div class="cv-main {{ $images->isEmpty() ? 'cv-noimg' : '' }}"
                 x-data="{ sx: 0, sy: 0, swiped: false }"
                 @touchstart="sx = $event.changedTouches[0].screenX; sy = $event.changedTouches[0].screenY; swiped = false"
                 @touchend="
                    let dx = $event.changedTouches[0].screenX - sx;
                    let dy = $event.changedTouches[0].screenY - sy;
                    if (count > 1 && Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
                        swiped = true;
                        active = dx < 0 ? (active + 1) % count : (active - 1 + count) % count;
                    }
                 "
                 @click="if (!swiped && count) modalOpen = true">

                @if ($isFlash && $flashPct > 0)
                    <span class="cv-pbd">⚡ −{{ $flashPct }}%</span>
                @elseif ($product->discount_price && ($product->discount_percent ?? 0) > 0)
                    <span class="cv-pbd">−{{ $product->discount_percent }}%</span>
                @elseif ($product->is_featured)
                    <span class="cv-pbd cv-pbd-feat">★ Featured</span>
                @endif

                @foreach ($images as $i => $img)
                    <img src="{{ $img->url }}" alt="{{ $img->alt_text ?? $product->name }}"
                         x-show="active === {{ $i }}"
                         @if ($i > 0) style="display:none" @endif
                         x-transition:enter="transition-opacity duration-200"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         loading="{{ $i === 0 ? 'eager' : 'lazy' }}" decoding="async">
                @endforeach

                @if ($images->count() > 1)
                    <button type="button" class="cv-nav l" aria-label="Previous image" @click.stop="active = (active - 1 + count) % count">‹</button>
                    <button type="button" class="cv-nav r" aria-label="Next image" @click.stop="active = (active + 1) % count">›</button>
                @endif
            </div>

            @if ($images->count() > 1)
                <div class="cv-th">
                    @foreach ($images as $i => $img)
                        <button type="button" aria-label="Photo {{ $i + 1 }}" @click="active = {{ $i }}" :class="{ 'on': active === {{ $i }} }">
                            <img src="{{ $img->url }}" alt="" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ══ INFO ══════════════════════════════════════════════════ --}}
        <div class="cv-info">

            @if ($product->category)
                <a class="cv-cat-pill" href="{{ route('category', $product->category->slug) }}">{{ $product->category->name }}</a>
            @endif

            <h1>{{ $product->name }}</h1>

            <div class="cv-rt">
                @if ($product->review_count > 0)
                    <span class="cv-st" aria-label="{{ $product->average_rating }} out of 5">
                        @for ($i = 1; $i <= 5; $i++){{ $i <= round($product->average_rating) ? '★' : '☆' }}@endfor
                    </span>
                    <b style="color:#fff">{{ number_format($product->average_rating, 1) }}</b>
                    <a href="#reviews" @click.prevent="showTab('reviews')">{{ $product->review_count }} {{ \Illuminate\Support\Str::plural('review', $product->review_count) }}</a>
                @endif
                @if ($isOut)
                    <span class="cv-pill cv-pill-out">Sold out</span>
                @elseif ($product->isLowStock())
                    <span class="cv-pill cv-pill-low">Only {{ $product->stock_quantity }} left</span>
                @else
                    <span class="cv-pill">In stock</span>
                @endif
            </div>

            {{-- Price --}}
            <div class="cv-ppr">
                @if ($priceRange)
                    <b class="{{ $isFlash ? 'cv-flashp' : '' }}">{{ $money($priceRange['min']) }} – {{ $money($priceRange['max']) }}</b>
                @else
                    <b class="{{ $isFlash ? 'cv-flashp' : '' }}">{{ $money($effectivePrice) }}</b>
                @endif
                @if ($priceRange)
                    {{-- range: no strikethrough / savings badge --}}
                @elseif ($isFlash)
                    <s>{{ $money($product->base_price) }}</s><em>⚡ −{{ $flashPct }}%</em>
                @elseif ($product->discount_price && ! $selectedVariantId)
                    <s>{{ $money($product->base_price) }}</s><em>Save {{ $product->discount_percent }}%</em>
                @endif
            </div>

            @if ($product->short_description)
                <div class="cv-sub cv-prose" style="font-size:15px">{!! $product->short_description !!}</div>
            @endif

            {{-- Variants --}}
            @foreach ($product->variants->groupBy('attribute_name') as $attrName => $variants)
                <span class="cv-lbl">{{ $attrName }}@if ($selVariant && $selVariant->attribute_name === $attrName) <span style="color:var(--mute);font-weight:400">· {{ $selVariant->attribute_value }}</span>@endif</span>
                <div class="cv-vts">
                    @foreach ($variants as $variant)
                        <button type="button" wire:click="selectVariant({{ $variant->id }})"
                                title="{{ $variant->display_name }}"
                                class="{{ $selectedVariantId === $variant->id ? 'on' : '' }}"
                                @if ($variant->isOutOfStock()) disabled @endif>
                            <b>{{ $variant->attribute_value }}</b>
                            @if ($variant->price_override === null && $variant->price_adjustment != 0)
                                {{ $variant->price_adjustment > 0 ? '+' : '−' }}{{ $money(abs($variant->price_adjustment)) }}
                            @elseif ($variant->isOutOfStock())
                                Sold out
                            @endif
                        </button>
                    @endforeach
                </div>
            @endforeach

            @if ($product->variants->isNotEmpty())
                <div id="cv-variant-error"
                     @variant-required.window="$el.scrollIntoView({ behavior: 'smooth', block: 'center' })">
                    @if ($variantError)
                        <p class="cv-err" role="alert">⚠ {{ $variantError }}</p>
                    @endif
                </div>
            @endif

            {{-- Cart feedback (also fires from Related / Recently viewed cards) --}}
            @if (session()->has('cart_success'))
                <div class="cv-flashmsg" role="status" x-data x-init="setTimeout(() => $el.remove(), 3000)">{{ session('cart_success') }}</div>
            @endif
            @if (session()->has('cart_error'))
                <p class="cv-err" role="alert" x-data x-init="setTimeout(() => $el.remove(), 4000)">⚠ {{ session('cart_error') }}</p>
            @endif

            {{-- Quantity + actions --}}
            <div class="cv-buy">
                <div class="cv-q">
                    <button type="button" wire:click="decrementQty" aria-label="Less">−</button>
                    <b>{{ $quantity }}</b>
                    <button type="button" wire:click="incrementQty" aria-label="More">+</button>
                </div>

                <button type="button" class="cv-b cv-b1" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart"
                        @if ($isOut) disabled @endif>
                    <span wire:loading.remove wire:target="addToCart">Add to cart</span>
                    <span wire:loading wire:target="addToCart">Adding…</span>
                </button>

                <button type="button" class="cv-b cv-b2" wire:click="buyNow" wire:loading.attr="disabled" wire:target="buyNow"
                        @if ($isOut) disabled @endif>
                    <span wire:loading.remove wire:target="buyNow">Buy now</span>
                    <span wire:loading wire:target="buyNow">Please wait…</span>
                </button>
            </div>

            @if ($whatsappNumber || $storePhone)
                <div class="cv-via">
                    @if ($whatsappNumber)
                        <a class="cv-b cv-b-wa" target="_blank" rel="noopener noreferrer"
                           href="https://wa.me/{{ preg_replace('/\D/', '', $whatsappNumber) }}?text={{ urlencode('I want to order: ' . $product->name) }}">Order on WhatsApp</a>
                    @endif
                    @if ($storePhone)
                        <a class="cv-b cv-b-call" href="tel:{{ $storePhone }}">Call {{ $storePhone }}</a>
                    @endif
                </div>
            @endif

            {{-- Delivery estimate (server-rendered per zone, Alpine only toggles) --}}
            @if ($zones->isNotEmpty())
                <div class="cv-dlv" x-data="{ z: 0 }">
                    <b>Delivery charge</b>
                    <select x-model.number="z" aria-label="Delivery area">
                        @foreach ($zones as $i => $zone)
                            <option value="{{ $i }}">{{ $zone->name }}</option>
                        @endforeach
                    </select>
                    @foreach ($zones as $i => $zone)
                        <div x-show="z === {{ $i }}" @if ($i > 0) style="display:none" @endif>
                            <span>{{ $zone->name }}</span>
                            <b>
                                @if ($freeNow) Free
                                @elseif (($zone->per_kg_charge ?? 0) > 0) {{ $money($zone->base_charge) }} + {{ $money($zone->per_kg_charge) }}/kg
                                @else {{ $money($zone->base_charge) }}
                                @endif
                            </b>
                        </div>
                    @endforeach
                    @if ($freeShippingAbove > 0)
                        <div><span>Free delivery</span><b>on orders over {{ $money($freeShippingAbove) }}</b></div>
                    @endif
                </div>
            @endif

            {{-- Trust --}}
            <div class="cv-tr">
                <div><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg><p><b>Cash on Delivery</b>Pay when you receive</p></div>
                <div><svg viewBox="0 0 24 24"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7zM7 19a1.5 1.5 0 1 0 0 .1M17 19a1.5 1.5 0 1 0 0 .1"/></svg><p><b>Fast delivery</b>Nationwide</p></div>
                <div><svg viewBox="0 0 24 24"><path d="M4 4v6h6M20 20v-6h-6M20 10A8 8 0 0 0 6 6L4 10M4 14a8 8 0 0 0 14 4l2-4"/></svg><p><b>Easy returns</b><a href="{{ route('policy.show', 'return-policy') }}" style="text-decoration:underline">See policy</a></p></div>
                <div><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg><p><b>Secure checkout</b>Your data is protected</p></div>
            </div>

            @if ($payments->isNotEmpty())
                <div class="cv-payl">Pay with @foreach ($payments as $method)<span class="p">{{ $method }}</span>@endforeach</div>
            @endif

            @if ($product->tags->isNotEmpty())
                <div class="cv-tags">@foreach ($product->tags as $tag)<span>#{{ $tag->name }}</span>@endforeach</div>
            @endif

            <div class="cv-share" x-data="{ copied: false }">
                Share:
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer">Facebook</a>
                <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                <button type="button" @click="navigator.clipboard.writeText(@js(request()->fullUrl())).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                    <span x-show="!copied">Copy link</span><span x-show="copied" x-cloak>Copied ✓</span>
                </button>
                <button type="button" wire:click="toggleWishlist"
                        aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}"
                        @if ($isWishlisted) style="color:#ff6b81" @endif>
                    {{ $isWishlisted ? '♥ Saved' : '♡ Wishlist' }}
                </button>
            </div>
        </div>
    </div>

    {{-- Lightbox: outside .cv-pd on purpose (backdrop-filter would trap position:fixed) --}}
    @include('livewire.shop.partials.product-lightbox', ['images' => $images, 'product' => $product])

    {{-- ══ TABS ══════════════════════════════════════════════════════ --}}
    <div class="cv-tabs" id="cv-tabs">
        <div class="cv-tb" role="tablist">
            @foreach ($tabs as $t)
                <button type="button" role="tab" :class="{ 'on': tab === '{{ $t['id'] }}' }" @click="tab = '{{ $t['id'] }}'">{{ $t['label'] }}</button>
            @endforeach
        </div>

        @if ($product->description)
            <div class="cv-pn" x-show="tab === 'description'" @if ($tabs[0]['id'] !== 'description') style="display:none" @endif>
                <div class="cv-prose">{!! $product->description !!}</div>
            </div>
        @endif

        @if ($product->attributes->isNotEmpty())
            <div class="cv-pn" x-show="tab === 'specs'" @if ($tabs[0]['id'] !== 'specs') style="display:none" @endif>
                <div class="cv-sp">
                    @foreach ($product->attributes as $attr)
                        <div><small>{{ $attr->attribute_key }}</small><b>{{ $attr->attribute_value }}</b></div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($product->faqs->isNotEmpty())
            <div class="cv-pn" x-show="tab === 'faq'" @if ($tabs[0]['id'] !== 'faq') style="display:none" @endif>
                <div class="cv-faq">
                    @foreach ($product->faqs as $faq)
                        <div class="cv-faq-i" x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" :aria-expanded="open">
                                <span>{{ $faq->question }}</span><span x-text="open ? '−' : '+'"></span>
                            </button>
                            <div x-show="open" x-collapse x-cloak>{{ $faq->answer }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Reviews --}}
        <div class="cv-pn" id="reviews" x-show="tab === 'reviews'" @if ($tabs[0]['id'] !== 'reviews') style="display:none" @endif>
            <div class="cv-rs">
                <div>
                    @if ($product->review_count > 0)
                        <div class="cv-big">{{ number_format($product->average_rating, 1) }}</div>
                        <span class="cv-st">@for ($i = 1; $i <= 5; $i++){{ $i <= round($product->average_rating) ? '★' : '☆' }}@endfor</span>
                        <p style="color:var(--mute);margin:4px 0 12px">Based on {{ $product->review_count }} {{ \Illuminate\Support\Str::plural('review', $product->review_count) }}</p>
                        @foreach ($ratingBreakdown as $star => $count)
                            @php $pct = $product->review_count > 0 ? round(($count / $product->review_count) * 100) : 0; @endphp
                            <div class="cv-bar">{{ $star }}★<i><b style="width:{{ $pct }}%"></b></i>{{ $pct }}%</div>
                        @endforeach
                    @else
                        <p style="color:var(--mute)">No reviews yet.</p>
                    @endif
                </div>

                <div>
                    <div class="cv-rl-h">
                        <b style="color:#fff;font-size:18px">Customer reviews</b>
                        <button type="button" class="cv-btn-s" wire:click="toggleReviewForm">Write a review</button>
                    </div>

                    @if (session()->has('review_submitted'))
                        <div class="cv-ok" x-data x-init="setTimeout(() => $el.remove(), 5000)">{{ session('review_submitted') }}</div>
                    @endif

                    {{-- Review form --}}
                    <div class="cv-form" x-data="{ open: @entangle('showReviewForm') }" x-show="open" x-cloak style="display:none"
                         x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">

                        <div x-data="{ hover: 0 }">
                            <label class="l" style="margin-top:0">Your rating</label>
                            <div style="display:flex;gap:4px;align-items:center">
                                @for ($i = 1; $i <= 5; $i++)
                                    <button type="button" aria-label="{{ $i }} star"
                                            @mouseenter="hover = {{ $i }}" @mouseleave="hover = 0"
                                            wire:click="$set('reviewRating', {{ $i }})"
                                            style="font-size:30px;line-height:1"
                                            :style="(hover || {{ $reviewRating }}) >= {{ $i }} ? 'color:var(--star)' : 'color:rgba(255,255,255,.25)'">★</button>
                                @endfor
                                @php $labels = [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent']; @endphp
                                <span style="margin-left:8px;color:var(--mute);font-size:13px">{{ $labels[$reviewRating] ?? '' }}</span>
                            </div>
                            @error('reviewRating') <p class="cv-err">{{ $message }}</p> @enderror
                        </div>

                        <label class="l">Your name *</label>
                        <input type="text" class="cv-in" wire:model="reviewName">
                        @error('reviewName') <p class="cv-err">{{ $message }}</p> @enderror

                        <label class="l">Email (private)</label>
                        <input type="email" class="cv-in" wire:model="reviewEmail">
                        @error('reviewEmail') <p class="cv-err">{{ $message }}</p> @enderror

                        <label class="l">Review title</label>
                        <input type="text" class="cv-in" wire:model="reviewTitle" placeholder="Sum up your experience in a line">

                        <label class="l">Your review</label>
                        <textarea class="cv-in" rows="4" wire:model="reviewBody" placeholder="Tell others what you think…" style="resize:none"></textarea>

                        <label class="l">Add photos (max 5)</label>
                        <input type="file" wire:model="reviewImages" multiple accept="image/*" class="cv-in" style="padding:8px">
                        @if ($reviewImages)
                            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
                                @foreach ($reviewImages as $img)
                                    <img src="{{ $img->temporaryUrl() }}" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:10px;border:1px solid var(--line)">
                                @endforeach
                            </div>
                        @endif
                        @error('reviewImages') <p class="cv-err">{{ $message }}</p> @enderror
                        @error('reviewImages.*') <p class="cv-err">{{ $message }}</p> @enderror

                        <div style="display:flex;gap:10px;margin-top:16px">
                            <button type="button" class="cv-btn-s" wire:click="submitReview" wire:loading.attr="disabled" wire:target="submitReview">
                                <span wire:loading.remove wire:target="submitReview">Submit review</span>
                                <span wire:loading wire:target="submitReview">Submitting…</span>
                            </button>
                            <button type="button" class="cv-btn-s ghost" wire:click="toggleReviewForm">Cancel</button>
                        </div>
                    </div>

                    {{-- Review list --}}
                    <div class="cv-rl" x-data="{ all: false }">
                        @forelse ($sortedReviews as $index => $review)
                            <div class="cv-rl-i" x-show="all || {{ $index }} < 3" @if ($index >= 3) style="display:none" @endif>
                                <span class="cv-st">@for ($i = 1; $i <= 5; $i++){{ $i <= $review->rating ? '★' : '☆' }}@endfor</span>
                                @if ($review->is_verified_purchase)<span class="cv-vf">✓ Verified buyer</span>@endif
                                @if ($review->title)<p style="color:#fff;font-weight:600">{{ $review->title }}</p>@endif
                                @if ($review->body)<p>{{ $review->body }}</p>@endif
                                <small>{{ $review->reviewer_name }} · {{ $review->created_at->diffForHumans() }}</small>

                                @php $gallery = $review->getMedia('review_gallery'); @endphp
                                @if ($gallery->isNotEmpty())
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px" x-data="{ rOpen: false, rImg: '' }">
                                        @foreach ($gallery as $media)
                                            <button type="button" @click="rImg = @js($media->getUrl()); rOpen = true"
                                                    style="width:64px;height:64px;border-radius:10px;overflow:hidden;border:1px solid var(--line)">
                                                <img src="{{ $media->getUrl() }}" alt="Review photo" style="width:100%;height:100%;object-fit:cover" loading="lazy">
                                            </button>
                                        @endforeach
                                        <template x-teleport="body">
                                            <div x-show="rOpen" x-cloak style="display:none" @keydown.escape.window="rOpen = false" @click.self="rOpen = false"
                                                 class="fixed inset-0 z-[99999] bg-black/90 backdrop-blur-sm flex items-center justify-center p-4">
                                                <button type="button" @click="rOpen = false" aria-label="Close" class="absolute top-5 right-5 text-white/70 hover:text-white text-3xl leading-none">×</button>
                                                <img :src="rImg" alt="" class="max-w-full max-h-[85vh] rounded-lg shadow-2xl">
                                            </div>
                                        </template>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p style="color:var(--mute)">Be the first to share your thoughts about this product.</p>
                        @endforelse

                        @if ($sortedReviews->count() > 3)
                            <div style="text-align:center">
                                <button type="button" class="cv-btn-s ghost" x-show="!all" @click="all = true">See all {{ $sortedReviews->count() }} reviews</button>
                                <button type="button" class="cv-btn-s ghost" x-show="all" x-cloak @click="all = false">Show less</button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══ SOCIAL PROOF (customer comment screenshots) ═══════════════ --}}
    @include('livewire.shop.partials.social-proof', ['product' => $product])

    {{-- ══ RELATED ═══════════════════════════════════════════════════ --}}
    @if ($related->isNotEmpty())
        <div class="cv-sh" style="margin-top:46px"><h2 style="font-size:28px">You may also like</h2>
            @if ($product->category)<a href="{{ route('category', $product->category->slug) }}">View all</a>@endif
        </div>
        <div class="cv-grid">
            @foreach ($related as $relatedProduct)
                @include('livewire.shop.partials.product-card', ['product' => $relatedProduct])
            @endforeach
        </div>
    @endif

    {{-- ══ RECENTLY VIEWED ═══════════════════════════════════════════ --}}
    @if ($recentlyViewed->isNotEmpty())
        <div class="cv-sh" style="margin-top:46px"><h2 style="font-size:28px">Recently viewed</h2></div>
        <div class="cv-grid">
            @foreach ($recentlyViewed as $viewed)
                @include('livewire.shop.partials.product-card', ['product' => $viewed])
            @endforeach
        </div>
    @endif

    {{-- Sticky mobile buy bar --}}
    <div class="cv-sticky">
        <div>
            <small>{{ $product->name }}@if ($selVariant) · {{ $selVariant->attribute_value }}@endif</small>
            <b>{{ $priceRange ? 'From ' : '' }}{{ $money($lineTotal) }}</b>
        </div>
        <button type="button" class="cv-b cv-b1" wire:click="buyNow" wire:loading.attr="disabled" wire:target="buyNow"
                @if ($isOut) disabled @endif>{{ $isOut ? 'Sold out' : 'Buy now' }}</button>
    </div>

    <script>
    function fireViewContent() {
        if (window.trackEvent) {
            window.trackEvent('view_item', {
                content_ids: ['{{ $product->id }}'],
                content_type: 'product',
                value: {{ $effectivePrice }},
                currency: 'BDT'
            });
        }
    }
    document.addEventListener('DOMContentLoaded', fireViewContent);
    document.addEventListener('livewire:navigated', fireViewContent);
    </script>
</div>
