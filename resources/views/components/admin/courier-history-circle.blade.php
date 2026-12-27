@props(['order'])

@php
    $report = \App\Support\CourierReport::forOrder($order);
    $rate   = $report['rate'];

    $gradient = $rate === null
        ? 'conic-gradient(#e5e7eb 0 100%)'
        : "conic-gradient(#10b981 0 {$rate}%, #ef4444 {$rate}% 100%)";

    $border = match ($order->fraud_status) {
        'fraud'      => '#dc2626',
        'suspicious' => '#f59e0b',
        'safe'       => '#16a34a',
        default      => 'transparent',
    };

    $tip = ($rate !== null ? "Overall delivery: {$rate}%" : 'No delivery history')
        . "\n" . implode("\n", \App\Support\CourierReport::lines($report))
        . ($order->fraud_status ? "\nFraud status: " . ucfirst($order->fraud_status) : '');
@endphp

<span {{ $attributes->merge(['class' => 'relative inline-flex items-center justify-center w-9 h-9 rounded-full shrink-0']) }}
      style="background: {{ $gradient }}; box-shadow: 0 0 0 2px {{ $border }};"
      title="{{ $tip }}">
    <span class="w-6 h-6 rounded-full bg-white flex items-center justify-center text-[9px] font-black text-gray-700">
        {{ $rate !== null ? $rate . '%' : '?' }}
    </span>
</span>
