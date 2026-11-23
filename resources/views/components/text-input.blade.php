@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 rounded-sm px-2.5 py-1.5 text-sm disabled:bg-gray-50 disabled:text-gray-400']) }}>
