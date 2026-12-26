<article wire:key="io-card-{{ $io->id }}"
    class="flex flex-col gap-3 bg-white rounded-2xl border border-slate-200 border-t-4 {{ $heatBorder }} p-4 shadow-sm transition hover:shadow-md">

    <header class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <h3 class="text-base font-black text-slate-900 truncate">{{ $io->name ?: 'Unnamed customer' }}</h3>
            <p class="text-sm font-mono text-slate-600">{{ $io->phone ?: 'No phone' }}</p>
        </div>
        <div class="text-right shrink-0">
            @if ($io->total)
                <p class="text-lg font-black text-slate-900">৳{{ number_format($io->total, 0) }}</p>
            @endif
            <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold {{ $heatBadge }}">{{ $heatLabel }}</span>
        </div>
    </header>

    <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
        <x-admin.source-badge :source="$io->traffic_source" />
        <span class="capitalize">{{ str_replace('_', ' ', $io->source) }}</span>
        @if ($io->attempts > 1)
            <span class="font-bold text-amber-700">{{ $io->attempts }}× attempts</span>
        @endif
        <span class="ml-auto">{{ $io->last_activity_at?->diffForHumans() }}</span>
    </div>

    @if ($io->shipping_address || $io->email)
        <p class="text-xs text-slate-500 truncate" title="{{ $io->shipping_address }}">
            {{ collect([$io->shipping_address, $io->city])->filter()->implode(', ') ?: $io->email }}
        </p>
    @endif

    @if ($io->failed_reason)
        <p class="rounded-lg bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 line-clamp-2">{{ $io->failed_reason }}</p>
    @endif

    <button type="button" wire:click="openCartEditor({{ $io->id }})" title="Edit cart"
        class="w-full text-left rounded-xl bg-slate-50 hover:bg-slate-100 px-3 py-2 transition">
        @forelse (array_slice($cart, 0, 2) as $line)
            <span class="block text-xs font-semibold text-slate-700 truncate">
                {{ (int) ($line['quantity'] ?? 1) }} × {{ $line['name'] ?? 'Unknown product' }}
                @if (! empty($line['variant'])) ({{ $line['variant'] }}) @endif
            </span>
        @empty
            <span class="block text-xs text-slate-500">No products. Tap to add.</span>
        @endforelse
        @if (count($cart) > 2)
            <span class="block text-[11px] font-bold text-primary-700">+{{ count($cart) - 2 }} more</span>
        @endif
    </button>

    <div class="mt-auto space-y-2.5">
        @include('livewire.admin.partials.incomplete-note')
        @include('livewire.admin.partials.incomplete-status-select')
        @include('livewire.admin.partials.incomplete-actions', ['stretch' => true])
    </div>
</article>
