<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-red-600 border border-red-600 rounded-sm font-semibold text-xs text-white hover:bg-red-700 hover:border-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-1 disabled:opacity-50 transition-colors']) }}>
    {{ $slot }}
</button>
