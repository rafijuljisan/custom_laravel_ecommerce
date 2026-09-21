<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <h2 class="text-base font-bold text-gray-900 mb-4">Financial Period</h2>

    @if ($current)
        <p class="text-xl font-black text-gray-900">{{ $current->name }}</p>
        <p class="text-xs text-gray-400 mt-1">
            {{ $current->starts_on->format('M j') }} – {{ $current->ends_on->format('M j, Y') }}
        </p>
        <span class="inline-block mt-3 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
            {{ $current->isOpen() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
            {{ $current->status }}
        </span>
    @else
        <p class="text-sm text-gray-400">No period exists for today yet. One is created automatically with the first entry.</p>
    @endif

    @if ($overdue > 0)
        <div class="mt-5 p-3 rounded-xl bg-amber-50 border border-amber-100 text-xs font-semibold text-amber-700">
            {{ $overdue }} past {{ Str::plural('period', $overdue) }} still open and ready to close.
        </div>
    @endif
</div>
