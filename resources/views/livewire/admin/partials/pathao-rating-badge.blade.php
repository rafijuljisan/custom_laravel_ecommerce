@if ($order->pathao_rating)
    @php
        $ratingClass = match (true) {
            str_contains($order->pathao_rating, 'excellent'), str_contains($order->pathao_rating, 'good') => 'bg-emerald-100 text-emerald-800',
            str_contains($order->pathao_rating, 'moderate'), str_contains($order->pathao_rating, 'average') => 'bg-amber-100 text-amber-800',
            str_contains($order->pathao_rating, 'risk'), str_contains($order->pathao_rating, 'bad'), str_contains($order->pathao_rating, 'poor') => 'bg-red-100 text-red-800',
            default => 'bg-gray-100 text-gray-700',
        };
    @endphp
    <span class="keep-colors inline-block px-1.5 py-0.5 rounded text-[10px] font-bold {{ $ratingClass }}" title="Pathao customer rating">
        Pathao: {{ \Illuminate\Support\Str::headline($order->pathao_rating) }}
    </span>
@endif
