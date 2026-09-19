@props(['variant' => 'default', 'disabled' => false])

@php
    $variants = [
        'default' => 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50',
        'danger'  => 'bg-white border border-red-200 text-red-500 hover:bg-red-50',
        'primary' => 'bg-primary-600 text-white hover:bg-primary-700 shadow-sm',
    ];

    $base = 'inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition';
    $variantClasses = $variants[$variant] ?? $variants['default'];
    $disabledClasses = $disabled ? 'opacity-50 cursor-not-allowed pointer-events-none' : '';
@endphp

<button type="button"
    {{ $disabled ? 'disabled' : '' }}
    {{ $attributes->merge(['class' => "{$base} {$variantClasses} {$disabledClasses}"]) }}>
    {{ $slot }}
</button>
