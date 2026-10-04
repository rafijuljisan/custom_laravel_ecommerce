{{--
    Ocean Caravan pagination for Livewire (WithPagination) components.
    Usage: @include('livewire.shop.themes.caravan.pagination', ['paginator' => $products])
    Scrolls back to the top of the list (#cv-shop-top) after a page change.
--}}
@php
    $cur   = $paginator->currentPage();
    $last  = $paginator->lastPage();
    $pages = collect([1, $last])
                ->merge(range(max(1, $cur - 2), min($last, $cur + 2)))
                ->unique()->sort()->values();
    $scroll = "\$nextTick(() => document.getElementById('cv-shop-top')?.scrollIntoView({ behavior: 'smooth', block: 'start' }))";
@endphp

@if ($last > 1)
    <nav class="cv-pager" aria-label="Pagination">
        <button type="button" wire:click="previousPage" x-on:click="{{ $scroll }}"
                @disabled($paginator->onFirstPage()) aria-label="Previous page">‹</button>

        @foreach ($pages as $i => $p)
            @if ($i > 0 && $p - $pages[$i - 1] > 1)
                <span class="gap" aria-hidden="true">…</span>
            @endif
            <button type="button" wire:key="cv-page-{{ $p }}"
                    wire:click="gotoPage({{ $p }})" x-on:click="{{ $scroll }}"
                    class="{{ $p === $cur ? 'on' : '' }}"
                    @if ($p === $cur) aria-current="page" @endif
                    aria-label="Page {{ $p }}">{{ $p }}</button>
        @endforeach

        <button type="button" wire:click="nextPage" x-on:click="{{ $scroll }}"
                @disabled(! $paginator->hasMorePages()) aria-label="Next page">›</button>
    </nav>
@endif
