<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-primary-600 border border-primary-600 rounded-sm font-semibold text-xs text-white hover:bg-primary-700 hover:border-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-1 disabled:opacity-50 transition-colors']) }}>
    {{ $slot }}
</button>
