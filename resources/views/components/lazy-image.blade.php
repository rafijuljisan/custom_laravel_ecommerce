@props([
    'src'     => '',
    'webp'    => null,
    'thumb'   => null,
    'alt'     => '',
    'class'   => '',
    'width'   => null,
    'height'  => null,
])

<picture>
    {{-- WebP source (modern browsers) --}}
    @if($webp)
        <source
            type="image/webp"
            data-srcset="{{ $webp }}"
            srcset="{{ $thumb ?? $webp }}"
        >
    @endif

    {{-- Fallback img tag --}}
    <img
        src="{{ $thumb ?? $src }}"
        data-src="{{ $src }}"
        alt="{{ $alt }}"
        loading="lazy"
        decoding="async"
        @if($width) width="{{ $width }}" @endif
        @if($height) height="{{ $height }}" @endif
        class="lazyload transition-opacity duration-300 opacity-0 {{ $class }}"
        onload="this.classList.remove('opacity-0')"
    />
</picture>
