@props(['order'])

@php
    $couriers = ['steadfast', 'pathao', 'redx', 'paperfly', 'carrybee'];
    $fraudRaw = is_array($order->fraud_data) ? $order->fraud_data : [];

    $success = 0;
    $cancel  = 0;
    $lines   = [];

    foreach ($couriers as $key) {
        $cd = $fraudRaw[$key] ?? null;

        if (! is_array($cd) || isset($cd['error'])) {
            continue;
        }

        $s = (int) ($cd['success'] ?? 0);
        $c = (int) ($cd['cancel'] ?? 0);

        $success += $s;
        $cancel  += $c;
        $lines[]  = ucfirst($key) . ": ✓{$s} ✗{$c}";
    }

    $delivered = 0.0;
    $cancelled = 0.0;
    $returned  = 0.0;
    $hasData   = false;

    if (($success + $cancel) > 0) {
        // Combined across every courier that returned data.
        $total     = $success + $cancel;
        $delivered = $success / $total * 100;
        $cancelled = $cancel / $total * 100;
        $hasData   = true;
    } else {
        // Fall back to the Steadfast History card data.
        $sf = is_array($order->steadfast_check_data) ? $order->steadfast_check_data : [];

        if ($order->steadfast_checked_at && $sf !== [] && ($sf['has_history'] ?? true) !== false) {
            $delivered = (float) ($sf['delivery_ratio'] ?? 0);
            $cancelled = (float) ($sf['cancellation_ratio'] ?? 0);
            $returned  = (float) ($sf['return_ratio'] ?? 0);
            $hasData   = true;
            $lines[]   = 'Steadfast: ' . round($delivered) . '% delivered, ' . round($cancelled) . '% cancelled, ' . round($returned) . '% returned';
        }
    }

    $delivered = max(0, min(100, $delivered));
    $cancelled = max(0, min(100 - $delivered, $cancelled));
    $returned  = max(0, min(100 - $delivered - $cancelled, $returned));

    $a = $delivered;
    $b = $a + $cancelled;
    $c = $b + $returned;

    $gradient = $hasData
        ? "conic-gradient(#10b981 0 {$a}%, #ef4444 {$a}% {$b}%, #f97316 {$b}% {$c}%, #d1d5db {$c}% 100%)"
        : 'conic-gradient(#e5e7eb 0 100%)';

    $border = match ($order->fraud_status) {
        'fraud'      => '#dc2626',
        'suspicious' => '#f59e0b',
        'safe'       => '#16a34a',
        default      => 'transparent',
    };

    $tip = $hasData
        ? 'Courier history: ' . round($delivered) . '% delivered · ' . round($cancelled) . '% cancelled'
            . ($returned > 0 ? ' · ' . round($returned) . '% returned' : '')
            . ($lines ? "\n" . implode("\n", $lines) : '')
        : 'Courier history: not checked yet';

    if ($order->fraud_status) {
        $tip .= "\nFraud status: " . ucfirst($order->fraud_status);
    }
@endphp

<span {{ $attributes->merge(['class' => 'relative inline-flex items-center justify-center w-9 h-9 rounded-full shrink-0']) }}
      style="background: {{ $gradient }}; box-shadow: 0 0 0 2px {{ $border }};"
      title="{{ $tip }}">
    <span class="w-6 h-6 rounded-full bg-white flex items-center justify-center text-[9px] font-black text-gray-700">
        {{ $hasData ? round($delivered) . '%' : '?' }}
    </span>
</span>
