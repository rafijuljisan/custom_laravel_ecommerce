<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">Homepage Banners</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage the hero sliders and side banners shown on your storefront</p>
    </div>

    @if (session()->has('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm shadow-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('success') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- ===== FORM COLUMN ===== --}}
        <div class="bg-white rounded-3xl shadow-sm p-6 sm:p-8 border border-gray-100 col-span-1 h-fit">
            <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                @if($editingId)
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span> Edit Banner
                @else
                    <span class="w-2 h-2 rounded-full bg-primary-600"></span> Upload New Banner
                @endif
            </h2>

            <form wire:submit="save" class="space-y-5">

                {{-- Banner Type Picker --}}
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-2">
                        Banner Type <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-3">

                        {{-- Slider Option --}}
                        <button type="button" wire:click="$set('banner_type', 'slider')"
                                class="flex flex-col items-center gap-2 p-3 rounded-xl border-2 transition
                                       {{ $banner_type === 'slider' ? 'border-primary-500 bg-primary-50' : 'border-gray-200 bg-gray-50 hover:border-gray-300' }}">
                            <div class="w-full h-9 rounded-md overflow-hidden flex gap-1">
                                <div class="flex-1 {{ $banner_type === 'slider' ? 'bg-primary-200' : 'bg-gray-300' }} rounded transition"></div>
                                <div class="w-4 flex flex-col gap-1">
                                    <div class="flex-1 {{ $banner_type === 'slider' ? 'bg-primary-100' : 'bg-gray-200' }} rounded transition"></div>
                                    <div class="flex-1 {{ $banner_type === 'slider' ? 'bg-primary-100' : 'bg-gray-200' }} rounded transition"></div>
                                </div>
                            </div>
                            <span class="text-[11px] font-black uppercase tracking-wider {{ $banner_type === 'slider' ? 'text-primary-600' : 'text-gray-400' }}">
                                Main Slider
                            </span>
                        </button>

                        {{-- Side Option --}}
                        <button type="button" wire:click="$set('banner_type', 'side')"
                                class="flex flex-col items-center gap-2 p-3 rounded-xl border-2 transition
                                       {{ $banner_type === 'side' ? 'border-purple-500 bg-purple-50' : 'border-gray-200 bg-gray-50 hover:border-gray-300' }}">
                            <div class="w-full h-9 rounded-md overflow-hidden flex gap-1">
                                <div class="flex-1 {{ $banner_type === 'side' ? 'bg-gray-200' : 'bg-gray-200' }} rounded transition"></div>
                                <div class="w-4 flex flex-col gap-1">
                                    <div class="flex-1 {{ $banner_type === 'side' ? 'bg-purple-300' : 'bg-gray-300' }} rounded transition"></div>
                                    <div class="flex-1 {{ $banner_type === 'side' ? 'bg-purple-300' : 'bg-gray-300' }} rounded transition"></div>
                                </div>
                            </div>
                            <span class="text-[11px] font-black uppercase tracking-wider {{ $banner_type === 'side' ? 'text-purple-600' : 'text-gray-400' }}">
                                Side Banner
                            </span>
                        </button>

                    </div>
                    @error('banner_type')
                        <span class="text-red-500 text-xs mt-1.5 font-bold block">{{ $message }}</span>
                    @enderror

                    {{-- Contextual hint --}}
                    <p class="text-[11px] text-gray-400 mt-2 font-medium leading-relaxed">
                        @if($banner_type === 'slider')
                            🎞 This banner will appear in the <span class="font-bold text-gray-500">large left slider</span>. Upload landscape images (e.g. 1200×500px).
                        @else
                            🖼 This banner will appear in the <span class="font-bold text-gray-500">right side panel</span>. Max 2 side banners shown. Upload portrait/square images (e.g. 600×400px).
                        @endif
                    </p>
                </div>

                {{-- Divider --}}
                <div class="border-t border-gray-100"></div>

                {{-- Image Upload --}}
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-2">
                        Banner Image <span class="text-red-500">*</span>
                    </label>
                    <input type="file" wire:model="image"
                           class="block w-full text-sm text-gray-500
                                  file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0
                                  file:text-sm file:font-bold file:bg-primary-50 file:text-primary-700
                                  hover:file:bg-primary-100 cursor-pointer transition">

                    @if ($image)
                        <div class="mt-3 relative rounded-xl overflow-hidden border border-gray-200 shadow-sm">
                            <img src="{{ $image->temporaryUrl() }}" class="w-full h-32 object-cover">
                            <span class="absolute top-2 right-2 text-[10px] font-black bg-black/50 text-white px-2 py-0.5 rounded-full">Preview</span>
                        </div>
                    @elseif($editingId)
                        <p class="text-xs text-gray-400 mt-2 font-medium">Leave blank to keep existing image.</p>
                    @endif

                    @error('image')
                        <span class="text-red-500 text-xs mt-1.5 font-bold block">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Title --}}
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-2">
                        Title / Alt Text <span class="text-gray-400 normal-case lowercase">- Optional</span>
                    </label>
                    <input type="text" wire:model="title"
                           class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition"
                           placeholder="e.g. Eid Mega Sale">
                </div>

                {{-- Link URL --}}
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-2">
                        Target Link URL <span class="text-gray-400 normal-case lowercase">- Optional</span>
                    </label>
                    <input type="url" wire:model="link_url"
                           class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition"
                           placeholder="https://yourstore.com/category/sale">
                </div>

                {{-- Sort Order --}}
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-2">Sort Order</label>
                    <input type="number" wire:model="sort_order"
                           class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition"
                           title="Lower numbers show first">
                    <p class="text-[11px] text-gray-400 mt-1.5 font-medium">Lower number = shown first within its type.</p>
                </div>

                {{-- Status Toggle --}}
                <div class="flex items-center justify-between px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl">
                    <span class="text-sm font-bold text-gray-700">Status</span>
                    <button type="button" wire:click="$toggle('is_active')"
                            class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none cursor-pointer {{ $is_active ? 'bg-primary-600' : 'bg-gray-300' }}">
                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 {{ $is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                    </button>
                </div>

                {{-- Form Actions --}}
                <div class="flex gap-3 pt-2">
                    @if($editingId)
                        <button type="button" wire:click="cancelEdit"
                                class="flex-1 py-3 px-4 border border-gray-200 rounded-xl text-sm font-bold text-gray-600 hover:bg-gray-50 transition shadow-sm">
                            Cancel
                        </button>
                    @endif
                    <button type="submit"
                            class="flex-1 flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 transition">
                        {{ $editingId ? 'Save Changes' : 'Upload Banner' }}
                    </button>
                </div>

            </form>
        </div>

        {{-- ===== BANNERS LIST COLUMN ===== --}}
        <div class="col-span-1 xl:col-span-2 space-y-5">

            {{-- Live Counts --}}
            <div class="flex flex-wrap gap-3">
                <div class="flex items-center gap-2 px-4 py-2 bg-blue-50 border border-blue-100 rounded-xl">
                    <span class="text-base">🎞</span>
                    <span class="text-xs font-black text-blue-700">{{ $sliderCount }} Slider{{ $sliderCount !== 1 ? 's' : '' }} Active</span>
                </div>
                <div class="flex items-center gap-2 px-4 py-2 border rounded-xl
                            {{ $sideCount >= 2 ? 'bg-green-50 border-green-100' : 'bg-amber-50 border-amber-100' }}">
                    <span class="text-base">🖼</span>
                    <span class="text-xs font-black {{ $sideCount >= 2 ? 'text-green-700' : 'text-amber-700' }}">
                        {{ $sideCount }}/2 Side Banners Active
                        @if($sideCount < 2)
                            &mdash; add {{ 2 - $sideCount }} more
                        @endif
                    </span>
                </div>
            </div>

            {{-- Slider Banners Group --}}
            @php
                $sliderBanners = $banners->where('banner_type', 'slider');
                $sideBanners   = $banners->where('banner_type', 'side');
            @endphp

            {{-- === SLIDER GROUP === --}}
            @if($sliderBanners->isNotEmpty())
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <h3 class="text-xs font-black text-gray-500 uppercase tracking-widest">Main Slider Banners</h3>
                    </div>
                    <div class="space-y-3">
                        @foreach ($sliderBanners as $banner)
                            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 flex flex-col sm:flex-row overflow-hidden transition-all
                                        {{ $editingId === $banner->id ? 'ring-2 ring-primary-500 shadow-md' : '' }}">

                                {{-- Image --}}
                                <div class="sm:w-64 h-36 flex-shrink-0 bg-gray-50 relative">
                                    @if($banner->getFirstMediaUrl('banners'))
                                        <img src="{{ $banner->getFirstMediaUrl('banners') }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center text-gray-300">
                                            <svg class="w-7 h-7 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span class="text-[10px] font-bold uppercase tracking-wider">No Image</span>
                                        </div>
                                    @endif
                                    <div class="absolute top-2 left-2 flex gap-1.5">
                                        <span class="px-2 py-0.5 bg-blue-500 text-white rounded-full text-[9px] font-black uppercase tracking-wider">Slider</span>
                                        <span class="px-2 py-0.5 bg-white/90 backdrop-blur-sm rounded-full text-[9px] font-black shadow-sm">#{{ $banner->sort_order }}</span>
                                    </div>
                                </div>

                                {{-- Details --}}
                                <div class="p-5 flex-1 flex flex-col justify-between">
                                    <div class="flex justify-between items-start gap-3">
                                        <div>
                                            <h3 class="font-bold text-gray-900">{{ $banner->title ?: 'Untitled Banner' }}</h3>
                                            @if($banner->link_url)
                                                <a href="{{ $banner->link_url }}" target="_blank"
                                                   class="text-xs font-bold text-primary-600 hover:text-primary-800 flex items-center gap-1 mt-1">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                                    </svg>
                                                    URL Attached
                                                </a>
                                            @endif
                                        </div>
                                        <button wire:click="toggleStatus({{ $banner->id }})"
                                                class="shrink-0 px-3 py-1.5 rounded-full text-[10px] font-black uppercase tracking-wider border transition-colors
                                                       {{ $banner->is_active ? 'bg-green-50 text-green-700 border-green-200 hover:bg-red-50 hover:text-red-700 hover:border-red-200' : 'bg-gray-50 text-gray-500 border-gray-200 hover:bg-green-50 hover:text-green-700 hover:border-green-200' }}">
                                            {{ $banner->is_active ? 'Active' : 'Hidden' }}
                                        </button>
                                    </div>
                                    <div class="flex justify-end gap-3 mt-4">
                                        <button wire:click="edit({{ $banner->id }})"
                                                class="text-xs text-primary-600 hover:text-white font-bold bg-primary-50 hover:bg-primary-600 px-4 py-2 rounded-xl transition shadow-sm">
                                            Edit
                                        </button>
                                        <button wire:click="delete({{ $banner->id }})" wire:confirm="Delete this banner completely?"
                                                class="text-xs text-red-500 hover:text-red-700 font-bold px-2 py-2 transition hover:underline">
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- === SIDE BANNERS GROUP === --}}
            @if($sideBanners->isNotEmpty())
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                        <h3 class="text-xs font-black text-gray-500 uppercase tracking-widest">Side Banners</h3>
                        @if($sideBanners->count() > 2)
                            <span class="text-[10px] font-bold text-amber-600 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                                ⚠ Only first 2 active side banners will be shown
                            </span>
                        @endif
                    </div>
                    <div class="space-y-3">
                        @foreach ($sideBanners as $banner)
                            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 flex flex-col sm:flex-row overflow-hidden transition-all
                                        {{ $editingId === $banner->id ? 'ring-2 ring-purple-500 shadow-md' : '' }}">

                                {{-- Image --}}
                                <div class="sm:w-40 h-32 flex-shrink-0 bg-gray-50 relative">
                                    @if($banner->getFirstMediaUrl('banners'))
                                        <img src="{{ $banner->getFirstMediaUrl('banners') }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center text-gray-300">
                                            <svg class="w-7 h-7 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span class="text-[10px] font-bold uppercase tracking-wider">No Image</span>
                                        </div>
                                    @endif
                                    <div class="absolute top-2 left-2 flex gap-1.5">
                                        <span class="px-2 py-0.5 bg-purple-500 text-white rounded-full text-[9px] font-black uppercase tracking-wider">Side</span>
                                        <span class="px-2 py-0.5 bg-white/90 backdrop-blur-sm rounded-full text-[9px] font-black shadow-sm">#{{ $banner->sort_order }}</span>
                                    </div>
                                </div>

                                {{-- Details --}}
                                <div class="p-5 flex-1 flex flex-col justify-between">
                                    <div class="flex justify-between items-start gap-3">
                                        <div>
                                            <h3 class="font-bold text-gray-900">{{ $banner->title ?: 'Untitled Banner' }}</h3>
                                            @if($banner->link_url)
                                                <a href="{{ $banner->link_url }}" target="_blank"
                                                   class="text-xs font-bold text-primary-600 hover:text-primary-800 flex items-center gap-1 mt-1">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                                    </svg>
                                                    URL Attached
                                                </a>
                                            @endif
                                        </div>
                                        <button wire:click="toggleStatus({{ $banner->id }})"
                                                class="shrink-0 px-3 py-1.5 rounded-full text-[10px] font-black uppercase tracking-wider border transition-colors
                                                       {{ $banner->is_active ? 'bg-green-50 text-green-700 border-green-200 hover:bg-red-50 hover:text-red-700 hover:border-red-200' : 'bg-gray-50 text-gray-500 border-gray-200 hover:bg-green-50 hover:text-green-700 hover:border-green-200' }}">
                                            {{ $banner->is_active ? 'Active' : 'Hidden' }}
                                        </button>
                                    </div>
                                    <div class="flex justify-end gap-3 mt-4">
                                        <button wire:click="edit({{ $banner->id }})"
                                                class="text-xs text-purple-600 hover:text-white font-bold bg-purple-50 hover:bg-purple-600 px-4 py-2 rounded-xl transition shadow-sm">
                                            Edit
                                        </button>
                                        <button wire:click="delete({{ $banner->id }})" wire:confirm="Delete this banner completely?"
                                                class="text-xs text-red-500 hover:text-red-700 font-bold px-2 py-2 transition hover:underline">
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Empty State --}}
            @if($banners->isEmpty())
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-16 text-center">
                    <div class="w-16 h-16 bg-gray-50 border border-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <p class="text-gray-900 font-bold">No banners yet</p>
                    <p class="text-gray-500 text-sm mt-1">Upload a slider or side banner to get started.</p>
                </div>
            @endif

        </div>
    </div>
</div>
