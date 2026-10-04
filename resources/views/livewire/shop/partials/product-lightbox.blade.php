{{--
    Fullscreen image lightbox (theme-neutral Tailwind markup).
    Must be rendered INSIDE the page's root x-data scope, which supplies
    `active`, `count` and `modalOpen`. Must NOT sit inside an element that has
    backdrop-filter/transform, or position:fixed would be trapped inside it.
    Expects: $images (collection of {url, alt_text}), $product.
--}}
@if ($images->isNotEmpty())
    <div wire:ignore
         x-show="modalOpen"
         x-data="{ zoomed: false, sx: 0, sy: 0 }"
         x-effect="if (!modalOpen) zoomed = false"
         x-transition:enter="transition duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.window="
            if (!modalOpen) return;
            if ($event.key === 'Escape') { modalOpen = false; return; }
            if ($event.key === 'z') { zoomed = !zoomed; return; }
            if (zoomed) return;
            if ($event.key === 'ArrowLeft')  active = (active - 1 + count) % count;
            if ($event.key === 'ArrowRight') active = (active + 1) % count;
         "
         @click.self="modalOpen = false"
         x-cloak style="display:none"
         class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/85 backdrop-blur-sm p-4">

        <div class="relative w-full max-w-4xl" @click.stop>
            <button type="button" @click="modalOpen = false"
                    class="absolute -top-11 right-0 flex items-center gap-1.5 text-white/80 hover:text-white transition text-sm font-semibold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                Close
            </button>

            <div class="relative bg-black/5 rounded-2xl overflow-hidden h-[55vh] sm:h-[70vh] max-h-[85vh]">

                {{-- Fit view: whole image visible, swipe to change on mobile --}}
                <div x-show="!zoomed"
                     class="absolute inset-0 flex items-center justify-center p-2 sm:p-4 touch-pan-y"
                     @touchstart="sx = $event.changedTouches[0].screenX; sy = $event.changedTouches[0].screenY"
                     @touchend="
                        let dx = $event.changedTouches[0].screenX - sx;
                        let dy = $event.changedTouches[0].screenY - sy;
                        if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
                            active = dx < 0 ? (active + 1) % count : (active - 1 + count) % count;
                        }
                     ">
                    @foreach ($images as $i => $img)
                        <img src="{{ $img->url }}" alt="{{ $img->alt_text ?? $product->name }}"
                             x-show="active === {{ $i }}"
                             loading="{{ $i === 0 ? 'eager' : 'lazy' }}" decoding="async"
                             @click="zoomed = true"
                             class="max-w-full max-h-full w-auto h-auto object-contain select-none cursor-zoom-in">
                    @endforeach
                </div>

                {{-- Zoomed view: grid + `safe center` keeps every edge reachable by scrolling --}}
                <div x-show="zoomed" x-cloak
                     class="absolute inset-0 overflow-auto cursor-grab active:cursor-grabbing"
                     style="-webkit-overflow-scrolling: touch; touch-action: pan-x pan-y pinch-zoom; display: grid; place-items: safe center;">
                    @foreach ($images as $i => $img)
                        <img src="{{ $img->url }}" alt="{{ $img->alt_text ?? $product->name }}"
                             x-show="active === {{ $i }}" loading="lazy" decoding="async"
                             @click="zoomed = false" style="grid-area: 1 / 1;"
                             class="max-w-none w-auto h-auto scale-150 sm:scale-[1.8] select-none cursor-zoom-out">
                    @endforeach
                </div>

                <span x-show="!zoomed" x-cloak
                      class="hidden sm:flex absolute bottom-3 left-1/2 -translate-x-1/2 items-center gap-1.5 text-[11px] font-semibold text-white/80 bg-black/30 backdrop-blur-sm px-3 py-1 rounded-full pointer-events-none">
                    Click to zoom
                </span>

                @if ($images->count() > 1)
                    <button type="button" @click.stop="active = (active - 1 + count) % count" aria-label="Previous image"
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/25 hover:bg-black/45 text-white flex items-center justify-center transition z-10">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button type="button" @click.stop="active = (active + 1) % count" aria-label="Next image"
                            class="absolute right-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/25 hover:bg-black/45 text-white flex items-center justify-center transition z-10">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                @endif
            </div>

            @if ($images->count() > 1)
                <div class="flex justify-center gap-2 mt-4 overflow-x-auto pb-1">
                    @foreach ($images as $i => $img)
                        <button type="button" @click="active = {{ $i }}; zoomed = false" aria-label="Photo {{ $i + 1 }}"
                                class="w-14 h-14 rounded-xl overflow-hidden border-2 flex-shrink-0 transition-all"
                                :class="active === {{ $i }} ? 'border-sky-300 shadow-md' : 'border-white/30 hover:border-white/60'">
                            <img src="{{ $img->url }}" alt="" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
