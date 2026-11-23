@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-xs text-gray-600 mb-1']) }}>
    {{ $value ?? $slot }}
</label>
