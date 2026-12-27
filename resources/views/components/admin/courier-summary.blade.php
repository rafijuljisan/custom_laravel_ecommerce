@props(['order'])

@php
    $report = \App\Support\CourierReport::forOrder($order);

    $class = match ($report['level']) {
        'good'   => 'bg-emerald-100 text-emerald-800',
        'medium' => 'bg-amber-100 text-amber-800',
        'risky'  => 'bg-red-100 text-red-800',
        'new'    => 'bg-sky-100 text-sky-800',
        default  => 'bg-gray-100 text-gray-600',
    };
@endphp

<div>
    <span class="keep-colors inline-block px-1.5 py-0.5 rounded text-[10px] font-bold {{ $class }}"
          title="{{ implode("\n", \App\Support\CourierReport::lines($report)) }}">
        {{ \App\Support\CourierReport::badgeLabel($report) }}
    </span>
</div>
