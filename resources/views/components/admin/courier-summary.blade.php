@props(['order'])

@php
    $report = \App\Support\CourierReport::forOrder($order);

    [$label, $class] = match ($report['level']) {
        'good'   => ['Good', 'bg-emerald-100 text-emerald-800'],
        'medium' => ['Medium', 'bg-amber-100 text-amber-800'],
        'risky'  => ['Risky', 'bg-red-100 text-red-800'],
        'new'    => ['New customer', 'bg-sky-100 text-sky-800'],
        default  => ['Not checked', 'bg-gray-100 text-gray-600'],
    };

    if ($report['basis'] === 'counts') {
        $label .= " · {$report['success']}/{$report['total']}";
    } elseif ($report['basis'] === 'ratio') {
        $label .= " · {$report['rate']}%";
    } elseif ($report['level'] === 'unchecked' && ($report['rows']['pathao']['rating'] ?? null)) {
        $label = 'Pathao: ' . $report['rows']['pathao']['rating'];
    }
@endphp

<div>
    <span class="keep-colors inline-block px-1.5 py-0.5 rounded text-[10px] font-bold {{ $class }}"
          title="{{ implode("\n", \App\Support\CourierReport::lines($report)) }}">
        {{ $label }}
    </span>
</div>
