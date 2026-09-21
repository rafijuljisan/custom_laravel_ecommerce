@props(['rows' => [], 'tone' => 'neutral', 'title' => null])

@php
    $toneClasses = match ($tone) {
        'old'   => 'bg-red-50 border-red-100',
        'new'   => 'bg-green-50 border-green-100',
        default => 'bg-gray-50 border-gray-100',
    };
@endphp

<div class="min-w-0">
    @if ($title)
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">{{ $title }}</p>
    @endif

    <div class="rounded-lg border {{ $toneClasses }} px-3 py-2.5 space-y-1.5 text-xs text-gray-700">
        @foreach ($rows as $row)
            <p class="break-words">
                <span class="font-semibold text-gray-900">{{ $row['label'] }}:</span>
                @if ($row['value'] === null)
                    <span class="italic text-gray-400">None</span>
                @else
                    <span>{{ $row['value'] }}</span>
                @endif
            </p>
        @endforeach
    </div>
</div>
