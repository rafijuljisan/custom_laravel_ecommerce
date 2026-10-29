@props(['events', 'max' => 12])

@php
    $events = collect($events)->sortBy('event_at')->values();
    $total  = $events->count();
    $shown  = $events->slice(-$max)->values(); // latest $max events
@endphp

@if ($total > 0)
    <div {{ $attributes->merge(['class' => 'flex items-center flex-wrap gap-1 mt-1.5 max-w-[190px]']) }}>
        @if ($total > $max)
            <span class="text-[9px] font-bold text-gray-400" title="{{ $total - $max }} earlier event(s)">+{{ $total - $max }}</span>
        @endif

        @foreach ($shown as $event)
            @php
                $isRider = str_starts_with(strtolower((string) $event->message), 'rider note');

                $color = match ($event->derived_status) {
                    'delivered'             => 'bg-emerald-500',
                    'returned', 'returning' => 'bg-orange-500',
                    'cancelled'             => 'bg-red-500',
                    'assigned_for_delivery' => 'bg-purple-500',
                    'shipped'               => 'bg-blue-500',
                    default                 => $isRider ? 'bg-amber-400' : 'bg-gray-300',
                };

                $tip = $event->message . ($event->event_at ? ' · ' . $event->event_at->format('d M, h:i A') : '');
            @endphp

            <span title="{{ $tip }}"
                  class="inline-block rounded-full shrink-0 {{ $color }} {{ $loop->last ? 'w-3 h-3 ring-2 ring-offset-1 ring-gray-300' : 'w-2.5 h-2.5' }}"></span>
        @endforeach
    </div>
@endif
