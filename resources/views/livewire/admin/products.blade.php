<div>
    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Products</h1>
        <p class="text-sm text-gray-500 mt-1">Manage your product catalog, attributes, and tags</p>
    </div>

    @if (session()->has('success'))
        <div class="mb-5 flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- ── LEFT: Add Product Form ───────────────────────────── --}}
        <div class="xl:col-span-1">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

                <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-semibold text-gray-800">New Product</h2>
                        <p class="text-xs text-gray-400">Fill in all product details</p>
                    </div>
                </div>

                <form wire:submit="save" class="px-5 py-5 space-y-5">

                    {{-- ─ Basic Info ─ --}}
                    <div>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Basic Info</p>
                        <div class="space-y-3">

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1.5">Product Name</label>
                                <input type="text" wire:model.live="name" placeholder="e.g. Aloe Vera Face Wash"
                                    class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                           focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent
                                           placeholder-gray-300 transition">
                                @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1.5">Slug URL</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">/</span>
                                    <input type="text" wire:model="slug"
                                        class="w-full pl-5 pr-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                               text-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                                </div>
                                @error('slug') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1.5">Category</label>
                                <div class="relative">
                                    <select wire:model="category_id"
                                        class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                               appearance-none text-gray-700 focus:outline-none focus:ring-2
                                               focus:ring-indigo-500 transition">
                                        <option value="">— Select category —</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    <svg class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                                @error('category_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                        </div>
                    </div>

                    {{-- ─ Pricing ─ --}}
                    <div class="border-t border-gray-100 pt-5">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Pricing</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1.5">Base Price (৳)</label>
                                <input type="number" step="0.01" wire:model="base_price" placeholder="0.00"
                                    class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                           focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                                @error('base_price') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1.5">Discount Price (৳)</label>
                                <input type="number" step="0.01" wire:model="discount_price" placeholder="Optional"
                                    class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                           focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                                @error('discount_price') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- ─ Description ─ --}}
                    <div class="border-t border-gray-100 pt-5">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Description</p>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1.5">Short Description</label>
                                <textarea wire:model="short_description" rows="2" placeholder="One-line summary shown in listings..."
                                    class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                           focus:outline-none focus:ring-2 focus:ring-indigo-500 transition resize-none
                                           placeholder-gray-300"></textarea>
                                @error('short_description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1.5">Full Description</label>
                                <textarea wire:model="description" rows="4" placeholder="Detailed product description..."
                                    class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                           focus:outline-none focus:ring-2 focus:ring-indigo-500 transition resize-none
                                           placeholder-gray-300"></textarea>
                                @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- ─ Attributes ─ --}}
                    <div class="border-t border-gray-100 pt-5">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Attributes</p>

                        {{-- Pending attributes list --}}
                        @if(count($pending_attributes) > 0)
                            <div class="mb-3 space-y-1.5">
                                @foreach($pending_attributes as $i => $attr)
                                    <div class="flex items-center justify-between px-3 py-2 bg-indigo-50 border border-indigo-100 rounded-lg">
                                        <span class="text-xs text-gray-700">
                                            <span class="font-semibold text-indigo-700">{{ $attr['key'] }}</span>
                                            <span class="text-gray-400 mx-1">:</span>
                                            {{ $attr['value'] }}
                                        </span>
                                        <button type="button" wire:click="removeAttribute({{ $i }})"
                                            class="text-gray-300 hover:text-red-500 transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-2 mb-2">
                            <input type="text" wire:model="attr_key" placeholder="e.g. Material"
                                class="px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                       focus:outline-none focus:ring-2 focus:ring-indigo-500 transition placeholder-gray-300">
                            <input type="text" wire:model="attr_value" placeholder="e.g. Cotton"
                                class="px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                       focus:outline-none focus:ring-2 focus:ring-indigo-500 transition placeholder-gray-300">
                        </div>
                        <button type="button" wire:click="addAttribute"
                            class="w-full py-1.5 text-xs font-medium text-indigo-600 border border-indigo-200
                                   rounded-lg hover:bg-indigo-50 transition flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Add Attribute
                        </button>
                    </div>

                    {{-- ─ Tags ─ --}}
                    <div class="border-t border-gray-100 pt-5">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Tags</p>

                        {{-- Selected tags --}}
                        @if(count($selected_tags) > 0)
                            <div class="flex flex-wrap gap-1.5 mb-3">
                                @foreach($selected_tags as $i => $tag)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-900 text-white text-xs font-medium rounded-full">
                                        {{ $tag }}
                                        <button type="button" wire:click="removeTag({{ $i }})"
                                            class="text-gray-400 hover:text-white transition">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex gap-2">
                            <input type="text" wire:model.live="tag_input"
                                wire:keydown.enter.prevent="addTag"
                                placeholder="Type a tag & press Enter"
                                list="tag-suggestions"
                                class="flex-1 px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                       focus:outline-none focus:ring-2 focus:ring-indigo-500 transition placeholder-gray-300">
                            <datalist id="tag-suggestions">
                                @foreach($allTags as $t)
                                    <option value="{{ $t }}">
                                @endforeach
                            </datalist>
                            <button type="button" wire:click="addTag"
                                class="px-3 py-2 text-xs font-medium text-white bg-gray-900 rounded-lg hover:bg-gray-700 transition">
                                Add
                            </button>
                        </div>
                        <p class="text-xs text-gray-400 mt-1.5">Separate tags with comma or press Enter</p>
                    </div>

                    {{-- ─ Image ─ --}}
                    <div class="border-t border-gray-100 pt-5">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Image</p>
                        <label class="flex flex-col items-center justify-center w-full h-28 border-2 border-dashed border-gray-200
                                      rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 transition">
                            @if($image)
                                <img src="{{ $image->temporaryUrl() }}" class="h-24 w-full object-contain rounded-xl p-1">
                            @else
                                <svg class="w-8 h-8 text-gray-300 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="text-xs text-gray-400">Click to upload image</span>
                                <span class="text-xs text-gray-300">PNG, JPG up to 2MB</span>
                            @endif
                            <input type="file" wire:model="image" class="hidden" accept="image/*">
                        </label>
                        @error('image') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- ─ Visibility ─ --}}
                    <div class="border-t border-gray-100 pt-5 space-y-3">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Visibility</p>

                        <div class="flex items-center justify-between px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-lg">
                            <div>
                                <p class="text-sm font-medium text-gray-700">Active</p>
                                <p class="text-xs text-gray-400">Visible to customers</p>
                            </div>
                            <button type="button" wire:click="$toggle('is_active')"
                                class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent
                                       transition-colors duration-200 focus:outline-none cursor-pointer
                                       {{ $is_active ? 'bg-indigo-600' : 'bg-gray-300' }}">
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200
                                             {{ $is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                            </button>
                        </div>

                        <div class="flex items-center justify-between px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-lg">
                            <div>
                                <p class="text-sm font-medium text-gray-700">Featured</p>
                                <p class="text-xs text-gray-400">Highlighted on homepage</p>
                            </div>
                            <button type="button" wire:click="$toggle('is_featured')"
                                class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent
                                       transition-colors duration-200 focus:outline-none cursor-pointer
                                       {{ $is_featured ? 'bg-amber-500' : 'bg-gray-300' }}">
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200
                                             {{ $is_featured ? 'translate-x-4' : 'translate-x-0' }}"></span>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold
                               rounded-lg transition flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Save Product
                    </button>

                </form>
            </div>
        </div>

        {{-- ── RIGHT: Products Table ────────────────────────────── --}}
        <div class="xl:col-span-2">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-800">All Products</h2>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $products->count() }} {{ Str::plural('product', $products->count()) }} total</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-gray-100">
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Product</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Category</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Price</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse ($products as $product)
                                <tr class="group hover:bg-gray-50 transition-colors">

                                    {{-- Product + image --}}
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @if($product->getFirstMediaUrl('products', 'thumb'))
                                                <img src="{{ $product->getFirstMediaUrl('products', 'thumb') }}"
                                                     class="w-10 h-10 rounded-lg object-cover border border-gray-100 flex-shrink-0">
                                            @else
                                                <div class="w-10 h-10 rounded-lg bg-gray-100 border border-gray-100 flex items-center justify-center flex-shrink-0">
                                                    <svg class="w-4 h-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                    </svg>
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="text-sm font-semibold text-gray-800 truncate">{{ $product->name }}</p>
                                                <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                                    @if($product->is_featured)
                                                        <span class="text-xs px-1.5 py-0.5 bg-amber-100 text-amber-700 rounded font-medium">Featured</span>
                                                    @endif
                                                    @foreach($product->tags->take(2) as $tag)
                                                        <span class="text-xs px-1.5 py-0.5 bg-gray-100 text-gray-500 rounded">{{ $tag->name }}</span>
                                                    @endforeach
                                                    @if($product->tags->count() > 2)
                                                        <span class="text-xs text-gray-400">+{{ $product->tags->count() - 2 }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Category --}}
                                    <td class="px-5 py-3.5">
                                        <span class="text-sm text-gray-500">{{ $product->category->name ?? '—' }}</span>
                                    </td>

                                    {{-- Price --}}
                                    <td class="px-5 py-3.5">
                                        @if($product->discount_price)
                                            <p class="text-sm font-bold text-indigo-600">৳{{ number_format($product->discount_price, 2) }}</p>
                                            <p class="text-xs text-gray-400 line-through">৳{{ number_format($product->base_price, 2) }}</p>
                                        @else
                                            <p class="text-sm font-semibold text-gray-800">৳{{ number_format($product->base_price, 2) }}</p>
                                        @endif
                                    </td>

                                    {{-- Status --}}
                                    <td class="px-5 py-3.5">
                                        @if($product->is_active)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">Active</span>
                                        @else
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-600">Inactive</span>
                                        @endif
                                    </td>

                                    {{-- Actions --}}
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.product-variants', $product->id) }}"
                                               class="text-xs font-medium text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100
                                                      px-3 py-1.5 rounded-lg transition">
                                                Variants
                                            </a>
                                            <button
                                                wire:click="delete({{ $product->id }})"
                                                wire:confirm="Delete {{ $product->name }}? This cannot be undone."
                                                class="text-xs font-medium text-red-500 hover:text-red-700
                                                       hover:underline transition">
                                                Delete
                                            </button>
                                        </div>
                                    </td>

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-16 text-center">
                                        <div class="w-12 h-12 bg-gray-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                            <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                            </svg>
                                        </div>
                                        <p class="text-sm font-medium text-gray-400">No products yet</p>
                                        <p class="text-xs text-gray-300 mt-0.5">Add your first product using the form</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

    </div>
</div>
