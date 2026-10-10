{{--
    Variant chooser popup. Rendered once in the shop layout (theme-neutral Tailwind).
    Opened by the `open-variant-picker` event; see App\Livewire\Shop\VariantPicker.
--}}
<div>
    @if ($open && $product)
        @php
            $money       = fn ($n) => '৳' . str_replace('.00', '', number_format((float) $n, 2));
            $fallbackImg = $product->primary_image_url;
        @endphp

        <div x-data
             @keydown.escape.window="$wire.close()"
             wire:click.self="close"
             role="dialog" aria-modal="true" aria-label="অপশন নির্বাচন করুন"
             class="fixed inset-0 z-[9990] flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm sm:p-4 overscroll-contain">

            <div class="w-full sm:max-w-md bg-white text-gray-900 rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[85vh] flex flex-col overflow-hidden">

                {{-- Header --}}
                <div class="flex items-start justify-between gap-3 px-5 pt-4 pb-3 border-b border-gray-100">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-gray-400">অপশন নির্বাচন করুন</p>
                        <h3 class="text-sm font-bold text-gray-900 truncate">{{ $product->name }}</h3>
                    </div>
                    <button type="button" wire:click="close" aria-label="Close"
                            class="shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition text-xl leading-none">×</button>
                </div>

                @if ($added)
                    {{-- Confirmation (cart mode) --}}
                    <div class="px-5 py-8 text-center">
                        <div class="mx-auto mb-3 w-12 h-12 rounded-full bg-green-100 text-green-600 flex items-center justify-center text-2xl">✓</div>
                        <p class="text-base font-bold text-gray-900">Added to cart!</p>
                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <button type="button" wire:click="close"
                                    class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition">
                                Continue shopping
                            </button>
                            <a href="{{ route('cart') }}"
                               class="px-4 py-2.5 rounded-xl bg-gray-900 text-white text-sm font-semibold text-center hover:bg-gray-800 transition">
                                View cart
                            </a>
                        </div>
                    </div>
                @else
                    {{-- Variant list --}}
                    <div class="overflow-y-auto px-4 py-3 space-y-2">
                        @if ($error)
                            <p role="alert" class="text-xs font-semibold text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2">⚠ {{ $error }}</p>
                        @endif

                        @foreach ($product->variants as $variant)
                            @php
                                $out   = $variant->isOutOfStock();
                                $img   = $variant->image
                                            ? ($variant->image->getUrl('thumb') ?: $variant->image->getUrl())
                                            : $fallbackImg;
                                $title = $variant->variant_title ?: ($variant->attribute_name . ': ' . $variant->attribute_value);
                            @endphp

                            <button type="button"
                                    wire:key="vp-variant-{{ $variant->id }}"
                                    wire:click="choose({{ $variant->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="choose"
                                    @disabled($out)
                                    class="w-full flex items-center gap-3 p-2.5 rounded-xl border text-left transition
                                           {{ $out ? 'border-gray-100 bg-gray-50 opacity-60 cursor-not-allowed' : 'border-gray-200 hover:border-gray-900 hover:bg-gray-50' }}">
                                <span class="w-12 h-12 rounded-lg overflow-hidden bg-gray-100 shrink-0">
                                    @if ($img)
                                        <img src="{{ $img }}" alt="" class="w-full h-full object-cover" loading="lazy">
                                    @endif
                                </span>

                                <span class="flex-1 min-w-0">
                                    <span class="block text-sm font-semibold text-gray-900 truncate {{ $out ? 'line-through' : '' }}">{{ $title }}</span>
                                    @if ($variant->variant_title)
                                        <span class="block text-[11px] text-gray-400 truncate">{{ $variant->attribute_name }}: {{ $variant->attribute_value }}</span>
                                    @endif
                                </span>

                                <span class="shrink-0 text-right">
                                    @if ($out)
                                        <span class="text-[11px] font-bold uppercase text-red-500">Sold out</span>
                                    @else
                                        <span class="text-sm font-bold text-gray-900">{{ $money($variant->effective_price) }}</span>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
