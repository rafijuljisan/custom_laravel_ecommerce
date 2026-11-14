@props(['placement' => 'top', 'size' => 'md'])

@php
    $enabled = (bool) (int) \App\Models\Setting::get('scroller_enabled', '0');
    $visible = (bool) (int) \App\Models\Setting::get('scroller_show_' . $placement, '1');

    $messages = collect(preg_split('/\r\n|\r|\n/', (string) \App\Models\Setting::get('scroller_text', '')))
        ->map(fn ($line) => trim($line))
        ->filter()
        ->values();

    $show = $enabled && $visible && $messages->isNotEmpty();
@endphp

@if ($show)
    @php
        // Characters in one pass (+ separator), used to size the loop and speed.
        $chars    = max(1, $messages->sum(fn ($m) => mb_strlen($m) + 4));
        // Repeat the messages so one group is always wider than a wide screen (seamless loop).
        $repeat   = min(12, max(1, (int) ceil(300 / $chars)));
        // Constant, readable speed regardless of text length.
        $duration = max(20, (int) round($chars * $repeat * 0.18));
        $isTop    = $placement === 'top';
    @endphp

    @once
        <style>
            /* Text sizes: sm = 14/15px, md = 16/18px (default), lg = 18/22px */
            .sc-marquee { line-height: 1.6; }
            .sc-sm { font-size: 0.875rem; }
            .sc-md { font-size: 1rem; }
            .sc-lg { font-size: 1.125rem; }
            @media (min-width: 768px) {
                .sc-sm { font-size: 0.9375rem; }
                .sc-md { font-size: 1.125rem; }
                .sc-lg { font-size: 1.375rem; }
            }
            .sc-track { display: flex; width: max-content; animation: sc-scroll var(--sc-duration, 30s) linear infinite; }
            .sc-group { display: flex; flex-shrink: 0; align-items: center; }
            .sc-item  { white-space: nowrap; padding: 0 1.5rem; }
            .sc-sep   { opacity: .7; }
            .sc-marquee:hover .sc-track { animation-play-state: paused; }
            @keyframes sc-scroll { from { transform: translateX(0); } to { transform: translateX(-50%); } }
            @media (prefers-reduced-motion: reduce) { .sc-track { animation: none; } }
        </style>
    @endonce

    <div {{ $attributes->merge(['class' => 'sc-marquee sc-' . (in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md') . ' overflow-hidden bg-primary-600 text-white font-semibold py-2.5 ' . ($isTop ? '' : 'rounded-xl')]) }}
         role="marquee" aria-label="Announcement">
        <div class="sc-track" style="--sc-duration: {{ $duration }}s">
            @for ($g = 0; $g < 2; $g++)
                <div class="sc-group" @if ($g === 1) aria-hidden="true" @endif>
                    @for ($r = 0; $r < $repeat; $r++)
                        @foreach ($messages as $message)
                            <span class="sc-item">{{ $message }}</span>
                            <span class="sc-sep" aria-hidden="true">✦</span>
                        @endforeach
                    @endfor
                </div>
            @endfor
        </div>
    </div>
@endif
