<button type="button" wire:click="openStaffNote({{ $io->id }})"
    title="{{ filled($io->staff_note) ? $io->staff_note : 'Add note' }}"
    class="block w-full text-left rounded-sm rounded-tr-2xl px-3 py-2 text-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500
        {{ filled($io->staff_note) ? 'bg-[#fef3a7] text-amber-950 font-medium shadow-sm hover:shadow' : 'border border-dashed border-amber-300 text-amber-800 font-bold hover:bg-amber-50' }}">
    <span class="block line-clamp-2 break-words">{{ filled($io->staff_note) ? $io->staff_note : '+ Add note' }}</span>
</button>
