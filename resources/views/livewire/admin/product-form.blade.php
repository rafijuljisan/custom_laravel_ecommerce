<div>
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.products') }}"
                class="p-2 rounded-xl bg-white border border-gray-200 text-gray-500 hover:text-primary-600 hover:border-primary-200 hover:bg-primary-50 transition shadow-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $isEditMode ? 'Edit Product' : 'Create Product' }}</h1>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $isEditMode ? 'Update your product details and variants.' : 'Add a new item to your catalog.' }}
                </p>
            </div>
        </div>
        <button wire:click="save"
            class="px-6 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
            {{ $isEditMode ? 'Save Changes' : 'Publish Product' }}
        </button>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 pb-20">
        {{-- LEFT COLUMN: Main Details & Variants --}}
        <div class="xl:col-span-2 space-y-6">

            {{-- Basic Information --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-5">Basic Information</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Product
                            Name</label>
                        <input type="text" wire:model.live="name"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                        @error('name')
                            <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Slug
                            URL</label>
                        <input type="text" wire:model="slug"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 text-gray-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                        @error('slug')
                            <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Short
                                Description</label>
                            <textarea wire:model="short_description" rows="3"
                                class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition resize-none"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Full
                                Description</label>
                            <textarea wire:model="description" rows="3"
                                class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition resize-none"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Variants Management --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Product Variants</h2>
                        <p class="text-xs text-gray-500 mt-1">Add sizes, colors, or weights.</p>
                    </div>
                </div>

                {{-- Add Variant Form --}}
                <div class="bg-gray-50/50 border border-gray-100 rounded-xl p-4 mb-6">
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                        <div class="col-span-2 md:col-span-1">
                            <label
                                class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">SKU</label>
                            <input type="text" wire:model="v_sku" placeholder="SKU-01"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                        </div>
                        <div class="col-span-1 md:col-span-1">
                            <label
                                class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Attribute</label>
                            <input type="text" wire:model="v_attr_name" placeholder="e.g. Size"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                        </div>
                        <div class="col-span-1 md:col-span-1">
                            <label
                                class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Value</label>
                            <input type="text" wire:model="v_attr_value" placeholder="e.g. 100ml"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                        </div>
                        <div class="col-span-1 md:col-span-1">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Price
                                (+/-)</label>
                            <input type="number" wire:model="v_price_adj" placeholder="0"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                        </div>
                        <div class="col-span-1 md:col-span-1">
                            <label
                                class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Stock</label>
                            <input type="number" wire:model="v_stock" placeholder="0"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                        </div>
                    </div>
                    <button type="button" wire:click="addVariant"
                        class="mt-3 w-full py-2 bg-gray-900 text-white text-xs font-bold rounded-lg hover:bg-gray-800 transition">Add
                        Variant</button>
                    @if (session()->has('variant_success'))
                        <p class="text-green-600 text-xs mt-2 font-bold">{{ session('variant_success') }}</p>
                    @endif
                </div>

                {{-- Variant Table --}}
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-gray-100">
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">SKU</th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Variant</th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Price Diff</th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Stock</th>
                                <th class="py-2 text-right"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @php $displayVariants = $isEditMode ? $product->variants : collect($pending_variants); @endphp
                            @foreach ($displayVariants as $i => $v)
                                <tr>
                                    <td class="py-2 text-xs font-mono text-gray-500">
                                        {{ is_array($v) ? $v['sku'] : $v->sku }}</td>
                                    <td class="py-2 text-xs font-bold text-gray-800">
                                        {{ is_array($v) ? $v['attribute_name'] : $v->attribute_name }}:
                                        {{ is_array($v) ? $v['attribute_value'] : $v->attribute_value }}</td>
                                    <td class="py-2 text-xs font-bold text-primary-600">
                                        {{ is_array($v) ? $v['price_adjustment'] : $v->price_adjustment }}৳</td>
                                    <td class="py-2 text-xs text-gray-600">
                                        {{ is_array($v) ? $v['stock_quantity'] : $v->stock_quantity }}</td>
                                    <td class="py-2 text-right"><button type="button"
                                            wire:click="removeVariant({{ is_array($v) ? $i : $v->id }})"
                                            class="text-xs text-red-500 font-bold">Remove</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Attributes --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-5">Product Specifications</h2>
                @foreach ($pending_attributes as $i => $attr)
                    <div
                        class="flex items-center justify-between p-3 bg-gray-50 border border-gray-100 rounded-xl mb-2">
                        <span class="text-sm"><strong class="text-gray-800">{{ $attr['key'] }}:</strong> <span
                                class="text-gray-600">{{ $attr['value'] }}</span></span>
                        <button type="button" wire:click="removeAttribute({{ $i }})"
                            class="text-red-500 text-xs font-bold">Remove</button>
                    </div>
                @endforeach
                <div class="grid grid-cols-2 gap-3 mt-3">
                    <input type="text" wire:model="attr_key" placeholder="Key (e.g. Brand)"
                        class="px-4 py-2.5 text-sm border border-gray-200 rounded-xl">
                    <input type="text" wire:model="attr_value" placeholder="Value (e.g. Apple)"
                        class="px-4 py-2.5 text-sm border border-gray-200 rounded-xl">
                </div>
                <button type="button" wire:click="addAttribute"
                    class="mt-3 w-full py-2 border-2 border-dashed border-gray-200 text-gray-500 text-xs font-bold rounded-xl hover:border-primary-300 hover:text-primary-600 transition">Add
                    Spec</button>
            </div>
        </div>

        {{-- RIGHT COLUMN: Pricing, Organization, Image --}}
        <div class="xl:col-span-1 space-y-6">

            {{-- Organization --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-4">Organization</h2>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Category</label>
                <select wire:model="category_id"
                    class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition mb-4">
                    <option value="">Select category...</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>

                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Tags</label>
                <div class="flex flex-wrap gap-2 mb-2">
                    @foreach ($selected_tags as $i => $tag)
                        <span
                            class="px-2 py-1 bg-gray-900 text-white text-[11px] font-bold rounded-md flex items-center gap-1">{{ $tag }}
                            <button type="button" wire:click="removeTag({{ $i }})">x</button></span>
                    @endforeach
                </div>
                <input type="text" wire:model.live="tag_input" wire:keydown.enter.prevent="addTag"
                    placeholder="Type and press Enter"
                    class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
            </div>

            {{-- Pricing --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-4">Pricing</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Base Price
                            (৳)</label>
                        <input type="number" step="0.01" wire:model="base_price"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Discount
                            Price (৳)</label>
                        <input type="number" step="0.01" wire:model="discount_price"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                    </div>
                </div>
            </div>

            {{-- Image --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-4">Product Image</h2>
                <label
                    class="flex flex-col items-center justify-center w-full h-40 border-2 border-dashed border-gray-200 rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 transition">
                    @if ($image)
                        @php
                            $previewUrl = null;
                            try {
                                $previewUrl = $image->temporaryUrl();
                            } catch (\Exception $e) {
                                // Fails silently if extension isn't in preview_mimes
                            }
                        @endphp

                        @if ($previewUrl)
                            <img src="{{ $previewUrl }}" class="h-36 w-full object-contain rounded-lg p-2">
                        @else
                            <div class="h-36 w-full flex flex-col items-center justify-center p-2">
                                <span class="text-sm font-bold text-primary-600">File Selected</span>
                                <span
                                    class="text-xs text-gray-500 truncate max-w-[200px]">{{ $image->getClientOriginalName() }}</span>
                            </div>
                        @endif
                        @elseif($isEditMode && $product->getFirstMediaUrl('products'))
                            <img src="{{ $product->getFirstMediaUrl('products') }}"
                                class="h-36 w-full object-contain rounded-lg p-2">
                        @else
                            <span class="text-sm font-bold text-gray-400">Click to upload</span>
                        @endif
                    <input type="file" wire:model="image" class="hidden" accept="image/*">
                </label>
            </div>

            {{-- Visibility --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-bold text-gray-700">Active</span>
                    <button type="button" wire:click="$toggle('is_active')"
                        class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors {{ $is_active ? 'bg-primary-600' : 'bg-gray-300' }}"><span
                            class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $is_active ? 'translate-x-4' : 'translate-x-0' }}"></span></button>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sm font-bold text-gray-700">Featured</span>
                    <button type="button" wire:click="$toggle('is_featured')"
                        class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors {{ $is_featured ? 'bg-amber-500' : 'bg-gray-300' }}"><span
                            class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $is_featured ? 'translate-x-4' : 'translate-x-0' }}"></span></button>
                </div>
            </div>

        </div>
    </div>
</div>
