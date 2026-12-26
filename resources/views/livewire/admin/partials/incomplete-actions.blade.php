<div class="flex items-center gap-2">
    @if ($io->phone)
        <a href="tel:{{ $io->phone }}"
            class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition">
            Call
        </a>
    @endif

    <button type="button" wire:click="openConfirmIncomplete({{ $io->id }})"
        class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold shadow-sm transition {{ $stretch ? 'flex-1' : '' }}">
        Confirm
    </button>

    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
        <button type="button" @click="open = ! open" :aria-expanded="open" aria-label="More actions"
            class="w-10 h-10 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-black">⋯</button>

        <div x-show="open" x-cloak x-transition
            class="absolute right-0 bottom-12 z-20 w-40 rounded-xl border border-slate-200 bg-white p-1 shadow-xl">
            <button type="button" wire:click="openCartEditor({{ $io->id }})" @click="open = false"
                class="block w-full text-left rounded-lg px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Edit cart</button>
            <button type="button" wire:click="markIncompleteAbandoned({{ $io->id }})" @click="open = false"
                class="block w-full text-left rounded-lg px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Abandon</button>
            <button type="button" wire:click="deleteIncompleteOrder({{ $io->id }})"
                wire:confirm="Remove this incomplete order record?"
                class="block w-full text-left rounded-lg px-3 py-2 text-xs font-bold text-red-600 hover:bg-red-50">Delete</button>
        </div>
    </div>
</div>
