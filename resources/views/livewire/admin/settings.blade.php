<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">Settings</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage your store configuration</p>
    </div>

    {{-- Store Info --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <h2 class="text-base font-semibold text-gray-900">Store Information</h2>
        </div>

        @if (session('success_store'))
            <div class="mx-6 mt-4 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
                {{ session('success_store') }}
            </div>
        @endif

        <form wire:submit="saveStoreInfo" class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Store Name</label>
                <input type="text" wire:model="store_name"
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('store_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Store Email</label>
                <input type="email" wire:model="store_email"
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('store_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Phone</label>
                <input type="text" wire:model="store_phone"
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Currency Symbol</label>
                <input type="text" wire:model="store_currency"
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Store Address</label>
                <textarea wire:model="store_address" rows="2"
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
            </div>
            <div class="sm:col-span-2 flex justify-end">
                <button type="submit"
                    class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl transition">
                    Save Store Info
                </button>
            </div>
        </form>
    </div>

    {{-- Order Settings --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </div>
            <h2 class="text-base font-semibold text-gray-900">Order Settings</h2>
        </div>

        @if (session('success_order'))
            <div class="mx-6 mt-4 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
                {{ session('success_order') }}
            </div>
        @endif

        <form wire:submit="saveOrderSettings" class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Shipping Cost (৳)</label>
                <input type="number" step="0.01" wire:model="shipping_cost"
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('shipping_cost') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Free Shipping Above (৳)</label>
                <input type="number" step="0.01" wire:model="free_shipping_above"
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('free_shipping_above') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Order Number Prefix</label>
                <input type="text" wire:model="order_prefix"
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('order_prefix') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-3 flex justify-end">
                <button type="submit"
                    class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl transition">
                    Save Order Settings
                </button>
            </div>
        </form>
    </div>

    {{-- Social Links --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                </svg>
            </div>
            <h2 class="text-base font-semibold text-gray-900">Social Links</h2>
        </div>

        @if (session('success_social'))
            <div class="mx-6 mt-4 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
                {{ session('success_social') }}
            </div>
        @endif

        <form wire:submit="saveSocial" class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Facebook URL</label>
                <input type="url" wire:model="facebook" placeholder="https://facebook.com/..."
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('facebook') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Instagram URL</label>
                <input type="url" wire:model="instagram" placeholder="https://instagram.com/..."
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('instagram') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">WhatsApp Number</label>
                <input type="text" wire:model="whatsapp" placeholder="+880..."
                    class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('whatsapp') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-3 flex justify-end">
                <button type="submit"
                    class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl transition">
                    Save Social Links
                </button>
            </div>
        </form>
    </div>

</div>
