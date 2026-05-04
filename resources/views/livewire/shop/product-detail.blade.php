<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-indigo-600">Home</a>
        <span>/</span>
        <a href="{{ route('shop') }}" class="hover:text-indigo-600">Shop</a>
        <span>/</span>
        @if ($product->category)
            <a href="{{ route('category', $product->category->slug) }}" class="hover:text-indigo-600">
                {{ $product->category->name }}
            </a>
            <span>/</span>
        @endif
        <span class="text-gray-900 font-medium truncate">{{ $product->name }}</span>
    </nav>

    {{-- Main Product Section --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-0">

            {{-- Product Image --}}
            <div class="relative bg-gray-50 flex items-center justify-center p-8 min-h-80">
                @if ($product->getFirstMediaUrl('products', 'large'))
                    <img src="{{ $product->getFirstMediaUrl('products', 'large') }}"
                         alt="{{ $product->name }}"
                         class="max-w-full max-h-96 object-contain rounded-2xl">
                @else
                    <div class="w-48 h-48 bg-gray-200 rounded-2xl flex items-center justify-center">
                        <svg class="w-20 h-20 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                  d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                @endif

                {{-- Badges --}}
                <div class="absolute top-4 left-4 flex flex-col gap-2">
                    @if ($product->is_featured)
                        <span class="bg-yellow-400 text-yellow-900 text-xs font-bold px-3 py-1 rounded-full">⭐ Featured</span>
                    @endif
                    @if ($product->discount_price)
                        <span class="bg-red-500 text-white text-xs font-bold px-3 py-1 rounded-full">
                            -{{ $product->discount_percent }}% OFF
                        </span>
                    @endif
                </div>
            </div>

            {{-- Product Info --}}
            <div class="p-6 sm:p-8 flex flex-col">

                {{-- Category --}}
                @if ($product->category)
                    <a href="{{ route('category', $product->category->slug) }}"
                       class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 mb-2 inline-block">
                        {{ $product->category->name }}
                    </a>
                @endif

                {{-- Name --}}
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-3">{{ $product->name }}</h1>

                {{-- Short Description --}}
                @if ($product->short_description)
                    <p class="text-gray-500 text-sm leading-relaxed mb-4">{{ $product->short_description }}</p>
                @endif

                {{-- Price --}}
                <div class="flex items-center gap-3 mb-6">
                    <span class="text-3xl font-bold text-gray-900">
                        ৳{{ number_format($this->effectivePrice, 2) }}
                    </span>
                    @if ($product->discount_price && !$selectedVariantId)
                        <span class="text-lg text-gray-400 line-through">
                            ৳{{ number_format($product->base_price, 2) }}
                        </span>
                        <span class="bg-red-100 text-red-700 text-sm font-bold px-2 py-0.5 rounded-lg">
                            Save ৳{{ number_format($product->base_price - $product->discount_price, 2) }}
                        </span>
                    @endif
                </div>

                {{-- Variants --}}
                @if ($product->variants->isNotEmpty())
                    @php $groupedVariants = $product->variants->groupBy('attribute_name'); @endphp
                    @foreach ($groupedVariants as $attrName => $variants)
                        <div class="mb-4">
                            <p class="text-sm font-semibold text-gray-700 mb-2">{{ $attrName }}</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($variants as $variant)
                                    <button wire:click="selectVariant({{ $variant->id }})"
                                            class="px-3 py-1.5 rounded-xl text-sm font-medium border-2 transition
                                                   {{ $selectedVariantId === $variant->id
                                                        ? 'border-indigo-600 bg-indigo-50 text-indigo-700'
                                                        : 'border-gray-200 text-gray-600 hover:border-indigo-300' }}">
                                        {{ $variant->attribute_value }}
                                        @if ($variant->price_adjustment != 0)
                                            <span class="text-xs ml-1 {{ $variant->price_adjustment > 0 ? 'text-red-500' : 'text-green-500' }}">
                                                {{ $variant->price_adjustment > 0 ? '+' : '' }}৳{{ number_format($variant->price_adjustment, 0) }}
                                            </span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif

                {{-- Quantity --}}
                <div class="mb-6">
                    <p class="text-sm font-semibold text-gray-700 mb-2">Quantity</p>
                    <div class="flex items-center gap-3">
                        <button wire:click="decrementQty"
                                class="w-9 h-9 rounded-xl border-2 border-gray-200 flex items-center justify-center text-gray-600 hover:border-indigo-400 transition font-bold text-lg">
                            −
                        </button>
                        <span class="w-10 text-center text-base font-bold text-gray-900">{{ $quantity }}</span>
                        <button wire:click="incrementQty"
                                class="w-9 h-9 rounded-xl border-2 border-gray-200 flex items-center justify-center text-gray-600 hover:border-indigo-400 transition font-bold text-lg">
                            +
                        </button>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-col sm:flex-row gap-3 mb-6">
                    <button wire:click="addToCart"
                            class="flex-1 flex items-center justify-center gap-2 border-2 border-indigo-600 text-indigo-600 hover:bg-indigo-50 font-semibold px-6 py-3 rounded-2xl transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        Add to Cart
                    </button>
                    <button wire:click="buyNow"
                            class="flex-1 flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-3 rounded-2xl transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        Buy Now
                    </button>
                </div>

                {{-- Tags --}}
                @if ($product->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-2 mb-4">
                        @foreach ($product->tags as $tag)
                            <span class="text-xs bg-gray-100 text-gray-600 px-3 py-1 rounded-full">
                                #{{ $tag->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                {{-- Trust Badges --}}
                <div class="border-t border-gray-100 pt-4 grid grid-cols-3 gap-3">
                    @foreach([
                        ['🚚', 'Fast Delivery'],
                        ['🔒', 'Secure Payment'],
                        ['🔄', 'Easy Returns'],
                    ] as [$icon, $label])
                        <div class="text-center">
                            <span class="text-xl block mb-1">{{ $icon }}</span>
                            <span class="text-xs text-gray-500">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Description & Attributes Tabs --}}
    @if ($product->description || $product->attributes->isNotEmpty())
        <div class="mt-8 bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden"
             x-data="{ tab: 'description' }">

            {{-- Tab Headers --}}
            <div class="flex border-b border-gray-100">
                @if ($product->description)
                    <button @click="tab = 'description'"
                            :class="tab === 'description' ? 'border-b-2 border-indigo-600 text-indigo-600' : 'text-gray-500'"
                            class="px-6 py-4 text-sm font-semibold transition">
                        Description
                    </button>
                @endif
                @if ($product->attributes->isNotEmpty())
                    <button @click="tab = 'specs'"
                            :class="tab === 'specs' ? 'border-b-2 border-indigo-600 text-indigo-600' : 'text-gray-500'"
                            class="px-6 py-4 text-sm font-semibold transition">
                        Specifications
                    </button>
                @endif
            </div>

            {{-- Tab Content --}}
            <div class="p-6 sm:p-8">
                @if ($product->description)
                    <div x-show="tab === 'description'" class="prose prose-sm max-w-none text-gray-600 leading-relaxed">
                        {!! nl2br(e($product->description)) !!}
                    </div>
                @endif

                @if ($product->attributes->isNotEmpty())
                    <div x-show="tab === 'specs'">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($product->attributes as $attr)
                                <div class="flex items-center gap-3 bg-gray-50 rounded-xl px-4 py-3">
                                    <span class="text-sm font-semibold text-gray-700 min-w-24">{{ $attr->attribute_key }}</span>
                                    <span class="text-sm text-gray-500">{{ $attr->attribute_value }}</span>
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
        <div class="mt-10">
            <h2 class="text-xl font-bold text-gray-900 mb-5">Related Products</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($related as $product)
                    @include('livewire.shop.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    @endif

</div>
