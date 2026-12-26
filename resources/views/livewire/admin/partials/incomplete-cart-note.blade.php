@php $cart = \App\Services\IncompleteCartService::lines($io); @endphp

<div class="mt-2.5 rounded-xl border border-gray-200 p-2.5">
    <div class="flex items-center justify-between gap-2 mb-1.5">
        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Cart ({{ count($cart) }})</span>
        <button type="button" wire:click="openCartEditor({{ $io->id }})"
            class="text-xs font-bold text-primary-700 hover:underline">Add / Edit</button>
    </div>
    @forelse ($cart as $line)
        <div class="flex items-start justify-between gap-2 text-xs py-0.5">
            <span class="font-semibold text-gray-800 break-words min-w-0">
                {{ $line['name'] ?? 'Unknown product' }}
                @if (! empty($line['variant'])) <span class="text-primary-600">({{ $line['variant'] }})</span> @endif
                <span class="text-gray-500">× {{ (int) ($line['quantity'] ?? 1) }}</span>
            </span>
            <span class="font-bold text-gray-900 whitespace-nowrap">৳{{ number_format((float) ($line['price'] ?? 0) * (int) ($line['quantity'] ?? 1), 2) }}</span>
        </div>
    @empty
        <p class="text-xs text-gray-400">No products recorded.</p>
    @endforelse
</div>

@if (filled($io->staff_note))
    {{-- Saved note: ruled yellow paper with a folded top-right corner --}}
    <button type="button" wire:click="openStaffNote({{ $io->id }})" title="Edit note"
        class="relative mt-2.5 block w-full text-left bg-[#fef3a7] rounded-sm rounded-bl-lg px-3 pt-2.5 pb-2 shadow-[0_2px_5px_rgba(146,100,10,0.25)] transition hover:shadow-[0_4px_10px_rgba(146,100,10,0.3)] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
        <span aria-hidden="true"
            class="absolute top-0 right-0 w-4 h-4 rounded-bl-md bg-[linear-gradient(225deg,#ffffff_50%,#f3d35b_50%)] shadow-[-1px_1px_2px_rgba(146,100,10,0.2)]"></span>

        <span class="block pr-3 text-xs font-medium leading-5 text-amber-950 whitespace-pre-line break-words bg-[repeating-linear-gradient(to_bottom,transparent_0px,transparent_19px,rgba(180,130,20,0.22)_19px,rgba(180,130,20,0.22)_20px)]">{{ $io->staff_note }}</span>

        <span class="block mt-1.5 text-[10px] text-amber-700">
            @if ($io->staff_note_updated_at)
                Updated {{ $io->staff_note_updated_at->diffForHumans() }},
            @endif
            tap to edit
        </span>
    </button>
@else
    {{-- Empty note: small paper tab, clearly not a form field --}}
    <button type="button" wire:click="openStaffNote({{ $io->id }})"
        class="relative mt-2.5 self-start inline-flex items-center gap-1.5 bg-[#fffbe0] border border-dashed border-amber-400 rounded-sm rounded-bl-lg pl-2.5 pr-5 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-[#fef3a7] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
        <span aria-hidden="true"
            class="absolute -top-px -right-px w-3 h-3 border-l border-b border-amber-400 rounded-bl bg-[linear-gradient(225deg,#ffffff_50%,#fde68a_50%)]"></span>
        <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.862 4.487l1.688-1.688a1.875 1.875 0 112.652 2.652L8.582 18.07 4.5 19.5l1.43-4.082L16.862 4.487z"/>
        </svg>
        Add note
    </button>
@endif
