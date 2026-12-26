<article wire:key="io-row-{{ $io->id }}"
    class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1.5fr)_minmax(0,1fr)_180px_auto] items-center gap-3 bg-white rounded-xl border border-slate-200 border-l-4 {{ $heatBorder }} px-4 py-3 shadow-sm transition hover:shadow-md">

    <div class="min-w-0">
        <div class="flex items-center gap-2">
            <h3 class="text-sm font-black text-slate-900 truncate">{{ $io->name ?: 'Unnamed customer' }}</h3>
            <span class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $heatBadge }}">{{ $heatLabel }}</span>
        </div>
        <p class="text-xs font-mono text-slate-600">{{ $io->phone ?: 'No phone' }}</p>
        <p class="text-[11px] text-slate-500">
            {{ $io->last_activity_at?->diffForHumans() }}
            @if ($io->attempts > 1) <span class="font-bold text-amber-700">({{ $io->attempts }}× attempts)</span> @endif
        </p>
    </div>

    <div class="min-w-0">
        <p class="text-xs font-semibold text-slate-700 truncate">
            @if (count($cart))
                {{ (int) ($cart[0]['quantity'] ?? 1) }} × {{ $cart[0]['name'] ?? 'Unknown product' }}
                @if (count($cart) > 1) <span class="text-primary-700">+{{ count($cart) - 1 }} more</span> @endif
            @else
                No products recorded
            @endif
        </p>
        <p class="text-sm font-black text-slate-900">{{ $io->total ? '৳' . number_format($io->total, 0) : '' }}</p>
        @if ($io->failed_reason)
            <p class="text-[11px] font-semibold text-red-600 truncate" title="{{ $io->failed_reason }}">{{ $io->failed_reason }}</p>
        @endif
    </div>

    <div class="min-w-0">
        @include('livewire.admin.partials.incomplete-note')
    </div>

    @include('livewire.admin.partials.incomplete-status-select')
    @include('livewire.admin.partials.incomplete-actions', ['stretch' => false])
</article>
