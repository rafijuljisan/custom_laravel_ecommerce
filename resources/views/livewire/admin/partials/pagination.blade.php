@php
    // ---- Brand styling: change these classes to restyle all admin pagination ----
    $activeClasses   = 'bg-indigo-600 border-indigo-600 text-white shadow-sm';
    $hoverClasses    = 'hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200';
    $focusClasses    = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-1';
    // -----------------------------------------------------------------------------

    $baseClasses     = 'inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-full border px-3 text-sm font-medium transition-colors duration-150';
    $idleClasses     = 'border-gray-200 bg-white text-gray-600';
    $disabledClasses = 'border-gray-200 bg-gray-50 text-gray-300 cursor-not-allowed';
    $pageName        = $paginator->getPageName();
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-wrap items-center justify-center gap-1 py-3">

        {{-- Previous --}}
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" aria-label="Previous page" class="{{ $baseClasses }} {{ $disabledClasses }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </span>
        @else
            <button type="button"
                    wire:click="previousPage('{{ $pageName }}')"
                    wire:loading.attr="disabled"
                    rel="prev"
                    aria-label="Previous page"
                    class="{{ $baseClasses }} {{ $idleClasses }} {{ $hoverClasses }} {{ $focusClasses }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>
        @endif

        {{-- Page numbers (only available for length-aware paginators) --}}
        @isset($elements)
            @foreach ($elements as $element)
                {{-- "Three Dots" separator --}}
                @if (is_string($element))
                    <span aria-disabled="true" class="hidden h-9 min-w-[2.25rem] select-none items-center justify-center text-sm text-gray-400 sm:inline-flex">{{ $element }}</span>
                @endif

                {{-- Page links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span wire:key="admin-paginator-{{ $pageName }}-page-{{ $page }}"
                                  aria-current="page"
                                  class="{{ $baseClasses }} {{ $activeClasses }}">{{ $page }}</span>
                        @else
                            <button type="button"
                                    wire:key="admin-paginator-{{ $pageName }}-page-{{ $page }}"
                                    wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                                    aria-label="Go to page {{ $page }}"
                                    class="hidden sm:inline-flex {{ $baseClasses }} {{ $idleClasses }} {{ $hoverClasses }} {{ $focusClasses }}">{{ $page }}</button>
                        @endif
                    @endforeach
                @endif
            @endforeach
        @endisset

        {{-- Next --}}
        @if ($paginator->hasMorePages())
            <button type="button"
                    wire:click="nextPage('{{ $pageName }}')"
                    wire:loading.attr="disabled"
                    rel="next"
                    aria-label="Next page"
                    class="{{ $baseClasses }} {{ $idleClasses }} {{ $hoverClasses }} {{ $focusClasses }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        @else
            <span aria-disabled="true" aria-label="Next page" class="{{ $baseClasses }} {{ $disabledClasses }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </span>
        @endif
    </nav>
@endif
