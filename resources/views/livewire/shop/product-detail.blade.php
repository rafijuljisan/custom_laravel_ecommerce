<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-gray-500 mb-8 font-medium overflow-x-auto whitespace-nowrap pb-2 sidebar-scroll">
        <a href="{{ route('home') }}" class="hover:text-primary-600 transition-colors">Home</a>
        <svg class="w-3.5 h-3.5 text-gray-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <a href="{{ route('shop') }}" class="hover:text-primary-600 transition-colors">Shop</a>

        @if ($product->category)
            <svg class="w-3.5 h-3.5 text-gray-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('category', $product->category->slug) }}" class="hover:text-primary-600 transition-colors">
                {{ $product->category->name }}
            </a>
        @endif

        <svg class="w-3.5 h-3.5 text-gray-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-gray-900 font-bold truncate">{{ $product->name }}</span>
    </nav>

    {{-- Main Product Section --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-0">

            {{-- Product Image --}}
            <div class="relative bg-gray-50/50 flex items-center justify-center p-8 lg:p-12 min-h-[300px] sm:min-h-[400px] border-b lg:border-b-0 lg:border-r border-gray-100 group">
                @if ($product->getFirstMediaUrl('products', 'large'))
                    <img src="{{ $product->getFirstMediaUrl('products', 'large') }}"
                         alt="{{ $product->name }}"
                         class="max-w-full max-h-[450px] object-contain rounded-2xl group-hover:scale-105 transition-transform duration-500">
                @else
                    <div class="w-48 h-48 bg-gray-100 rounded-full flex items-center justify-center border border-gray-200/50">
                        <svg class="w-20 h-20 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                @endif

                {{-- Badges --}}
                <div class="absolute top-5 left-5 flex flex-col gap-2">
                    @if ($product->is_featured)
                        <span class="bg-yellow-400 text-yellow-900 text-[11px] font-extrabold px-3 py-1 rounded-full shadow-sm uppercase tracking-wider">
                            Featured
                        </span>
                    @endif
                    @if ($product->discount_price)
                        <span class="bg-red-500 text-white text-[11px] font-extrabold px-3 py-1 rounded-full shadow-sm tracking-wider">
                            -{{ $product->discount_percent }}% OFF
                        </span>
                    @endif
                </div>
            </div>

            {{-- Product Info --}}
            <div class="p-6 sm:p-10 lg:p-12 flex flex-col justify-center">

                {{-- Category --}}
                @if ($product->category)
                    <a href="{{ route('category', $product->category->slug) }}"
                       class="text-xs font-bold tracking-wider text-primary-600 uppercase hover:text-primary-800 mb-3 inline-block transition-colors">
                        {{ $product->category->name }}
                    </a>
                @endif

                {{-- Name --}}
                <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 mb-4 tracking-tight leading-tight">
                    {{ $product->name }}
                </h1>

                {{-- Short Description --}}
                @if ($product->short_description)
                    <p class="text-gray-500 text-base leading-relaxed mb-6">{{ $product->short_description }}</p>
                @endif

                {{-- Price --}}
                <div class="flex items-baseline gap-3 mb-8">
                    <span class="text-4xl font-extrabold text-gray-900 tracking-tight">
                        ৳{{ number_format($this->effectivePrice, 2) }}
                    </span>
                    @if ($product->discount_price && !$selectedVariantId)
                        <span class="text-lg font-medium text-gray-400 line-through decoration-gray-300">
                            ৳{{ number_format($product->base_price, 2) }}
                        </span>
                        <span class="bg-green-50 text-green-700 text-xs font-bold px-2.5 py-1 rounded-md ml-2 border border-green-100">
                            Save ৳{{ number_format($product->base_price - $product->discount_price, 2) }}
                        </span>
                    @endif
                </div>

                {{-- Variants --}}
                @if ($product->variants->isNotEmpty())
                    @php $groupedVariants = $product->variants->groupBy('attribute_name'); @endphp
                    @foreach ($groupedVariants as $attrName => $variants)
                        <div class="mb-6">
                            <p class="text-sm font-bold text-gray-900 mb-3">{{ $attrName }}</p>
                            <div class="flex flex-wrap gap-2.5">
                                @foreach ($variants as $variant)
                                    <button wire:click="selectVariant({{ $variant->id }})"
                                            class="px-4 py-2 rounded-xl text-sm font-bold transition-all duration-200 border-2
                                                   {{ $selectedVariantId === $variant->id
                                                        ? 'border-primary-600 bg-primary-50 text-primary-700 shadow-sm'
                                                        : 'border-gray-200 bg-white text-gray-600 hover:border-primary-300' }}">
                                        {{ $variant->attribute_value }}
                                        @if ($variant->price_adjustment != 0)
                                            <span class="text-xs ml-1 {{ $variant->price_adjustment > 0 ? 'text-gray-500' : 'text-green-600' }}">
                                                ({{ $variant->price_adjustment > 0 ? '+' : '' }}৳{{ number_format($variant->price_adjustment, 0) }})
                                            </span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif

                {{-- Quantity --}}
                <div class="mb-8">
                    <p class="text-sm font-bold text-gray-900 mb-3">Quantity</p>
                    <div class="flex items-center w-max bg-gray-50 border border-gray-200 rounded-xl p-1">
                        <button wire:click="decrementQty"
                                class="w-10 h-10 rounded-lg flex items-center justify-center text-gray-600 hover:bg-white hover:text-primary-600 hover:shadow-sm transition-all font-medium text-lg">
                            −
                        </button>
                        <span class="w-12 text-center text-base font-extrabold text-gray-900">{{ $quantity }}</span>
                        <button wire:click="incrementQty"
                                class="w-10 h-10 rounded-lg flex items-center justify-center text-gray-600 hover:bg-white hover:text-primary-600 hover:shadow-sm transition-all font-medium text-lg">
                            +
                        </button>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-col sm:flex-row gap-4 mb-8">
                    <button wire:click="addToCart"
                            wire:loading.attr="disabled"
                            wire:target="addToCart"
                            class="relative flex-1 flex items-center justify-center gap-2 bg-primary-50 hover:bg-primary-100 disabled:opacity-70 disabled:cursor-not-allowed text-primary-700 font-extrabold px-6 py-4 rounded-xl transition duration-300 text-base overflow-hidden">

                        {{-- Default State --}}
                        <span wire:loading.remove wire:target="addToCart" class="flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                            </svg>
                            Add to Cart
                        </span>

                        {{-- Loading State --}}
                        <span wire:loading wire:target="addToCart" class="flex items-center justify-center gap-2">
                            <svg class="animate-spin w-5 h-5 text-primary-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Adding...
                        </span>
                    </button>
                    <button wire:click="buyNow"
                            class="flex-1 flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-extrabold px-6 py-4 rounded-xl shadow-md hover:shadow-lg transition duration-300 transform hover:-translate-y-0.5 text-base">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        Buy It Now
                    </button>
                </div>

                {{-- Tags --}}
                @if ($product->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-2 mb-6">
                        @foreach ($product->tags as $tag)
                            <span class="text-xs font-medium bg-gray-100 text-gray-600 px-3 py-1.5 rounded-md hover:bg-gray-200 transition-colors cursor-default">
                                #{{ $tag->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                {{-- Trust Badges --}}
                <div class="border-t border-gray-100 pt-6 grid grid-cols-3 gap-4">
                    @foreach([
                        ['🚚', 'Fast Delivery'],
                        ['🔒', 'Secure Payment'],
                        ['🔄', 'Easy Returns'],
                    ] as [$icon, $label])
                        <div class="text-center bg-gray-50/50 rounded-xl p-3 border border-gray-100">
                            <span class="text-2xl block mb-1.5">{{ $icon }}</span>
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wide">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Description & Attributes Tabs --}}
    @if ($product->description || $product->attributes->isNotEmpty())
        <div class="mt-10 bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden"
             x-data="{ tab: 'description' }">

            {{-- Tab Headers --}}
            <div class="flex border-b border-gray-100 bg-gray-50/30 px-4 sm:px-8 pt-4 gap-6 overflow-x-auto sidebar-scroll">
                @if ($product->description)
                    <button @click="tab = 'description'"
                            :class="tab === 'description' ? 'border-b-2 border-primary-600 text-primary-600 font-extrabold' : 'border-b-2 border-transparent text-gray-500 font-bold hover:text-gray-700'"
                            class="pb-4 text-sm tracking-wide uppercase transition-colors whitespace-nowrap">
                        Description
                    </button>
                @endif
                @if ($product->attributes->isNotEmpty())
                    <button @click="tab = 'specs'"
                            :class="tab === 'specs' ? 'border-b-2 border-primary-600 text-primary-600 font-extrabold' : 'border-b-2 border-transparent text-gray-500 font-bold hover:text-gray-700'"
                            class="pb-4 text-sm tracking-wide uppercase transition-colors whitespace-nowrap">
                        Specifications
                    </button>
                @endif
            </div>

            {{-- Tab Content --}}
            <div class="p-6 sm:p-10">
                @if ($product->description)
                    <div x-show="tab === 'description'"
                         x-transition:enter="transition opacity duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         class="prose prose-sm sm:prose-base max-w-none text-gray-600 leading-relaxed font-medium">
                        {!! nl2br(e($product->description)) !!}
                    </div>
                @endif

                @if ($product->attributes->isNotEmpty())
                    <div x-show="tab === 'specs'"
                         x-transition:enter="transition opacity duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($product->attributes as $attr)
                                <div class="flex items-center gap-4 bg-gray-50/80 border border-gray-100 rounded-xl px-5 py-3.5">
                                    <span class="text-sm font-bold text-gray-900 min-w-[120px]">{{ $attr->attribute_key }}</span>
                                    <span class="text-sm font-medium text-gray-600">{{ $attr->attribute_value }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Related Products --}}
    @if ($related->isNotEmpty())
        <div class="mt-16">
            <div class="flex items-end justify-between mb-8">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">You Might Also Like</h2>
                    <p class="text-sm sm:text-base text-gray-500 mt-2">Similar products to {{ $product->name }}</p>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5 sm:gap-6">
                @foreach ($related as $relatedProduct)
                    @include('livewire.shop.partials.product-card', ['product' => $relatedProduct])
                @endforeach
            </div>
        </div>
    @endif

</div>
