@props(['status', 'map' => []])

@php
    // Mirrors Order::STATUS_META colors. Full class names are written out on
    // purpose so Tailwind can detect them (no dynamic class building).
    $default = [
        'pending'               => 'bg-amber-100 text-amber-800',
        'scheduled'             => 'bg-sky-100 text-sky-800',
        'on_hold'               => 'bg-slate-200 text-slate-700',
        'processing'            => 'bg-blue-100 text-blue-800',
        'shipped'               => 'bg-indigo-100 text-indigo-800',
        'assigned_for_delivery' => 'bg-purple-100 text-purple-800',
        'out_for_delivery'      => 'bg-purple-100 text-purple-800', // legacy key
        'delivered'             => 'bg-emerald-100 text-emerald-800',
        'returning'             => 'bg-orange-100 text-orange-800',
        'returned'              => 'bg-rose-100 text-rose-800',
        'cancelled'             => 'bg-red-100 text-red-800',
    ];

    $classes = $map[$status] ?? $default[$status] ?? 'bg-gray-100 text-gray-700';
@endphp

<span {{ $attributes->merge(['class' => "px-1.5 py-0.5 rounded-sm text-[10px] font-semibold uppercase tracking-wide inline-block $classes"]) }}>
    {{ str_replace('_', ' ', $status) }}
</span>
