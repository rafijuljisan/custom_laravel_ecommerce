@props([
    'on'    => false,
    'color' => 'primary',   // primary | amber | red | green
    'size'  => 'md',        // md | sm
    'label' => null,
])

@php
    $onClass = match ($color) {
        'amber' => 'bg-amber-500',
        'red'   => 'bg-red-500',
        'green' => 'bg-green-500',
        default => 'bg-primary-600',
    };

    [$track, $knob, $shift] = $size === 'sm'
        ? ['h-4 w-7', 'h-3 w-3', 'translate-x-3']
        : ['h-5 w-9', 'h-4 w-4', 'translate-x-4'];
@endphp

<button type="button"
        role="switch"
        aria-checked="{{ $on ? 'true' : 'false' }}"
        @if ($label) aria-label="{{ $label }}" @endif
        {{ $attributes->class([
            'relative inline-flex shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors',
            'focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-1',
            $track,
            $on ? $onClass : 'bg-gray-300',
        ]) }}>
    <span class="{{ $knob }} inline-block transform rounded-full bg-white shadow transition {{ $on ? $shift : 'translate-x-0' }}"></span>
</button>
