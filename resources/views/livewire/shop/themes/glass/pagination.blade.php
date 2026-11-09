{{--
    Glass pagination for Livewire (WithPagination) components.
    Usage: @include('livewire.shop.themes.glass.pagination', ['paginator' => $products])
    Scrolls back to the top of the list (#gl-shop-top, or #cv-shop-top on the flash-sale page).
--}}
@php
    $cur   = $paginator->currentPage();
    $last  = $paginator->lastPage();
    $pages = collect([1, $last])
                ->merge(range(max(1, $cur - 2), min($last, $cur + 2)))
                ->unique()->sort()->values();
    $scroll = "\$nextTick(() => (document.getElementById('gl-shop-top') || document.getElementById('cv-shop-top'))?.scrollIntoView({ behavior: 'smooth', block: 'start' }))";
@endphp

@if ($last > 1)
    <nav class="gl-pager" aria-label="Pagination">
        <button type="button" wire:click="previousPage" x-on:click="{{ $scroll }}"
                @disabled($paginator->onFirstPage()) aria-label="Previous page">‹</button>

        @foreach ($pages as $i => $p)
            @if ($i > 0 && $p - $pages[$i - 1] > 1)
                <span class="gap" aria-hidden="true">…</span>
            @endif
            <button type="button" wire:key="gl-page-{{ $p }}"
                    wire:click="gotoPage({{ $p }})" x-on:click="{{ $scroll }}"
                    class="{{ $p === $cur ? 'on' : '' }}"
                    @if ($p === $cur) aria-current="page" @endif
                    aria-label="Page {{ $p }}">{{ $p }}</button>
        @endforeach

        <button type="button" wire:click="nextPage" x-on:click="{{ $scroll }}"
                @disabled(! $paginator->hasMorePages()) aria-label="Next page">›</button>
    </nav>
@endif
