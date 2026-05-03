<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">Homepage Banners</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage the hero sliders shown on your storefront</p>
    </div>

    @if (session()->has('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        <!-- Upload Form -->
        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100 col-span-1 h-fit">
            <h2 class="text-lg font-semibold text-gray-900 mb-5">Upload New Banner</h2>

            <form wire:submit="save" class="space-y-4">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Banner Image <span class="text-red-500">*</span></label>
                    <input type="file" wire:model="image" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">

                    @if ($image)
                        <div class="mt-3 relative rounded-xl overflow-hidden border border-gray-200">
                            <img src="{{ $image->temporaryUrl() }}" class="w-full h-32 object-cover">
                        </div>
                    @endif
                    @error('image') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Title / Alt Text <span class="text-gray-400 font-normal">- Optional</span></label>
                    <input type="text" wire:model="title" class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500" placeholder="e.g. Eid Mega Sale">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Target Link URL <span class="text-gray-400 font-normal">- Optional</span></label>
                    <input type="url" wire:model="link_url" class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500" placeholder="https://yourstore.com/category/sale">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Sort Order</label>
                        <input type="number" wire:model="sort_order" class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500" title="Lower numbers show first">
                    </div>
                </div>

                <div class="flex items-center pt-2">
                    <input type="checkbox" wire:model="is_active" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                    <label class="ml-2 block text-sm text-gray-900 font-medium">Banner is Active</label>
                </div>

                <button type="submit" class="w-full mt-4 flex justify-center py-2.5 px-4 border border-transparent rounded-xl shadow-sm text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition">
                    Upload Banner
                </button>
            </form>
        </div>

        <!-- Banners List -->
        <div class="col-span-1 xl:col-span-2 space-y-4">
            @forelse ($banners as $banner)
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 flex flex-col sm:flex-row overflow-hidden">
                    <!-- Image Preview -->
                    <div class="sm:w-64 h-32 flex-shrink-0 bg-gray-100">
                        @if($banner->getFirstMediaUrl('banners', 'thumb'))
                            <img src="{{ $banner->getFirstMediaUrl('banners', 'thumb') }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-gray-400 text-sm">No Image</div>
                        @endif
                    </div>

                    <!-- Details & Actions -->
                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div class="flex justify-between items-start">
                            <div>
                                <h3 class="font-semibold text-gray-900">{{ $banner->title ?: 'Untitled Banner' }}</h3>
                                @if($banner->link_url)
                                    <a href="{{ $banner->link_url }}" target="_blank" class="text-xs text-indigo-600 hover:underline flex items-center gap-1 mt-1">
                                        Link attached <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                @endif
                                <p class="text-xs text-gray-500 mt-2">Order: {{ $banner->sort_order }}</p>
                            </div>

                            <!-- Status Toggle -->
                            <button wire:click="toggleStatus({{ $banner->id }})" class="px-3 py-1 rounded-full text-xs font-semibold border transition-colors {{ $banner->is_active ? 'bg-green-50 text-green-700 border-green-200' : 'bg-gray-50 text-gray-500 border-gray-200' }}">
                                {{ $banner->is_active ? 'Active' : 'Hidden' }}
                            </button>
                        </div>

                        <div class="flex justify-end mt-4 sm:mt-0">
                            <button wire:click="delete({{ $banner->id }})" wire:confirm="Are you sure you want to delete this banner?" class="text-red-500 hover:text-red-700 text-sm font-medium">
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <p class="text-gray-400 text-sm">No banners uploaded yet. Add one to show on your homepage!</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
