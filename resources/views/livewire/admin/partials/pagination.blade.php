@php
    // ---- Brand styling: uses the primary-* CSS variables from tailwind.config.js ----
    $activeClasses = 'bg-primary-600 border-primary-600 text-white shadow-sm';
    $hoverClasses  = 'hover:bg-primary-50 hover:text-primary-700 hover:border-primary-100';
    $focusClasses  = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-1';
    // ---------------------------------------------------------------------------------

    $baseClasses     = 'inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-full border px-3 text-sm font-medium transition-colors duration-150';
    $idleClasses     = 'border-gray-200 bg-white text-gray-600';
    $disabledClasses = 'border-gray-200 bg-gray-50 text-gray-300 cursor-not-allowed';
    $pageName        = $paginator->getPageName();

    // Per-page selector is shown only when the component uses the WithPerPage trait.
    $supportsPerPage = isset($this) && method_exists($this, 'perPageOptions') && property_exists($this, 'perPage');
    $perPageOptions  = $supportsPerPage ? $this->perPageOptions() : [];
    $total           = method_exists($paginator, 'total') ? $paginator->total() : null;
    $showPerPage     = $supportsPerPage && $total !== null && $total > min($perPageOptions);
    $showWrapper     = $paginator->hasPages() || $showPerPage;
@endphp

@if ($showWrapper)
    <div class="flex flex-col items-center gap-3 py-3 md:flex-row md:justify-between">

        {{-- Results summary --}}
        <div class="text-sm text-gray-500 md:min-w-[12rem]">
            @if ($total !== null && $paginator->count() > 0)
                Showing <span class="font-semibold text-gray-700">{{ $paginator->firstItem() }}</span>
                to <span class="font-semibold text-gray-700">{{ $paginator->lastItem() }}</span>
                of <span class="font-semibold text-gray-700">{{ number_format($total) }}</span> results
            @endif
        </div>

        {{-- Page buttons --}}
        @if ($paginator->hasPages())
            <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-wrap items-center justify-center gap-1">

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
                        @if (is_string($element))
                            <span aria-disabled="true" class="hidden h-9 min-w-[2.25rem] select-none items-center justify-center text-sm text-gray-400 sm:inline-flex">{{ $element }}</span>
                        @endif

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

        {{-- Per-page selector --}}
        <div class="flex items-center justify-end gap-2 md:min-w-[12rem]">
            @if ($showPerPage)
                <label for="per-page-{{ $pageName }}" class="text-sm text-gray-500">Per page</label>
                <select id="per-page-{{ $pageName }}"
                        wire:model.live="perPage"
                        class="h-9 rounded-full border border-gray-200 bg-white py-0 pl-3 pr-8 text-sm font-medium text-gray-600 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            @endif
        </div>
    </div>
@endif
