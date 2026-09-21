<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <h2 class="text-base font-bold text-gray-900 mb-4">Upcoming Recurring</h2>

    <div class="divide-y divide-gray-50">
        @forelse ($items as $item)
            <div class="flex items-center justify-between py-2.5">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-800 truncate">{{ $item->name }}</p>
                    <p class="text-[11px] {{ $item->next_due_date->isPast() ? 'text-amber-600 font-bold' : 'text-gray-400' }}">
                        {{ $item->next_due_date->isPast() ? 'Due ' : '' }}{{ $item->next_due_date->format('M j, Y') }}
                    </p>
                </div>
                <p class="text-sm font-black text-gray-900 ml-3 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $item->amount, 2) }}</p>
            </div>
        @empty
            <p class="py-4 text-sm text-gray-400">No active recurring expenses.</p>
        @endforelse
    </div>
</div>
