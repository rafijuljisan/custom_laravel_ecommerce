@props([
    'label',
    'active' => false,
    // Optional number badge (e.g. how many options are selected). Overrides the active dot.
    'count'  => null,
    // 'auto' flips to the right edge when the panel would overflow the screen.
    // Or force 'left' / 'right'.
    'align'  => 'auto',
    // Tailwind width class for the popup panel.
    'width'  => 'w-56',
    // Close the panel after clicking a button/link inside it.
    'closeOnSelect' => true,
])

@php
    $align = in_array($align, ['auto', 'left', 'right'], true) ? $align : 'auto';
@endphp

<div class="relative w-full lg:w-auto"
     x-data="{
        open: false,
        right: {{ $align === 'right' ? 'true' : 'false' }},
        auto: {{ $align === 'auto' ? 'true' : 'false' }},
        toggle() {
            this.open = ! this.open;
            if (this.open && this.auto) {
                this.$nextTick(() => {
                    const panel = this.$refs.panel;
                    const rect  = this.$el.getBoundingClientRect();
                    this.right  = (rect.left + panel.offsetWidth) > (window.innerWidth - 8);
                });
            }
        }
     }"
     @click.outside="open = false"
     @keydown.escape.window="open = false">

    <button type="button" @click="toggle()"
        aria-haspopup="true" :aria-expanded="open.toString()"
        class="w-full lg:w-auto flex items-center justify-between lg:justify-start gap-1.5 px-3 py-2.5 rounded-xl border text-sm font-semibold transition whitespace-nowrap
               {{ $active ? 'border-primary-300 bg-primary-50 text-primary-700' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' }}">
        <span class="flex items-center gap-1.5 min-w-0">
            @if ($count)
                <span class="min-w-[18px] h-[18px] px-1 rounded-full bg-primary-600 text-white text-[10px] font-black inline-flex items-center justify-center">{{ $count }}</span>
            @elseif ($active)
                <span class="w-2 h-2 rounded-full bg-primary-600 shrink-0"></span>
            @else
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
            @endif
            <span class="truncate">{{ $label }}</span>
        </span>
        <svg class="w-3.5 h-3.5 opacity-60 shrink-0 transition-transform duration-150" :class="open ? 'rotate-180' : ''"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div x-ref="panel" x-show="open" x-cloak
         @if ($closeOnSelect) @click="if ($event.target.closest('button, a')) open = false" @endif
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         :class="right ? 'right-0 origin-top-right' : 'left-0 origin-top-left'"
         class="absolute z-30 mt-2 {{ $width }} max-w-[calc(100vw-2rem)] max-h-72 overflow-y-auto bg-white border border-gray-100 rounded-xl shadow-lg p-2">
        {{ $slot }}
    </div>
</div>
