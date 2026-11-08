<x-layouts.admin title="Products">
    @push('vite')
        @vite('resources/js/admin.js')
    @endpush

    <div class="space-y-5">
        <div class="flex items-end justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-semibold tracking-tight text-gray-900">Products</h1>
                <p class="mt-0.5 text-[13px] text-gray-500">Manage your catalog, prices, and stock</p>
            </div>

            @can('products.create')
                <a href="{{ route('admin.products-v2.create') }}"
                   class="shrink-0 inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3 py-2 text-sm font-medium text-white transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span class="hidden sm:inline">Add product</span>
                    <span class="sm:hidden">Add</span>
                </a>
            @endcan
        </div>

        <x-admin.flash-toast />

        <div data-vue-island="products-table" data-props="{{ json_encode($props) }}">
            {{-- Shown until Vue mounts --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-sm text-gray-400">
                Loading products…
            </div>
        </div>
    </div>
</x-layouts.admin>
