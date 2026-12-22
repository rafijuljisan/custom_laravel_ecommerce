<div class="space-y-3">

    {{-- Page Header --}}
    <div>
        <h1 class="text-xl font-bold text-gray-900 tracking-tight">Global Settings</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage your store's core configuration</p>
    </div>

    {{-- Flash Message (floating toast, top-right) --}}
    <x-admin.flash-toast />

    {{-- Settings Container --}}
    <div x-data="{ activeTab: 'store' }" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col">

        <form wire:submit="saveAllSettings" class="flex flex-col h-full">

            {{-- Tabs Navigation --}}
            @php
                $settingsTabs = [
                    'store'      => ['Store Info', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                    'appearance' => ['Appearance', 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01'],
                    'orders'     => ['Orders & Shipping', 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
                    'social'     => ['Social Links', 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1'],
                    'checkout'   => ['Checkout Fields', 'M3 3h2l.4 2M7 13h10l4-4H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z'],
                    'seo'        => ['SEO & Analytics', 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z'],
                    'scroller'   => ['Scroller', 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],
                    'protection' => ['Order Protection', 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.040A12.02 12.02 0 003 9c0 5.591 3.824 10.290 9 11.622 5.176-1.332 9-6.030 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
                    'ai'         => ['AI Address', 'M13 10V3L4 14h7v7l9-11h-7z'],
                    'courier'    => ['Courier', 'M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0l-1.5 5H5.5L4 13m16 0H4m4 5a2 2 0 11-4 0 2 2 0 014 0zm12 0a2 2 0 11-4 0 2 2 0 014 0z'],
                ];
            @endphp

            <div class="flex flex-col md:flex-row">
                <nav aria-label="Settings sections"
                     class="flex md:flex-col gap-1 p-3 overflow-x-auto hide-scrollbar bg-gray-50 border-b md:border-b-0 md:border-r border-gray-200 md:w-56 md:shrink-0">
                    @foreach ($settingsTabs as $tab => [$label, $icon])
                        <button type="button"
                                @click="activeTab = '{{ $tab }}'"
                                :class="activeTab === '{{ $tab }}' ? 'bg-primary-50 text-primary-700' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-700'"
                                :aria-current="activeTab === '{{ $tab }}' ? 'page' : null"
                                class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-bold text-left whitespace-nowrap transition md:w-full">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
                            </svg>
                            {{ $label }}
                        </button>
                    @endforeach
                </nav>

            {{-- Tab Contents --}}
            <div class="p-4 sm:p-5 flex-1 min-w-0">

                {{-- TAB: Store Info --}}
                <div x-show="activeTab === 'store'" x-transition:enter="transition ease-out duration-200 delay-100" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="space-y-6" style="display: none;">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Store Name</label>
                            <input type="text" wire:model="store_name" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('store_name') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Store Slogan / Tagline</label>
                            <input type="text" wire:model="store_slogan" placeholder="e.g. Your Trusted Medical Store" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('store_slogan') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Store Email</label>
                            <input type="email" wire:model="store_email" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('store_email') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Public Phone</label>
                            <input type="text" wire:model="store_phone" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('store_phone') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Currency Symbol</label>
                            <input type="text" wire:model="store_currency" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('store_currency') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Physical Address</label>
                            <textarea wire:model="store_address" rows="3" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition resize-none"></textarea>
                            @error('store_address') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Google Map Embed Code (iFrame)</label>
                            <textarea wire:model="google_map_embed" rows="3" placeholder='<iframe src="https://www.google.com/maps/embed?..." width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>' class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition resize-none"></textarea>
                            <p class="text-xs text-gray-400 mt-2 font-medium">To get this code: Go to Google Maps > Search your business > Click "Share" > "Embed a map" > Click "Copy HTML".</p>
                            @error('google_map_embed') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- TAB: Appearance (NEW) --}}
                <div x-show="activeTab === 'appearance'"
                     x-transition:enter="transition ease-out duration-200 delay-100"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     class="space-y-8"
                     style="display: none;">

                    {{-- File Uploads for Logo and Favicon --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b border-gray-100">

                        {{-- Store Logo --}}
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Store Logo</label>
                            <div class="flex items-start gap-4">
                                <div class="w-20 h-20 rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden shrink-0">
                                    @if ($new_logo)
                                        <img src="{{ $new_logo->temporaryUrl() }}" class="w-full h-full object-contain">
                                    @elseif ($current_logo)
                                        <img src="{{ Storage::url($current_logo) }}" class="w-full h-full object-contain">
                                    @else
                                        <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    @endif
                                </div>
                                <div class="flex-1">
                                    <input type="file" wire:model="new_logo" id="logo_upload" class="hidden" accept="image/*">
                                    <label for="logo_upload" class="inline-block px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer shadow-sm transition">
                                        Choose New Image
                                    </label>
                                    <p class="text-xs text-gray-400 mt-2">Recommended: 400x100px PNG or JPG.</p>
                                    @error('new_logo') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Favicon --}}
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Browser Favicon</label>
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden shrink-0">
                                    @if ($new_favicon)
                                        <img src="{{ $new_favicon->temporaryUrl() }}" class="w-full h-full object-contain">
                                    @elseif ($current_favicon)
                                        <img src="{{ Storage::url($current_favicon) }}" class="w-full h-full object-contain">
                                    @else
                                        <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                    @endif
                                </div>
                                <div class="flex-1">
                                    <input type="file" wire:model="new_favicon" id="favicon_upload" class="hidden" accept=".png,.ico,.jpg">
                                    <label for="favicon_upload" class="inline-block px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer shadow-sm transition">
                                        Choose Icon
                                    </label>
                                    <p class="text-xs text-gray-400 mt-2">Recommended: 32x32px ICO or PNG.</p>
                                    @error('new_favicon') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                    </div> {{-- <-- THIS WAS THE MISSING CLOSING DIV FOR THE GRID --}}

                    {{-- Social proof watermark --}}
                    <div class="pb-8 border-b border-gray-100"
                         x-data="{ opacity: $wire.$entangle('proof_watermark_opacity') }">
                        <div class="flex items-start justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 mb-5">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-800">Watermark on social proof screenshots</p>
                                <p class="text-xs text-gray-500 mt-1 leading-relaxed">Stamped automatically onto every screenshot shown on landing pages and product pages. Your original uploads are never changed.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-0.5">
                                <input type="checkbox" wire:model="proof_watermark_enabled" value="1" class="sr-only peer">
                                <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Watermark Text</label>
                                <input type="text" wire:model="proof_watermark_text" maxlength="60" placeholder="{{ $store_name ?: 'Store name' }}"
                                       class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                <p class="text-xs text-gray-400 mt-1">Leave blank to use the store name.</p>
                                @error('proof_watermark_text') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Style</label>
                                <select wire:model="proof_watermark_style"
                                        class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    <option value="tiled">Tiled diagonal (hardest to remove)</option>
                                    <option value="center">Single, centered</option>
                                    <option value="corner">Bottom-right corner</option>
                                </select>
                                @error('proof_watermark_style') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider">Opacity</label>
                                    <span class="text-xs font-bold text-primary-600" x-text="opacity + '%'"></span>
                                </div>
                                <input type="range" min="5" max="80" step="1" x-model="opacity" class="w-full accent-primary-600">
                                <p class="text-xs text-gray-400 mt-1">5–80%. Click "Save All Settings" to apply.</p>
                                @error('proof_watermark_opacity') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Primary Brand Color --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-4">Primary Brand Color</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-9 gap-4">

                            {{-- Indigo Theme --}}
                            <label class="cursor-pointer relative">
                                <input type="radio" wire:model="store_theme" value="indigo" class="peer sr-only">
                                <div class="rounded-xl border-2 p-4 text-center transition-all peer-checked:border-indigo-600 peer-checked:bg-indigo-50 border-gray-200 hover:bg-gray-50">
                                    <div class="w-8 h-8 rounded-full bg-indigo-600 mx-auto mb-2 shadow-sm"></div>
                                    <span class="text-xs font-bold text-gray-700">Indigo</span>
                                </div>
                                <div class="absolute top-2 right-2 text-indigo-600 opacity-0 peer-checked:opacity-100 transition-opacity">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </label>

                            {{-- Blue Theme --}}
                            <label class="cursor-pointer relative">
                                <input type="radio" wire:model="store_theme" value="blue" class="peer sr-only">
                                <div class="rounded-xl border-2 p-4 text-center transition-all peer-checked:border-blue-600 peer-checked:bg-blue-50 border-gray-200 hover:bg-gray-50">
                                    <div class="w-8 h-8 rounded-full bg-blue-600 mx-auto mb-2 shadow-sm"></div>
                                    <span class="text-xs font-bold text-gray-700">Blue</span>
                                </div>
                                <div class="absolute top-2 right-2 text-blue-600 opacity-0 peer-checked:opacity-100 transition-opacity">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </label>

                            {{-- Orange Theme --}}
                            <label class="cursor-pointer relative">
                                <input type="radio" wire:model="store_theme" value="orange" class="peer sr-only">
                                <div class="rounded-xl border-2 p-4 text-center transition-all peer-checked:border-orange-500 peer-checked:bg-orange-50 border-gray-200 hover:bg-gray-50">
                                    <div class="w-8 h-8 rounded-full bg-orange-500 mx-auto mb-2 shadow-sm"></div>
                                    <span class="text-xs font-bold text-gray-700">Orange</span>
                                </div>
                                <div class="absolute top-2 right-2 text-orange-500 opacity-0 peer-checked:opacity-100 transition-opacity">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </label>

                            {{-- Green Theme --}}
                            <label class="cursor-pointer relative">
                                <input type="radio" wire:model="store_theme" value="green" class="peer sr-only">
                                <div class="rounded-xl border-2 p-4 text-center transition-all peer-checked:border-emerald-600 peer-checked:bg-emerald-50 border-gray-200 hover:bg-gray-50">
                                    <div class="w-8 h-8 rounded-full bg-emerald-600 mx-auto mb-2 shadow-sm"></div>
                                    <span class="text-xs font-bold text-gray-700">Green</span>
                                </div>
                                <div class="absolute top-2 right-2 text-emerald-600 opacity-0 peer-checked:opacity-100 transition-opacity">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </label>

                            {{-- Red Theme --}}
                            <label class="cursor-pointer relative">
                                <input type="radio" wire:model="store_theme" value="red" class="peer sr-only">
                                <div class="rounded-xl border-2 p-4 text-center transition-all peer-checked:border-rose-600 peer-checked:bg-rose-50 border-gray-200 hover:bg-gray-50">
                                    <div class="w-8 h-8 rounded-full bg-rose-600 mx-auto mb-2 shadow-sm"></div>
                                    <span class="text-xs font-bold text-gray-700">Red</span>
                                </div>
                                <div class="absolute top-2 right-2 text-rose-600 opacity-0 peer-checked:opacity-100 transition-opacity">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </label>

                            {{-- Likey Theme --}}
                            <label class="cursor-pointer relative">
                                <input type="radio" wire:model="store_theme" value="likey" class="peer sr-only">
                                <div class="rounded-xl border-2 p-4 text-center transition-all peer-checked:border-lime-500 peer-checked:bg-lime-50 border-gray-200 hover:bg-gray-50">
                                    <div class="w-8 h-8 rounded-full mx-auto mb-2 shadow-sm" style="background-color: #7BBC3A;"></div>
                                    <span class="text-xs font-bold text-gray-700">Likey</span>
                                </div>
                                <div class="absolute top-2 right-2 opacity-0 peer-checked:opacity-100 transition-opacity" style="color: #7BBC3A;">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </label>

                            {{-- Ocean Caravan Theme --}}
                            <label class="cursor-pointer relative">
                                <input type="radio" wire:model="store_theme" value="caravan" class="peer sr-only">
                                <div class="rounded-xl border-2 p-4 text-center transition-all peer-checked:border-blue-700 peer-checked:bg-blue-50 border-gray-200 hover:bg-gray-50">
                                    <div class="w-8 h-8 rounded-full mx-auto mb-2 shadow-sm bg-gradient-to-br from-sky-300 via-blue-600 to-orange-500"></div>
                                    <span class="text-xs font-bold text-gray-700">Ocean Caravan</span>
                                </div>
                                <div class="absolute top-2 right-2 opacity-0 peer-checked:opacity-100 transition-opacity text-blue-700">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </label>

                            {{-- Glass Theme (4 looks) --}}
                            <label class="cursor-pointer relative">
                                <input type="radio" wire:model="store_theme" value="glass" class="peer sr-only">
                                <div class="rounded-xl border-2 p-4 text-center transition-all peer-checked:border-violet-500 peer-checked:bg-violet-50 border-gray-200 hover:bg-gray-50">
                                    <div class="w-8 h-8 rounded-full mx-auto mb-2 shadow-sm bg-gradient-to-br from-fuchsia-400 via-violet-500 to-cyan-400"></div>
                                    <span class="text-xs font-bold text-gray-700">Glass</span>
                                </div>
                                <div class="absolute top-2 right-2 opacity-0 peer-checked:opacity-100 transition-opacity text-violet-600">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </label>

                            {{-- Ocean Glass Theme --}}
                            <label class="cursor-pointer relative">
                                <input type="radio" wire:model="store_theme" value="ocean" class="peer sr-only">
                                <div class="rounded-xl border-2 p-4 text-center transition-all peer-checked:border-sky-500 peer-checked:bg-sky-50 border-gray-200 hover:bg-gray-50">
                                    <div class="w-8 h-8 rounded-full mx-auto mb-2 shadow-sm bg-gradient-to-br from-sky-300 via-sky-600 to-blue-900"></div>
                                    <span class="text-xs font-bold text-gray-700">Ocean Glass</span>
                                </div>
                                <div class="absolute top-2 right-2 opacity-0 peer-checked:opacity-100 transition-opacity text-sky-600">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </label>

                        </div>
                        @error('store_theme') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>

                    {{-- Ocean Caravan options (only shown once Ocean Caravan is selected) --}}
                    <div x-show="$wire.store_theme === 'caravan'" x-cloak x-transition class="pt-8 border-t border-gray-100 space-y-8">

                        {{-- Images --}}
                        <div>
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1.5">Ocean Caravan — Images</h3>
                            <p class="text-xs text-gray-500 mb-4">Leave an image empty to use the theme's built-in default photo.</p>

                            @php
                                $caravanImages = [
                                    'caravan_bg_image' => [
                                        'label'   => 'Page Background',
                                        'hint'    => 'Full-page ocean photo behind the whole site. Recommended 1920×1080.',
                                        'default' => 'https://images.unsplash.com/photo-1439405326854-014607f694d7?auto=format&fit=crop&w=800&q=60',
                                    ],
                                    'caravan_hero_image' => [
                                        'label'   => 'Home Hero Image',
                                        'hint'    => 'Background of the home page hero banner. Recommended 1920×1080.',
                                        'default' => 'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?auto=format&fit=crop&w=800&q=60',
                                    ],
                                    'caravan_story_image' => [
                                        'label'   => 'Story Section Image',
                                        'hint'    => 'Photo beside the "Our story" block on the home page (optional).',
                                        'default' => null,
                                    ],
                                ];
                            @endphp

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                @foreach ($caravanImages as $key => $meta)
                                    @php
                                        $tmp = $this->{'new_' . $key};
                                        $cur = $this->{'current_' . $key};
                                    @endphp
                                    <div>
                                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">{{ $meta['label'] }}</label>
                                        <div class="w-full h-24 rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden mb-3">
                                            @if ($tmp)
                                                <img src="{{ $tmp->temporaryUrl() }}" class="w-full h-full object-cover">
                                            @elseif ($cur)
                                                <img src="{{ Storage::url($cur) }}" class="w-full h-full object-cover">
                                            @elseif ($meta['default'])
                                                <img src="{{ $meta['default'] }}" class="w-full h-full object-cover opacity-70">
                                            @else
                                                <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-3">
                                            <input type="file" wire:model="new_{{ $key }}" id="{{ $key }}_upload" class="hidden" accept=".jpg,.jpeg,.png,.webp">
                                            <label for="{{ $key }}_upload" class="inline-block px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer shadow-sm transition">Choose Image</label>
                                            @if ($cur && ! $tmp)
                                                <button type="button" wire:click="removeCaravanImage('{{ $key }}')" wire:confirm="Remove this image and use the default?" class="text-xs font-bold text-red-500 hover:text-red-700">Remove</button>
                                            @endif
                                        </div>
                                        <div wire:loading wire:target="new_{{ $key }}" class="text-xs text-primary-600 font-bold mt-2">Uploading...</div>
                                        <p class="text-xs text-gray-400 mt-2">{{ $meta['hint'] }} Max 4MB. Click "Save All Settings" to apply.</p>
                                        @error('new_' . $key) <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Header & footer --}}
                        <div class="border-t border-gray-100 pt-6">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Ocean Caravan — Header &amp; Footer</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Logo Subtitle</label>
                                    <input type="text" wire:model="caravan_logo_subtitle" placeholder="e.g. SEA FISH PICKLE" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    <p class="text-xs text-gray-400 mt-1">Small caps line under the text logo. Hidden if you upload a logo image.</p>
                                    @error('caravan_logo_subtitle') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Top Bar Message</label>
                                    <input type="text" wire:model="caravan_topbar_text" placeholder="Auto: Free delivery over your free-shipping threshold" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    @error('caravan_topbar_text') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Hotline Hours</label>
                                    <input type="text" wire:model="caravan_hotline_hours" placeholder="e.g. 9am–10pm" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    @error('caravan_hotline_hours') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Payment Methods (comma separated)</label>
                                    <input type="text" wire:model="caravan_payment_methods" placeholder="bKash,Nagad,Rocket,VISA,COD" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    @error('caravan_payment_methods') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Trade Licence Number</label>
                                    <input type="text" wire:model="caravan_trade_license" placeholder="Shown in the footer if filled" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    @error('caravan_trade_license') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                    </div> {{-- end Ocean Caravan options (part 1) --}}

                    {{-- Shop name beside logo (all themes) --}}
                    <div class="pt-8 border-t border-gray-100"
                             x-data="{
                                sizeD: $wire.$entangle('caravan_name_size_desktop'),
                                sizeM: $wire.$entangle('caravan_name_size_mobile')
                             }">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1.5">Shop Name Next to Logo</h3>
                            <p class="text-xs text-gray-500 mb-4">Shows the store name after the logo image on every theme. Applies only when a logo image is uploaded (without one, the store name is already shown as the text logo).</p>

                            {{-- Toggles --}}
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                                <div class="flex items-center justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4">
                                    <div>
                                        <p class="text-sm font-bold text-gray-800">Header — Desktop</p>
                                        <p class="text-xs text-gray-500 mt-0.5">Screens wider than 768px</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                        <input type="checkbox" wire:model="caravan_name_show_desktop" value="1" class="sr-only peer">
                                        <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                    </label>
                                </div>

                                <div class="flex items-center justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4">
                                    <div>
                                        <p class="text-sm font-bold text-gray-800">Header — Mobile</p>
                                        <p class="text-xs text-gray-500 mt-0.5">Screens 768px and below</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                        <input type="checkbox" wire:model="caravan_name_show_mobile" value="1" class="sr-only peer">
                                        <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                    </label>
                                </div>

                                <div class="flex items-center justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4">
                                    <div>
                                        <p class="text-sm font-bold text-gray-800">Footer</p>
                                        <p class="text-xs text-gray-500 mt-0.5">All screen sizes</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                        <input type="checkbox" wire:model="caravan_name_show_footer" value="1" class="sr-only peer">
                                        <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                    </label>
                                </div>
                            </div>

                            {{-- Sizes --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider">Text Size — Desktop</label>
                                        <span class="text-xs font-bold text-primary-600" x-text="sizeD + 'px'"></span>
                                    </div>
                                    <input type="range" min="12" max="48" step="1" x-model="sizeD" class="w-full accent-primary-600">
                                    <div class="mt-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 overflow-hidden">
                                        <span class="font-bold text-gray-800 whitespace-nowrap" :style="'font-size:' + sizeD + 'px'">{{ $store_name ?: 'Shop Name' }}</span>
                                    </div>
                                    <p class="text-xs text-gray-400 mt-2">12–48px.</p>
                                    @error('caravan_name_size_desktop') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider">Text Size — Mobile</label>
                                        <span class="text-xs font-bold text-primary-600" x-text="sizeM + 'px'"></span>
                                    </div>
                                    <input type="range" min="10" max="32" step="1" x-model="sizeM" class="w-full accent-primary-600">
                                    <div class="mt-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 overflow-hidden">
                                        <span class="font-bold text-gray-800 whitespace-nowrap" :style="'font-size:' + sizeM + 'px'">{{ $store_name ?: 'Shop Name' }}</span>
                                    </div>
                                    <p class="text-xs text-gray-400 mt-2">10–32px. Long names are shortened with "…" automatically on small screens. Click "Save All Settings" to apply.</p>
                                    @error('caravan_name_size_mobile') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                    {{-- end shop name section --}}

                    <div x-show="$wire.store_theme === 'caravan'" x-cloak x-transition class="space-y-8">

                        {{-- Home page content --}}
                        <div class="border-t border-gray-100 pt-6">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1.5">Ocean Caravan — Home Page Content</h3>
                            <p class="text-xs text-gray-500 mb-4">Used in Step 2 (home page). Sections with no content are hidden automatically.</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Hero Headline</label>
                                    <input type="text" wire:model="caravan_hero_title" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    @error('caravan_hero_title') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Hero Sub-text</label>
                                    <textarea wire:model="caravan_hero_text" rows="2" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition resize-none"></textarea>
                                    @error('caravan_hero_text') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Primary Button Text</label>
                                    <input type="text" wire:model="caravan_hero_btn_primary" placeholder="Shop now" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    @error('caravan_hero_btn_primary') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Secondary Button Text</label>
                                    <input type="text" wire:model="caravan_hero_btn_secondary" placeholder="Our story" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    @error('caravan_hero_btn_secondary') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Story Title</label>
                                    <input type="text" wire:model="caravan_story_title" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    @error('caravan_story_title') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Story Text</label>
                                    <textarea wire:model="caravan_story_text" rows="4" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition resize-none"></textarea>
                                    @error('caravan_story_text') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Story Check-list (one point per line)</label>
                                    <textarea wire:model="caravan_story_points" rows="4" placeholder="No artificial colour&#10;Small batches, packed to order" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition resize-none"></textarea>
                                    @error('caravan_story_points') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Glass theme options (only shown once Glass is selected) --}}
                    <div x-show="$wire.store_theme === 'glass'" x-cloak x-transition class="pt-8 border-t border-gray-100 space-y-8">

                        {{-- Look --}}
                        <div>
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1.5">Glass — Look</h3>
                            <p class="text-xs text-gray-500 mb-4">All four looks share one layout. Switch any time, then click "Save All Settings".</p>
                            @php
                                $glassLooks = [
                                    'light'    => ['Light frost', 'Bright, pastel, soft shadows', 'linear-gradient(135deg,#eef0ff,#a5b4ff 50%,#ffc2e2)'],
                                    'dark'     => ['Neon dark', 'Deep dark with glowing colour', 'linear-gradient(135deg,#070914,#7a4dff 50%,#ff2bd6)'],
                                    'aurora'   => ['Aurora', 'Teal, green and blue glow', 'linear-gradient(135deg,#04121a,#30f2a8 50%,#3a7bff)'],
                                    'liquid'   => ['Liquid', 'Vivid, soft and very round', 'linear-gradient(135deg,#2a2f9e,#c457e8 50%,#ff7a59)'],
                                    'sunset'   => ['Sunset', 'Warm orange, pink and gold glow', 'linear-gradient(135deg,#1a0b1c,#ff5a4d 50%,#ffc247)'],
                                    'rosegold' => ['Rose Gold Pearl', 'Light pearl with metallic rose gloss', 'linear-gradient(135deg,#fbeee9,#f6a9c4 45%,#b76e79)'],
                                    'graphite' => ['Graphite Chrome', 'Sharp, silver, brushed metal', 'linear-gradient(135deg,#0c0d10,#4b5565 45%,#e6e9ee)'],
                                    'emerald'  => ['Emerald Forest', 'Deep green with lime glow', 'linear-gradient(135deg,#04140f,#19e08a 50%,#b6f23d)'],
                                    'holo'     => ['Holographic', 'Iridescent rainbow, very round', 'linear-gradient(135deg,#5ef2ff,#a78bfa 40%,#ff6ad5 70%,#ffd76b)'],
                                    'luxe'     => ['Obsidian Gold', 'Black and gold, premium grain', 'linear-gradient(135deg,#0a0806,#8a5a14 45%,#f8e3a3)'],
'likey'    => ['Likey Liquid', 'Brand forest green with lime glow, very round', 'linear-gradient(135deg,#041f13,#1f9a58 45%,#7bbc3a 75%,#c6f06a)'],
                                ];
                            @endphp
                            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                                @foreach ($glassLooks as $value => [$label, $hint, $swatch])
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model="glass_style" value="{{ $value }}" class="peer sr-only">
                                        <div class="rounded-xl border-2 border-gray-200 p-3 transition-all peer-checked:border-primary-600 peer-checked:bg-primary-50 hover:bg-gray-50">
                                            <div class="h-16 rounded-lg mb-3 shadow-sm" style="background: {{ $swatch }}"></div>
                                            <p class="text-sm font-bold text-gray-800">{{ $label }}</p>
                                            <p class="text-xs text-gray-500 mt-0.5">{{ $hint }}</p>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            @error('glass_style') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>

                        {{-- Images --}}
                        <div class="border-t border-gray-100 pt-6">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1.5">Glass — Images</h3>
                            <p class="text-xs text-gray-500 mb-4">Both are optional.</p>
                            @php
                                $glassImages = [
                                    'glass_bg_image'    => ['Page Background Photo', 'Sits softly under the animated glow. Leave empty for the pure animated background. Recommended 1920×1080.'],
                                    'glass_story_image' => ['Story Section Image', 'Photo beside the story block on the home page. Falls back to the Ocean Caravan story image.'],
                                ];
                            @endphp
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                @foreach ($glassImages as $key => [$label, $hint])
                                    @php
                                        $tmp = $this->{'new_' . $key};
                                        $cur = $this->{'current_' . $key};
                                    @endphp
                                    <div>
                                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">{{ $label }}</label>
                                        <div class="w-full h-24 rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden mb-3">
                                            @if ($tmp)
                                                <img src="{{ $tmp->temporaryUrl() }}" class="w-full h-full object-cover">
                                            @elseif ($cur)
                                                <img src="{{ Storage::url($cur) }}" class="w-full h-full object-cover">
                                            @else
                                                <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-3">
                                            <input type="file" wire:model="new_{{ $key }}" id="{{ $key }}_upload" class="hidden" accept=".jpg,.jpeg,.png,.webp">
                                            <label for="{{ $key }}_upload" class="inline-block px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer shadow-sm transition">Choose Image</label>
                                            @if ($cur && ! $tmp)
                                                <button type="button" wire:click="removeGlassImage('{{ $key }}')" wire:confirm="Remove this image?" class="text-xs font-bold text-red-500 hover:text-red-700">Remove</button>
                                            @endif
                                        </div>
                                        <div wire:loading wire:target="new_{{ $key }}" class="text-xs text-primary-600 font-bold mt-2">Uploading...</div>
                                        <p class="text-xs text-gray-400 mt-2">{{ $hint }} Max 4MB. Click "Save All Settings" to apply.</p>
                                        @error('new_' . $key) <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Text content --}}
                        @php
                            // key => [label, type, placeholder, full width?]
                            $glassHeaderFields = [
                                'glass_logo_subtitle'   => ['Logo Subtitle', 'text', 'Shown under the text logo', false],
                                'glass_topbar_text'     => ['Top Bar Message', 'text', 'Auto: free delivery over your threshold', false],
                                'glass_hotline_hours'   => ['Hotline Hours', 'text', 'e.g. 9am–10pm', false],
                                'glass_payment_methods' => ['Payment Methods (comma separated)', 'text', 'bKash,Nagad,Rocket,VISA,COD', false],
                                'glass_trade_license'   => ['Trade Licence Number', 'text', 'Shown in the footer if filled', true],
                            ];
                            $glassHomeFields = [
                                'glass_hero_title'         => ['Hero Headline', 'text', '', true],
                                'glass_hero_text'          => ['Hero Sub-text', 'textarea', '', true],
                                'glass_hero_btn_primary'   => ['Primary Button Text', 'text', 'Shop now', false],
                                'glass_hero_btn_secondary' => ['Secondary Button Text', 'text', 'Our story', false],
                                'glass_story_title'        => ['Story Title', 'text', '', true],
                                'glass_story_text'         => ['Story Text', 'textarea', '', true],
                                'glass_story_points'       => ['Story Check-list (one point per line)', 'textarea', '', true],
                            ];
                        @endphp
                        @foreach ([['Glass — Header & Footer', $glassHeaderFields], ['Glass — Home Page Content', $glassHomeFields]] as [$groupTitle, $groupFields])
                            <div class="border-t border-gray-100 pt-6">
                                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1.5">{{ $groupTitle }}</h3>
                                <p class="text-xs text-gray-500 mb-4">Leave a field empty to use the matching Ocean Caravan value. Sections with no content are hidden.</p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    @foreach ($groupFields as $key => [$label, $type, $placeholder, $full])
                                        <div class="{{ $full ? 'md:col-span-2' : '' }}">
                                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">{{ $label }}</label>
                                            @if ($type === 'textarea')
                                                <textarea wire:model="{{ $key }}" rows="3" placeholder="{{ $placeholder }}" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition resize-none"></textarea>
                                            @else
                                                <input type="text" wire:model="{{ $key }}" placeholder="{{ $placeholder }}" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                            @endif
                                            @error($key) <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                    </div> {{-- end Glass options --}}

                    {{-- Ocean Glass Theme Assets (only relevant once Ocean Glass is selected) --}}
                    <div x-show="$wire.store_theme === 'ocean'" x-cloak x-transition class="pt-8 border-t border-gray-100">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Ocean Glass — Background Video</label>
                        <p class="text-xs text-gray-500 mb-4">Upload a short, looping ocean/water MP4 clip. It only plays on desktop; mobile visitors always see the poster image below, so nobody burns data on a background video.</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            {{-- Video upload --}}
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Background Video (MP4)</label>
                                <div class="flex items-center gap-4">
                                    <div class="w-28 h-16 rounded-lg border border-gray-200 bg-gray-900 flex items-center justify-center overflow-hidden shrink-0">
                                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </div>
                                    <div class="flex-1">
                                        <input type="file" wire:model="new_theme_video" id="theme_video_upload" class="hidden" accept="video/mp4,video/quicktime">
                                        <label for="theme_video_upload" class="inline-block px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer shadow-sm transition">
                                            Choose Video
                                        </label>
                                        <div wire:loading wire:target="new_theme_video" class="text-xs text-primary-600 font-bold mt-2">Uploading...</div>
                                        @if($current_theme_video && !$new_theme_video)
                                            <p class="text-xs text-emerald-600 mt-2 font-bold">✓ Video uploaded</p>
                                        @endif
                                        <p class="text-xs text-gray-400 mt-2">MP4, max 25MB. Keep it short (10–20s) and looping.</p>
                                        @error('new_theme_video') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Poster / fallback image upload --}}
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Poster / Fallback Image</label>
                                <div class="flex items-center gap-4">
                                    <div class="w-28 h-16 rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden shrink-0">
                                        @if ($new_theme_video_poster)
                                            <img src="{{ $new_theme_video_poster->temporaryUrl() }}" class="w-full h-full object-cover">
                                        @elseif ($current_theme_video_poster)
                                            <img src="{{ Storage::url($current_theme_video_poster) }}" class="w-full h-full object-cover">
                                        @else
                                            <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        @endif
                                    </div>
                                    <div class="flex-1">
                                        <input type="file" wire:model="new_theme_video_poster" id="theme_poster_upload" class="hidden" accept=".jpg,.jpeg,.png,.webp">
                                        <label for="theme_poster_upload" class="inline-block px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer shadow-sm transition">
                                            Choose Image
                                        </label>
                                        <p class="text-xs text-gray-400 mt-2">Shown instantly while the video loads, and used instead of video on mobile. Recommended 1920×1080.</p>
                                        @error('new_theme_video_poster') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if(!$current_theme_video_poster && !$new_theme_video_poster)
                            <p class="text-xs text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mt-4">
                                ⚠️ No poster image yet — until you add one, mobile visitors and slow connections fall back to a plain dark background.
                            </p>
                        @endif
                    </div>
                </div>

                {{-- TAB: Orders & Shipping --}}
                <div x-show="activeTab === 'orders'" x-transition:enter="transition ease-out duration-200 delay-100" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="space-y-6" style="display: none;">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Base Shipping Cost (৳)</label>
                            <input type="number" step="0.01" wire:model="shipping_cost" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('shipping_cost') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Free Shipping Threshold (৳)</label>
                            <input type="number" step="0.01" wire:model="free_shipping_above" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('free_shipping_above') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Order Number Prefix</label>
                            <input type="text" wire:model="order_prefix" placeholder="e.g. ORD" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            <p class="text-xs text-gray-400 mt-2 font-medium">Orders will look like: <strong>ORD-000123</strong></p>
                            @error('order_prefix') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- TAB: Social Links --}}
                <div x-show="activeTab === 'social'" x-transition:enter="transition ease-out duration-200 delay-100" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="space-y-6" style="display: none;">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Facebook Page URL</label>
                            <input type="url" wire:model="facebook" placeholder="https://facebook.com/..." class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('facebook') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Instagram Profile URL</label>
                            <input type="url" wire:model="instagram" placeholder="https://instagram.com/..." class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('instagram') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">WhatsApp Number</label>
                            <input type="text" wire:model="whatsapp" placeholder="+880..." class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('whatsapp') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Twitter / X Profile</label>
                            <input type="url" wire:model="twitter" placeholder="https://x.com/..." class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('twitter') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">YouTube Channel</label>
                            <input type="url" wire:model="youtube" placeholder="https://youtube.com/..." class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('youtube') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">TikTok Profile</label>
                            <input type="url" wire:model="tiktok" placeholder="https://tiktok.com/@..." class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('tiktok') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
                {{-- TAB: Checkout Fields --}}
                <div x-show="activeTab === 'checkout'"
                    x-transition:enter="transition ease-out duration-200 delay-100"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    class="space-y-4" style="display: none;">

                    {{-- Checkout mode --}}
                    <div class="flex items-start justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-800">Enable full Cart &amp; Checkout pages</p>
                            <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                                <strong>ON:</strong> customers can use the Cart page, the Checkout page and Quick Checkout.<br>
                                <strong>OFF:</strong> Quick Checkout is the only way to order. The Cart button opens the Quick Checkout drawer, and <code class="bg-gray-100 px-1 rounded">/cart</code> and <code class="bg-gray-100 px-1 rounded">/checkout</code> redirect to the shop.
                            </p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-0.5">
                            <input type="checkbox" wire:model="full_checkout_enabled" value="1" class="sr-only peer">
                            <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                        </label>
                    </div>

                    <p class="text-xs text-gray-500">Control which fields appear on the customer checkout page and whether they are required. These also apply to the landing pages.</p>

                    {{-- Helper blade: one row per field --}}
                    @php
                        $checkoutFields = [
                            ['key' => 'checkout_email',   'label' => 'Email Address'],
                            ['key' => 'checkout_phone',   'label' => 'Phone Number'],
                            ['key' => 'checkout_address', 'label' => 'Shipping Address'],
                            ['key' => 'checkout_city',    'label' => 'City'],
                            ['key' => 'checkout_postal',  'label' => 'Postal Code'],
                            ['key' => 'checkout_notes',   'label' => 'Order Notes',   'no_required' => true],
                            ['key' => 'checkout_weight',  'label' => 'Package Weight'],
                            ['key' => 'checkout_zone',    'label' => 'Delivery Zone'],
                        ];
                    @endphp

                    <div class="divide-y divide-gray-100 border border-gray-100 rounded-2xl overflow-hidden">
                        {{-- Header row --}}
                        <div class="grid grid-cols-12 gap-4 px-5 py-3 bg-gray-50 text-xs font-bold text-gray-500 uppercase tracking-wide">
                            <div class="col-span-6">Field</div>
                            <div class="col-span-3 text-center">Visible</div>
                            <div class="col-span-3 text-center">Required</div>
                        </div>

                        @foreach ($checkoutFields as $field)
                            <div class="grid grid-cols-12 gap-4 px-5 py-4 items-center bg-white hover:bg-gray-50/50 transition">
                                <div class="col-span-6">
                                    <p class="text-sm font-semibold text-gray-800">{{ $field['label'] }}</p>
                                </div>
                                {{-- Visible toggle --}}
                                <div class="col-span-3 flex justify-center">
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox"
                                            wire:model="{{ $field['key'] }}_visible"
                                            value="1"
                                            class="sr-only peer">
                                        <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                    </label>
                                </div>
                                {{-- Required toggle --}}
                                <div class="col-span-3 flex justify-center">
                                    @if(empty($field['no_required']))
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox"
                                                wire:model="{{ $field['key'] }}_required"
                                                value="1"
                                                class="sr-only peer">
                                            <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                        </label>
                                    @else
                                        <span class="text-xs text-gray-400 italic">N/A</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                {{-- TAB: SEO & Analytics --}}
                <div x-show="activeTab === 'seo'"
                    x-transition:enter="transition ease-out duration-200 delay-100"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    class="space-y-8" style="display: none;">

                    {{-- SEO Defaults --}}
                    <div>
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">SEO Defaults</h3>
                        <div class="grid grid-cols-1 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Default Meta Description</label>
                                <textarea wire:model="seo_default_description" rows="2"
                                    placeholder="Used on pages without a specific description..."
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition resize-none"></textarea>
                                <p class="text-xs text-gray-400 mt-1">Recommended: 150–160 characters.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Home Page Meta Description</label>
                                <textarea wire:model="seo_home_description" rows="2"
                                    placeholder="Description shown in Google for your homepage..."
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition resize-none"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Default Share Image (OG Image)</label>
                                <div class="flex items-start gap-4">
                                    <div class="w-40 h-[84px] rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden shrink-0">
                                        @if ($new_og_image)
                                            <img src="{{ $new_og_image->temporaryUrl() }}" class="w-full h-full object-cover">
                                        @elseif ($current_og_image)
                                            <img src="{{ $current_og_image }}" class="w-full h-full object-cover">
                                        @else
                                            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        @endif
                                    </div>
                                    <div class="flex-1">
                                        <input type="file" wire:model="new_og_image" id="og_image_upload" class="hidden" accept=".jpg,.jpeg,.png">
                                        <div class="flex flex-wrap items-center gap-3">
                                            <label for="og_image_upload" class="inline-block px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer shadow-sm transition">
                                                Choose Image
                                            </label>
                                            @if ($current_og_image && ! $new_og_image)
                                                <button type="button" wire:click="removeOgImage"
                                                        wire:confirm="Remove the default share image?"
                                                        class="text-xs font-bold text-red-500 hover:text-red-700">
                                                    Remove
                                                </button>
                                            @endif
                                        </div>
                                        <div wire:loading wire:target="new_og_image" class="text-xs text-primary-600 font-bold mt-2">Uploading...</div>
                                        <p class="text-xs text-gray-400 mt-2">Used when sharing pages on Facebook/WhatsApp. Recommended: 1200×630px JPG or PNG (min 600×315, max 4MB). Click "Save All Settings" to apply.</p>
                                        @error('new_og_image') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Google Analytics 4 --}}
                    <div class="border-t border-gray-100 pt-6">
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Google Analytics 4</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Measurement ID</label>
                                <input type="text" wire:model="ga4_measurement_id" placeholder="G-XXXXXXXXXX"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                <p class="text-xs text-gray-400 mt-1">Found in GA4 → Admin → Data Streams.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Enable GA4</label>
                                <label class="relative inline-flex items-center cursor-pointer mt-1">
                                    <input type="checkbox" wire:model="ga4_enabled" value="1" class="sr-only peer">
                                    <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                    <span class="ml-3 text-sm font-medium text-gray-700">Active</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- TikTok Pixel --}}
                    <div class="border-t border-gray-100 pt-6">
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">TikTok Pixel & Events API</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Pixel ID</label>
                                <input type="text" wire:model="tiktok_pixel_id" placeholder="e.g. CXXXXXXXXXXXXXXXXXXX"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                <p class="text-xs text-gray-400 mt-1">TikTok Events Manager → Web events → your pixel. Leave empty to keep TikTok fully off.</p>
                                @error('tiktok_pixel_id') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Enable TikTok</label>
                                <label class="relative inline-flex items-center cursor-pointer mt-1">
                                    <input type="checkbox" wire:model="tiktok_pixel_enabled" value="1" class="sr-only peer">
                                    <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                    <span class="ml-3 text-sm font-medium text-gray-700">Active</span>
                                </label>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Events API Access Token</label>
                                <input type="password" wire:model="tiktok_access_token" autocomplete="off"
                                    placeholder="Server-side access token..."
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                <p class="text-xs text-gray-400 mt-1">TikTok Events Manager → your pixel → Settings → Web Events → Generate Access Token.</p>
                                @error('tiktok_access_token') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Test Event Code (TikTok Test Events)</label>
                                <input type="text" wire:model="tiktok_test_event_code" placeholder="e.g. TEST12345"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition font-mono">
                                <p class="text-xs text-gray-400 mt-1">
                                    Server-side events use the same Worker URL as Facebook. The token above is sent to the Worker with each event.
                                </p>
                                @if ($tiktok_test_event_code)
                                    <div class="flex items-start gap-2.5 mt-3 px-4 py-3 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-xs font-bold">
                                        <span>Test mode is ACTIVE. Server-side TikTok events are tagged as test events. Clear this field after testing.</span>
                                    </div>
                                @endif
                                @error('tiktok_test_event_code') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Facebook Pixel --}}
                    <div class="border-t border-gray-100 pt-6">
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Facebook Pixel & Conversions API</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Pixel ID</label>
                                <input type="text" wire:model="facebook_pixel_id" placeholder="XXXXXXXXXXXXXXXXX"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                <p class="text-xs text-gray-400 mt-1">Found in Meta Events Manager.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Enable Pixel</label>
                                <label class="relative inline-flex items-center cursor-pointer mt-1">
                                    <input type="checkbox" wire:model="facebook_pixel_enabled" value="1" class="sr-only peer">
                                    <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                    <span class="ml-3 text-sm font-medium text-gray-700">Active</span>
                                </label>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Conversions API Token</label>
                                <input type="text" wire:model="facebook_conversions_api_token"
                                    placeholder="Server-side access token..."
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                <p class="text-xs text-gray-400 mt-1">Found in Meta Events Manager → Settings → Conversions API → Generate Access Token.</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Cloudflare Worker URL (Server-Side Tracking)</label>
                                <input type="url" wire:model="cf_worker_url"
                                    placeholder="https://fb-capi.yourname.workers.dev"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                <p class="text-xs text-gray-400 mt-1">
                                    Laravel sends Purchase events here instead of directly to Facebook, keeping your API token off the server.
                                    <a href="#" class="text-primary-600 underline">Deploy guide</a>.
                                </p>
                                @error('cf_worker_url') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Test Event Code (Meta Test Events)</label>
                                <input type="text" wire:model="fb_test_event_code"
                                    placeholder="e.g. TEST80264"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition font-mono">
                                <p class="text-xs text-gray-400 mt-1">
                                    Find this in Events Manager → Test Events. When set, server-side events are tagged as test events and appear in that panel matched against your browser events.
                                </p>
                                @if ($fb_test_event_code)
                                    <div class="flex items-start gap-2.5 mt-3 px-4 py-3 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-xs font-bold">
                                        <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span>Test mode is ACTIVE. All server-side events are being marked as test events and excluded from live ad reporting and optimization. Clear this field after testing.</span>
                                    </div>
                                @endif
                                @error('fb_test_event_code') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>

                        </div>
                    </div>

                </div>

                {{-- TAB: Announcement Scroller --}}
                <div x-show="activeTab === 'scroller'"
                    x-transition:enter="transition ease-out duration-200 delay-100"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    class="space-y-8" style="display: none;">

                    {{-- Master switch --}}
                    <div class="flex items-start justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-800">Enable announcement scroller</p>
                            <p class="text-xs text-gray-500 mt-1 leading-relaxed">When OFF, the scroller is hidden everywhere, whatever the placements below are set to.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-0.5">
                            <input type="checkbox" wire:model="scroller_enabled" value="1" class="sr-only peer">
                            <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                        </label>
                    </div>

                    {{-- Messages --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Scroller Messages (one per line)</label>
                        <textarea wire:model="scroller_text" rows="5"
                            placeholder="বিঃ দ্রঃ আমাদের ক্যাম্পেইন এর একটি লভ্যাংশ অসহায় পথ শিশুদের জন্য ব্যয় করা হবে&#10;সারা বাংলাদেশে ক্যাশ অন ডেলিভারি"
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition"></textarea>
                        <p class="text-xs text-gray-400 mt-1">Each line is one message. They scroll one after another, separated by a ✦. Max 1500 characters.</p>
                        @error('scroller_text') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>

                    {{-- Placements --}}
                    <div class="border-t border-gray-100 pt-6">
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Where to show</h3>
                        @php
                            $scrollerPlacements = [
                                'scroller_show_top'            => ['Top of the site', 'Full-width bar above the header on every shop page'],
                                'scroller_show_checkout'       => ['Checkout page', 'Above the "Confirm order" button on the full Checkout page'],
                                'scroller_show_quick_checkout' => ['Quick Checkout drawer', 'Above the "Confirm order" button in the side drawer'],
                                'scroller_show_landing'        => ['Landing pages', 'Wherever the landing page scroller is placed'],
                            ];
                        @endphp
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($scrollerPlacements as $key => [$label, $hint])
                                <div class="flex items-center justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800">{{ $label }}</p>
                                        <p class="text-xs text-gray-500 mt-0.5">{{ $hint }}</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                        <input type="checkbox" wire:model="{{ $key }}" value="1" class="sr-only peer">
                                        <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-400 mt-3">Click "Save All Settings" to apply.</p>
                    </div>
                </div>

                {{-- TAB: Order Protection --}}
                <div x-show="activeTab === 'protection'" class="space-y-6" style="display: none;">
                    <label class="flex items-start justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 cursor-pointer">
                        <span>
                            <span class="block text-sm font-bold text-gray-800">Enable repeat order protection</span>
                            <span class="block text-xs text-gray-500 mt-1">Customers are matched by phone number or device.</span>
                        </span>
                        <input type="checkbox" wire:model="repeat_order_protection_enabled" class="w-5 h-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                    </label>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Block repeat orders for</label>
                        <select wire:model="repeat_order_scope" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm bg-gray-50">
                            <option value="any">Any new order</option>
                            <option value="product">Only the same product</option>
                        </select>
                        @error('repeat_order_scope') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach (['repeat_order_window' => 'Normal block time', 'repeat_order_fraud_window' => 'Fraud-marked block time'] as $prefix => $label)
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">{{ $label }}</label>
                                <div class="flex gap-2">
                                    <input type="number" min="1" wire:model="{{ $prefix }}_value" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm bg-gray-50">
                                    <select wire:model="{{ $prefix }}_unit" class="w-32 rounded-xl border border-gray-200 px-3 py-3 text-sm bg-gray-50">
                                        <option value="hours">Hours</option>
                                        <option value="days">Days</option>
                                    </select>
                                </div>
                                @error($prefix . '_value') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                                @error($prefix . '_unit') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                        @endforeach

                        @foreach (['repeat_order_call_number' => 'Call number', 'repeat_order_message_number' => 'Message (WhatsApp) number'] as $key => $label)
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">{{ $label }}</label>
                                <input type="text" wire:model="{{ $key }}" placeholder="+8801XXXXXXXXX" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm bg-gray-50">
                                @error($key) <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Popup message</label>
                        <textarea wire:model="repeat_order_message" rows="4" maxlength="500" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm bg-gray-50"></textarea>
                        @error('repeat_order_message') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- TAB: AI Address --}}
                <div x-show="activeTab === 'ai'" class="space-y-5" style="display: none;">
                    <label class="flex items-center justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 cursor-pointer">
                        <span class="text-sm font-bold text-gray-800">Suggest corrected addresses with Gemini</span>
                        <input type="checkbox" wire:model="ai_address_enabled" class="w-5 h-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                    </label>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Gemini API key</label>
                        <input type="password" wire:model="gemini_api_key" autocomplete="off" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono bg-gray-50">
                        @error('gemini_api_key') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Model</label>
                        <input type="text" wire:model="gemini_model" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono bg-gray-50">
                        @error('gemini_model') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- TAB: Courier (Carrybee) --}}
                <div x-show="activeTab === 'courier'"
                    x-transition:enter="transition ease-out duration-200 delay-100"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    class="space-y-8" style="display: none;">

                    <div>
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Carrybee Courier</h3>
                        <p class="text-xs text-gray-500 mb-5">
                            Credentials for the Carrybee courier API. Create your pickup store manually in the
                            <a href="https://developers.carrybee.com" target="_blank" class="text-primary-600 underline">Carrybee dashboard</a>
                            first, then paste its Store ID below.
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Environment</label>
                                <select wire:model="carrybee_environment" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    <option value="sandbox">Sandbox (testing)</option>
                                    <option value="production">Production (live)</option>
                                </select>
                                @error('carrybee_environment') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Client ID</label>
                                <input type="text" wire:model="carrybee_client_id"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                @error('carrybee_client_id') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Client Secret</label>
                                <input type="password" wire:model="carrybee_client_secret"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                @error('carrybee_client_secret') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Client Context</label>
                                <input type="text" wire:model="carrybee_client_context"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                @error('carrybee_client_context') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 pt-6">
                        <div class="flex items-center justify-between mb-1">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest">Pickup Stores</h3>
                            <button type="button" wire:click="addCarrybeeStore"
                                class="text-xs font-bold text-primary-600 hover:text-primary-700 transition">
                                + Add Store
                            </button>
                        </div>
                        <p class="text-xs text-gray-500 mb-4">
                            Add each pickup store from your Carrybee dashboard (name + Store ID). You pick the store
                            every time you book an order; the <strong>default</strong> store is preselected.
                            Changes apply after you click <strong>Save All Settings</strong>.
                        </p>

                        <div class="space-y-3">
                            @forelse ($carrybee_stores as $i => $store)
                                <div wire:key="cb-store-{{ $i }}"
                                     class="grid grid-cols-12 gap-3 items-start bg-gray-50 border border-gray-100 rounded-xl p-3">
                                    <div class="col-span-12 sm:col-span-4">
                                        <input type="text" wire:model="carrybee_stores.{{ $i }}.name" placeholder="Store name (e.g. Dhaka Warehouse)"
                                            class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white transition">
                                        @error('carrybee_stores.' . $i . '.name') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="col-span-12 sm:col-span-4">
                                        <input type="text" wire:model="carrybee_stores.{{ $i }}.store_id" placeholder="Carrybee Store ID"
                                            class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white transition">
                                        @error('carrybee_stores.' . $i . '.store_id') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="col-span-8 sm:col-span-2 flex items-center h-full">
                                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-gray-600">
                                            <input type="radio" wire:model="carrybee_default_store" value="{{ $i }}"
                                                class="w-4 h-4 border-gray-300 text-primary-600 focus:ring-primary-500">
                                            Default
                                        </label>
                                    </div>
                                    <div class="col-span-4 sm:col-span-2 text-right">
                                        <button type="button" wire:click="removeCarrybeeStore({{ $i }})"
                                            class="text-xs font-bold text-red-500 hover:text-red-700 py-2.5">
                                            Remove
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                    ⚠️ No stores yet. Click <strong>+ Add Store</strong> and paste the Store ID from your Carrybee dashboard.
                                </p>
                            @endforelse
                        </div>
                        @error('carrybee_stores') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>

                    <div class="border-t border-gray-100 pt-6">
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Webhook</h3>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Webhook Secret</label>
                            <input type="text" wire:model="carrybee_webhook_secret"
                                placeholder="Must exactly match the secret set on Carrybee's Webhook Integration page"
                                class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('carrybee_webhook_secret') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            <p class="text-xs text-gray-400 mt-2">
                                Register this URL in Carrybee's dashboard:
                                <code class="bg-gray-100 px-1.5 py-0.5 rounded font-mono text-[11px]">{{ url('/webhooks/carrybee') }}</code>
                            </p>
                        </div>
                    </div>
                </div>

                <div x-show="activeTab === 'courier'" style="display: none;" class="border-t border-gray-200 mt-6 pt-6">
                    <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Steadfast Courier</h3>
                    <p class="text-xs text-gray-500 mb-5">
                        Credentials from your
                        <a href="https://portal.packzy.com" target="_blank" class="text-primary-600 underline">Steadfast merchant panel</a>
                        → API Support / API Docs page.
                    </p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Api-Key</label>
                            <input type="text" wire:model="steadfast_api_key"
                                class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('steadfast_api_key') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Secret-Key</label>
                            <input type="password" wire:model="steadfast_secret_key"
                                class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('steadfast_secret_key') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Merchant ID</label>
                            <input type="text" wire:model="steadfast_merchant_id" placeholder="Your Steadfast merchant ID"
                                class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                            <p class="text-xs text-gray-400 mt-2">Steadfast's API doesn't return this, so enter it manually. It is printed on Steadfast shipping labels.</p>
                            @error('steadfast_merchant_id') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="border-t border-gray-100 mt-6 pt-6">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1.5">Pickup Request</h4>
                        <p class="text-xs text-gray-500 mb-4">
                            Defaults used by the <strong>Pickup</strong> button on the Orders page. Add a pickup address in the
                            <a href="https://steadfast.com.bd/business/pickup-addresses" target="_blank" class="text-primary-600 underline">Steadfast Pickup Addresses page</a>
                            first, then enter its ID here.
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Pickup Address ID</label>
                                <input type="number" min="1" wire:model="steadfast_pickup_address_id" placeholder="e.g. 42"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                @error('steadfast_pickup_address_id') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Rider Contact Number</label>
                                <input type="text" wire:model="steadfast_pickup_contact" placeholder="01712345678"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                @error('steadfast_pickup_contact') <p class="text-red-500 text-xs mt-1.5 font-bold">Enter 11 digits starting with 013–019.</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Pickup Thana</label>
                                @php $sfStations = $this->steadfastStationOptions; @endphp
                                @if (! empty($sfStations))
                                    <select wire:model="steadfast_pickup_police_station_id"
                                        class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                        <option value="">Select thana…</option>
                                        @foreach ($sfStations as $districtName => $stations)
                                            <optgroup label="{{ $districtName }}">
                                                @foreach ($stations as $station)
                                                    <option value="{{ $station['id'] }}">{{ $station['name'] }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="number" min="1" wire:model="steadfast_pickup_police_station_id" placeholder="Thana ID"
                                        class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                    <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mt-2">
                                        ⚠️ Couldn't load Steadfast's thana list. Save your API keys above first, or enter the thana ID manually.
                                    </p>
                                @endif
                                @error('steadfast_pickup_police_station_id') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Pickup Address</label>
                                <input type="text" wire:model="steadfast_pickup_address" maxlength="255" placeholder="House 17/1, Road 3/A, Dhanmondi, Dhaka"
                                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                @error('steadfast_pickup_address') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 mt-6 pt-6">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Webhook Integration</h4>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Auth Token (Bearer)</label>
                            <input type="text" wire:model="steadfast_webhook_token"
                                placeholder="Must exactly match the Auth Token set on Steadfast's Webhook Integration page"
                                class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('steadfast_webhook_token') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                            <p class="text-xs text-gray-400 mt-2">
                                In Steadfast's dashboard, set the Callback URL to:
                                <code class="bg-gray-100 px-1.5 py-0.5 rounded font-mono text-[11px]">{{ url('/webhooks/steadfast') }}</code>
                                and paste the same token you enter here into their "Auth Token" field.
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            </div> {{-- end sidebar + content row --}}

            {{-- Universal Footer / Save Button --}}
            <div class="border-t border-gray-200 bg-gray-50 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shrink-0">
                <span class="text-xs text-gray-400 font-medium hidden sm:inline-block">Click save to apply changes across all tabs.</span>
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <button wire:click="clearCache"
                            wire:confirm="This will clear application cache, config cache, and compiled views. Continue?"
                            wire:loading.attr="disabled"
                            class="w-full sm:w-auto flex items-center justify-center gap-2 bg-gray-900 hover:bg-gray-800 disabled:opacity-60 text-white text-sm font-bold px-4 py-2.5 rounded-xl transition shadow-sm">
                        <svg wire:loading.remove wire:target="clearCache" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <svg wire:loading wire:target="clearCache" class="animate-spin w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Clear Cache
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-8 py-3 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Save All Settings
                    </button>
                </div>
            </div>

        </form>
    </div>

</div>
