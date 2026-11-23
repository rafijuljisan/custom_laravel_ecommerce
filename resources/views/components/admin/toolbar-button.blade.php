@props(['variant' => 'default', 'disabled' => false])

@php
    $variants = [
        'default' => 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50',
        'danger'  => 'bg-white border border-red-200 text-red-500 hover:bg-red-50',
        'primary' => 'bg-primary-600 text-white hover:bg-primary-700',
    ];

    $base = 'inline-flex items-center gap-1.5 px-3 h-9 rounded-sm text-sm font-medium transition-colors';
    $variantClasses = $variants[$variant] ?? $variants['default'];
    $disabledClasses = $disabled ? 'opacity-50 cursor-not-allowed pointer-events-none' : '';
@endphp

<button type="button"
    {{ $disabled ? 'disabled' : '' }}
    {{ $attributes->merge(['class' => "{$base} {$variantClasses} {$disabledClasses}"]) }}>
    {{ $slot }}
</button>
