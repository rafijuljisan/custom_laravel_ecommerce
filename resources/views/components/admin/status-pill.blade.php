@props(['status', 'map' => []])

@php
    $default = [
        'pending'            => 'bg-amber-100 text-amber-800',
        'processing'         => 'bg-primary-100 text-primary-800',
        'shipped'            => 'bg-purple-100 text-purple-800',
        'out_for_delivery'   => 'bg-teal-100 text-teal-800',
        'delivered'          => 'bg-emerald-100 text-emerald-800',
        'cancelled'          => 'bg-red-100 text-red-800',
    ];

    $classes = $map[$status] ?? $default[$status] ?? 'bg-gray-100 text-gray-700';
@endphp

<span {{ $attributes->merge(['class' => "px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide inline-block $classes"]) }}>
    {{ str_replace('_', ' ', $status) }}
</span>
