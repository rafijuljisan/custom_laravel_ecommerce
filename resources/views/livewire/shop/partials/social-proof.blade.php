{{--
    Protected social proof carousel for product detail pages (all themes).
    Swipe / arrows only: no zoom, no lightbox, no save.
    Expects $product. Renders nothing when the product has no social_proof screenshots.
    Colors use currentColor so it adapts to light and dark themes.
--}}
@php
    $proofUrls  = $product->socialProofItems()->pluck('url')->values();
    $proofCount = $proofUrls->count();
@endphp

@if ($proofCount > 0)
<section class="spd" id="customer-feedback" wire:ignore
         x-data="{
            total: {{ $proofCount }},
            cur: 0,
            slide(d) {
                const track = this.$refs.track;
                const first = track.querySelector('.spd-slide');
                if (!first) return;
                track.scrollBy({ left: d * (first.offsetWidth + 12), behavior: 'smooth' });
            },
            syncCurrent(track) {
                const first = track.querySelector('.spd-slide');
                if (!first) return;
                this.cur = Math.min(this.total - 1, Math.max(0, Math.round(track.scrollLeft / (first.offsetWidth + 12))));
            }
         }"
         @contextmenu.prevent
         @dragstart.prevent
         @selectstart.prevent>

    <style>
        .spd { margin-top: 32px; }
        .spd-card { border: 1px solid color-mix(in srgb, currentColor 14%, transparent); border-radius: 16px; padding: 20px; background: color-mix(in srgb, currentColor 3%, transparent); }
        .spd-head { margin-bottom: 14px; }
        .spd-title { font-size: 1.25rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; }
        .spd-sub { margin-top: 2px; font-size: .75rem; opacity: .6; }
        .spd-wrap { position: relative; }
        .spd-track { display: flex; gap: 12px; overflow-x: auto; scroll-snap-type: x mandatory; padding: 4px 2px 10px; scrollbar-width: none; -ms-overflow-style: none; -webkit-overflow-scrolling: touch; }
        .spd-track::-webkit-scrollbar { display: none; }
        .spd-slide { position: relative; flex: 0 0 min(86%, 340px); height: min(540px, 76vh); scroll-snap-align: start; background: #fff; border: 1px solid rgba(15, 23, 42, .12); border-radius: 14px; padding: 6px; overflow: hidden; cursor: default; -webkit-user-select: none; user-select: none; -webkit-touch-callout: none; }
        .spd-slide img { width: 100%; height: 100%; object-fit: contain; border-radius: 9px; display: block; pointer-events: none; -webkit-user-drag: none; }
        /* Transparent shield above the image: right-click and long-press never reach the <img> */
        .spd-slide::after { content: ''; position: absolute; inset: 0; }
        .spd-nav { display: none; position: absolute; top: 50%; transform: translateY(-50%); width: 36px; height: 36px; border-radius: 9999px; border: 1px solid rgba(15, 23, 42, .12); background: rgba(255, 255, 255, .96); color: #111827; font-size: 1.4rem; font-weight: 700; line-height: 1; align-items: center; justify-content: center; box-shadow: 0 4px 14px rgba(15, 23, 42, .18); cursor: pointer; z-index: 2; }
        .spd-nav.prev { left: -10px; }
        .spd-nav.next { right: -10px; }
        .spd-meta { display: flex; justify-content: center; gap: 10px; margin-top: 6px; font-size: .75rem; font-weight: 600; opacity: .65; }
        @media (min-width: 768px) {
            .spd-card { padding: 28px; }
            .spd-slide { flex-basis: 320px; }
            .spd-nav { display: flex; }
        }
    </style>

    <div class="spd-card">
        <div class="spd-head">
            <h2 class="spd-title">What customers are saying</h2>
            <p class="spd-sub">Real comments from our customers.</p>
        </div>

        <div class="spd-wrap">
            @if ($proofCount > 1)
                <button type="button" class="spd-nav prev" @click="slide(-1)" aria-label="Previous screenshot">&#8249;</button>
                <button type="button" class="spd-nav next" @click="slide(1)" aria-label="Next screenshot">&#8250;</button>
            @endif

            <div class="spd-track" x-ref="track" @scroll.passive.debounce.60ms="syncCurrent($el)">
                @foreach ($proofUrls as $i => $url)
                    <div class="spd-slide">
                        <img src="{{ $url }}" alt="Customer comment {{ $i + 1 }}" loading="lazy" decoding="async" draggable="false">
                    </div>
                @endforeach
            </div>

            @if ($proofCount > 1)
                <div class="spd-meta"><span x-text="(cur + 1) + ' / ' + total"></span></div>
            @endif
        </div>
    </div>
</section>
@endif
