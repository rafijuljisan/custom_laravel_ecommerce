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

<button type="button" wire:click="openStaffNote({{ $io->id }})"
    class="mt-2 w-full text-left rounded-xl border border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-900">
    @if ($io->staff_note)
        <span class="block whitespace-pre-line break-words">📝 {{ $io->staff_note }}</span>
        <span class="block text-[10px] text-amber-600 mt-1">Updated {{ $io->staff_note_updated_at?->diffForHumans() }} · tap to edit</span>
    @else
        <span class="font-bold">+ Add note</span>
    @endif
</button>
