{{--
    Glass shop / category list. Included from livewire/shop/product-list.blade.php
    when store_theme = glass. Same Livewire properties/actions as the classic page.
--}}
@php
    $targets = 'q, category, sort, min_price, max_price, inStockOnly, perPage, featuredOnly, flashOnly, onSaleOnly, minRating, selectedTags';

    $currentCategory = $currentCategory ?? null;
    $title = $currentCategory?->name
        ?? ($category ? ucfirst(str_replace('-', ' ', $category)) : 'All products');

    $hasPrice    = $min_price !== '' || $max_price !== '';
    $activeCount = collect([
        $q !== '', $category !== '', $hasPrice, $inStockOnly, $featuredOnly, $flashOnly,
        $onSaleOnly, $minRating !== '', ! empty($selectedTags),
    ])->filter()->count();
@endphp

<div class="gl-w gl-shop-wrap" id="gl-shop-top"
     x-data="{ filterOpen: false }"
     x-effect="document.body.style.overflow = (filterOpen && window.innerWidth <= 900) ? 'hidden' : ''"
     @keydown.escape.window="filterOpen = false">

    {{-- Header --}}
    <div class="gl-shop-h">
        <h1>{{ $title }}</h1>
        <p>{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>
    </div>

    @if (session()->has('cart_success'))
        <div class="gl-flashmsg" role="status" x-data x-init="setTimeout(() => $el.remove(), 3000)">{{ session('cart_success') }}</div>
    @endif
    @if (session()->has('cart_error'))
        <p class="gl-err" role="alert" x-data x-init="setTimeout(() => $el.remove(), 4000)">⚠ {{ session('cart_error') }}</p>
    @endif

    <div class="gl-shop">

        {{-- ══ FILTERS ═══════════════════════════════════════════════ --}}
        <div x-show="filterOpen" x-cloak style="display:none"
             x-transition.opacity.duration.300ms class="gl-fback" @click="filterOpen = false" aria-hidden="true"></div>

        <aside class="gl-filter gl-glass" :class="{ 'open': filterOpen }" aria-label="Filters">
            <div class="gl-fhead">
                <b>Filters</b>
                <span style="display:flex;align-items:center;gap:14px">
                    @if ($activeCount > 0)
                        <button type="button" wire:click="clearFilters" @click="filterOpen = false">Clear all</button>
                    @endif
                    <button type="button" class="gl-fclose" @click="filterOpen = false" aria-label="Close filters">×</button>
                </span>
            </div>

            <div class="gl-fs">
                <h3>Search</h3>
                <input type="text" class="gl-fin" wire:model.live.debounce.400ms="q" placeholder="Product name…" aria-label="Search products">
            </div>

            <div class="gl-fs">
                <h3>Category</h3>
                <select class="gl-fin" wire:model.live="category" aria-label="Category">
                    <option value="">All categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->slug }}">{{ $cat->name }} ({{ $cat->products_count + $cat->children->sum('products_count') }})</option>
                        @foreach ($cat->children as $child)
                            <option value="{{ $child->slug }}">&nbsp;&nbsp;— {{ $child->name }} ({{ $child->products_count }})</option>
                        @endforeach
                    @endforeach
                </select>
            </div>

            <div class="gl-fs">
                <h3>Price range (৳)</h3>
                <div class="gl-range">
                    <input type="number" min="0" class="gl-fin" wire:model.live.debounce.500ms="min_price" placeholder="Min" aria-label="Minimum price">
                    <span>—</span>
                    <input type="number" min="0" class="gl-fin" wire:model.live.debounce.500ms="max_price" placeholder="Max" aria-label="Maximum price">
                </div>
            </div>

            <div class="gl-fs">
                <h3>Minimum rating</h3>
                <div class="gl-stars">
                    @foreach ([1, 2, 3, 4, 5] as $star)
                        <button type="button" class="{{ (string) $minRating === (string) $star ? 'on' : '' }}"
                                wire:click="$set('minRating', {{ (string) $minRating === (string) $star ? "''" : $star }})"
                                aria-label="{{ $star }} stars and up">{{ $star }}★</button>
                    @endforeach
                </div>
            </div>

            <div class="gl-fs">
                <h3>Quick filters</h3>
                <button type="button" class="gl-tg {{ $inStockOnly ? 'on' : '' }}" wire:click="$toggle('inStockOnly')" aria-pressed="{{ $inStockOnly ? 'true' : 'false' }}"><span>In stock only</span><i></i></button>
                <button type="button" class="gl-tg {{ $featuredOnly ? 'on' : '' }}" wire:click="$toggle('featuredOnly')" aria-pressed="{{ $featuredOnly ? 'true' : 'false' }}"><span>★ Featured only</span><i></i></button>
                <button type="button" class="gl-tg {{ $onSaleOnly ? 'on' : '' }}" wire:click="$toggle('onSaleOnly')" aria-pressed="{{ $onSaleOnly ? 'true' : 'false' }}"><span>On sale</span><i></i></button>
                <button type="button" class="gl-tg flash {{ $flashOnly ? 'on' : '' }}" wire:click="$toggle('flashOnly')" aria-pressed="{{ $flashOnly ? 'true' : 'false' }}"><span>⚡ Flash sale only</span><i></i></button>
            </div>

            @if ($allTags->isNotEmpty())
                <div class="gl-fs">
                    <h3>Tags</h3>
                    <div class="gl-tagwrap">
                        @foreach ($allTags as $tag)
                            <button type="button" wire:key="gl-tag-{{ $tag->id }}" wire:click="toggleTag(@js($tag->name))"
                                    class="gl-tagb {{ in_array($tag->name, $selectedTags) ? 'on' : '' }}">#{{ $tag->name }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
        </aside>

        {{-- ══ RESULTS ═══════════════════════════════════════════════ --}}
        <div style="min-width:0">

            <div class="gl-tbar gl-glass">
                <div class="gl-tbar-l">
                    <button type="button" class="gl-fbtn" @click="filterOpen = true">
                        ☰ Filters {{ $activeCount > 0 ? '(' . $activeCount . ')' : '' }}
                    </button>

                    <span>Showing <b>{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}</b> of <b>{{ $products->total() }}</b></span>

                    @if ($q !== '')
                        <span class="gl-pill-f">“{{ $q }}” <button type="button" wire:click="$set('q', '')" aria-label="Remove search filter">×</button></span>
                    @endif
                    @if ($category !== '')
                        <span class="gl-pill-f">{{ $title }} <button type="button" wire:click="$set('category', '')" aria-label="Remove category filter">×</button></span>
                    @endif
                    @if ($hasPrice)
                        <span class="gl-pill-f">৳{{ $min_price !== '' ? $min_price : '0' }} – {{ $max_price !== '' ? '৳' . $max_price : 'any' }}
                            <button type="button" wire:click="$set('min_price', ''); $set('max_price', '')" aria-label="Remove price filter">×</button></span>
                    @endif
                    @if ($minRating !== '')
                        <span class="gl-pill-f">{{ $minRating }}★ &amp; up <button type="button" wire:click="$set('minRating', '')" aria-label="Remove rating filter">×</button></span>
                    @endif
                    @if ($inStockOnly)
                        <span class="gl-pill-f">In stock <button type="button" wire:click="$set('inStockOnly', false)" aria-label="Remove in-stock filter">×</button></span>
                    @endif
                    @if ($featuredOnly)
                        <span class="gl-pill-f">Featured <button type="button" wire:click="$set('featuredOnly', false)" aria-label="Remove featured filter">×</button></span>
                    @endif
                    @if ($onSaleOnly)
                        <span class="gl-pill-f">On sale <button type="button" wire:click="$set('onSaleOnly', false)" aria-label="Remove on-sale filter">×</button></span>
                    @endif
                    @if ($flashOnly)
                        <span class="gl-pill-f">Flash sale <button type="button" wire:click="$set('flashOnly', false)" aria-label="Remove flash-sale filter">×</button></span>
                    @endif
                    @foreach ($selectedTags as $tagName)
                        <span class="gl-pill-f">#{{ $tagName }} <button type="button" wire:click="toggleTag(@js($tagName))" aria-label="Remove tag filter">×</button></span>
                    @endforeach
                </div>

                <div class="gl-tbar-r">
                    <select class="gl-fin" wire:model.live="sort" aria-label="Sort by">
                        <option value="latest">Latest arrivals</option>
                        <option value="featured">Featured first</option>
                        <option value="price_low">Price: low to high</option>
                        <option value="price_high">Price: high to low</option>
                        <option value="top_rated">Top rated</option>
                    </select>
                    <select class="gl-fin" wire:model.live="perPage" aria-label="Products per page">
                        <option value="12">12 / page</option>
                        <option value="24">24 / page</option>
                        <option value="48">48 / page</option>
                        <option value="96">96 / page</option>
                    </select>
                </div>
            </div>

            @if ($products->isNotEmpty())
                {{-- Skeletons while a filter request is in flight --}}
                <div wire:loading wire:target="{{ $targets }}" class="gl-grid gl-grid-3">
                    @for ($i = 0; $i < 6; $i++)
                        <div class="gl-card gl-skel" aria-hidden="true">
                            <div class="gl-im"></div>
                            <div class="gl-cb"><i></i><i style="width:60%"></i><i style="width:40%;margin-top:6px"></i></div>
                        </div>
                    @endfor
                </div>

                <div wire:loading.remove wire:target="{{ $targets }}" class="gl-grid gl-grid-3">
                    @foreach ($products as $product)
                        <div wire:key="gl-prod-{{ $product->id }}">
                            @include('livewire.shop.partials.product-card', ['product' => $product])
                        </div>
                    @endforeach
                </div>

                @include('livewire.shop.themes.glass.pagination', ['paginator' => $products])
            @else
                <div class="gl-empty gl-glass">
                    <h3>No products found</h3>
                    <p>We couldn't find anything matching your filters. Try broadening your search or clearing a filter.</p>
                    <button type="button" class="gl-btn" wire:click="clearFilters">Clear all filters</button>
                </div>
            @endif
        </div>
    </div>
</div>
