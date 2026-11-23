@props(['field', 'label', 'sortField', 'sortDirection', 'align' => 'left'])

<th class="px-3 py-2 text-{{ $align }} text-[11px] font-semibold text-gray-500 uppercase tracking-wide select-none whitespace-nowrap">
    <button type="button" wire:click="sortBy('{{ $field }}')" class="inline-flex items-center gap-1 hover:text-gray-900 transition">
        {{ $label }}
        <span class="flex flex-col leading-none text-[8px] -space-y-0.5">
            <span class="{{ $sortField === $field && $sortDirection === 'asc' ? 'text-primary-600' : 'text-gray-300' }}">▲</span>
            <span class="{{ $sortField === $field && $sortDirection === 'desc' ? 'text-primary-600' : 'text-gray-300' }}">▼</span>
        </span>
    </button>
</th>
