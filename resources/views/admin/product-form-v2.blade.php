<x-layouts.admin :title="$isEdit ? 'Edit product' : 'Create product'">
    @push('vite')
        @vite('resources/js/admin.js')
    @endpush

    <div class="space-y-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.products-v2') }}"
               title="Back to products" aria-label="Back to products"
               class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 transition hover:bg-gray-50 hover:text-gray-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="min-w-0">
                <h1 class="text-lg font-semibold tracking-tight text-gray-900 sm:text-xl">
                    {{ $isEdit ? 'Edit product' : 'Create product' }}
                </h1>
                <p class="mt-0.5 text-[13px] text-gray-500">
                    {{ $isEdit ? 'Update your product details, images, and stock.' : 'Add a new item to your catalog.' }}
                </p>
            </div>
        </div>

        <div data-vue-island="product-form" data-props="{{ json_encode($props) }}">
            <div class="rounded-xl border border-gray-200 bg-white p-10 text-center text-sm text-gray-400">
                Loading form…
            </div>
        </div>
    </div>
</x-layouts.admin>
