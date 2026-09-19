@props(['label', 'active' => false])

<div class="relative" x-data="{ open: false }">
    <button type="button" @click="open = !open" @click.outside="open = false"
        class="flex items-center gap-1.5 px-3 py-2.5 rounded-xl border text-sm font-semibold transition whitespace-nowrap
               {{ $active ? 'border-primary-300 bg-primary-50 text-primary-700' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' }}">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        {{ $label }}
        <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         class="absolute z-30 mt-2 w-56 bg-white border border-gray-100 rounded-xl shadow-lg p-2 left-0">
        {{ $slot }}
    </div>
</div>
