<div>
    {{-- ── Header ──────────────────────────────────────────────────────────── --}}
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.products') }}"
               class="p-2 rounded-xl bg-white border border-gray-200 text-gray-500 hover:text-primary-600 hover:border-primary-200 hover:bg-primary-50 transition shadow-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $isEditMode ? 'Edit Product' : 'Create Product' }}</h1>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $isEditMode ? 'Update your product details, images, and stock.' : 'Add a new item to your catalog.' }}
                </p>
            </div>
        </div>
        <button wire:click="save"
                class="px-6 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
            {{ $isEditMode ? 'Save Changes' : 'Publish Product' }}
        </button>
    </div>

    {{-- Flash (floating toast, top-right) --}}
    <x-admin.flash-toast />

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 pb-20">

        {{-- ══ LEFT COLUMN ═══════════════════════════════════════════════════ --}}
        <div class="xl:col-span-2 space-y-6">

            {{-- Basic Information --}}
            {{-- Basic Information --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-5">Basic Information</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Product Name</label>
                        <input type="text" wire:model.live="name"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                        @error('name') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Slug URL</label>
                        <input type="text" wire:model="slug"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 text-gray-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                        @error('slug') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 gap-4">
                        <div wire:ignore wire:key="short-desc-editor-wrap" class="relative isolate"
                             x-data="{
                                editor: null,
                                initQuill() {
                                    if (this.editor) return; // guard against double-init on Livewire re-render
                                    this.editor = new Quill(this.$refs.shortEditorEl, {
                                        theme: 'snow',
                                        placeholder: 'Short teaser shown on product cards…',
                                        modules: {
                                            toolbar: [['bold','italic','underline'],[{list:'ordered'},{list:'bullet'}],['link'],['clean']],
                                            keyboard: {
                                                bindings: {
                                                    shiftEnter: {
                                                        key: 13,
                                                        shiftKey: true,
                                                        handler: function (range) {
                                                            this.quill.insertText(range.index, '\n', Quill.sources.USER);
                                                            this.quill.setSelection(range.index + 1, Quill.sources.SILENT);
                                                            return false;
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    });
                                    this.editor.root.innerHTML = @js($short_description);
                                    this.editor.on('text-change', () => {
                                        $wire.set('short_description', this.editor.root.innerHTML, false);
                                    });
                                }
                             }"
                             x-init="$nextTick(() => initQuill())">
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Short Description</label>
                            <div class="overflow-hidden rounded-xl border border-gray-200">
                                <div x-ref="shortEditorEl" class="bg-gray-50" style="min-height:110px"></div>
                            </div>
                            @error('short_description') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                        </div>

                        <div wire:ignore wire:key="full-desc-editor-wrap" class="relative isolate mt-2"
                             x-data="{
                                editor: null,
                                initQuill() {
                                    if (this.editor) return;
                                    this.editor = new Quill(this.$refs.fullEditorEl, {
                                        theme: 'snow',
                                        placeholder: 'Full product description…',
                                        modules: {
                                            toolbar: [['bold','italic','underline'],[{header:[2,3,false]}],[{list:'ordered'},{list:'bullet'}],['link'],['clean']],
                                            keyboard: {
                                                bindings: {
                                                    shiftEnter: {
                                                        key: 13,
                                                        shiftKey: true,
                                                        handler: function (range) {
                                                            this.quill.insertText(range.index, '\n', Quill.sources.USER);
                                                            this.quill.setSelection(range.index + 1, Quill.sources.SILENT);
                                                            return false;
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    });
                                    this.editor.root.innerHTML = @js($description);
                                    this.editor.on('text-change', () => {
                                        $wire.set('description', this.editor.root.innerHTML, false);
                                    });
                                }
                             }"
                             x-init="$nextTick(() => initQuill())">
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Full Description</label>
                            <div class="overflow-hidden rounded-xl border border-gray-200">
                                <div x-ref="fullEditorEl" class="bg-gray-50" style="min-height:180px"></div>
                            </div>
                            @error('description') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>
            {{-- Pricing --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-4">Pricing</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Base Price (৳)</label>
                        <input type="number" step="0.01" wire:model="base_price"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                        @error('base_price') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Discount Price (৳)</label>
                        <input type="number" step="0.01" wire:model="discount_price"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">
                            Flash Sale Price (৳)
                            <span class="ml-1 normal-case font-normal text-gray-400">optional</span>
                        </label>
                        <input type="number" step="0.01" wire:model="flash_price"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition"
                            placeholder="Only used during flash sale">
                        @error('flash_price') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- ── Image Gallery ─────────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Product Gallery</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Upload multiple images. Click a thumbnail to set it as primary.</p>
                    </div>
                    <label class="cursor-pointer px-4 py-2 bg-gray-900 text-white text-xs font-bold rounded-xl hover:bg-gray-800 transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Images
                        <input type="file" wire:model="new_images" multiple accept="image/*" class="hidden">
                    </label>
                </div>

                {{-- Upload progress --}}
                <div wire:loading wire:target="new_images"
                     class="flex items-center gap-2 text-sm text-primary-600 font-medium mb-3">
                    <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    Uploading images…
                </div>

                {{-- Existing images (edit mode) --}}
                @if (!empty($existing_images))
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3 mb-4">
                        @foreach ($existing_images as $img)
                            <div class="relative group rounded-xl overflow-hidden border-2 transition
                                        {{ $img['is_primary'] ? 'border-primary-500 shadow-md' : 'border-gray-200' }}">

                                <img src="{{ $img['url'] }}" alt="{{ $img['alt'] }}"
                                     class="w-full aspect-square object-cover">

                                {{-- Primary badge --}}
                                @if ($img['is_primary'])
                                    <span class="absolute top-1.5 left-1.5 bg-primary-600 text-white text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded-md shadow">
                                        Primary
                                    </span>
                                @endif

                                {{-- Hover actions --}}
                                <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition flex flex-col items-center justify-center gap-2 p-2">
                                    @if (!$img['is_primary'])
                                        <button wire:click="setPrimaryImage({{ $img['id'] }})"
                                                class="w-full text-[10px] font-bold bg-white text-gray-900 rounded-lg py-1 hover:bg-primary-50 hover:text-primary-700 transition">
                                            Set Primary
                                        </button>
                                    @endif
                                    <button wire:click="deleteImage({{ $img['id'] }})"
                                            wire:confirm="Delete this image?"
                                            class="w-full text-[10px] font-bold bg-red-500 text-white rounded-lg py-1 hover:bg-red-600 transition">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Preview new uploads (create mode) --}}
                @if (!empty($new_images))
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3 mt-2">
                        @foreach ($new_images as $i => $img)
                            @php
                                try { $previewUrl = $img->temporaryUrl(); } catch (\Exception $e) { $previewUrl = null; }
                            @endphp
                            <div class="relative rounded-xl overflow-hidden border-2 border-dashed border-primary-300
                                        {{ $i === 0 ? 'ring-2 ring-primary-500' : '' }}">
                                @if ($previewUrl)
                                    <img src="{{ $previewUrl }}" class="w-full aspect-square object-cover">
                                    @if ($i === 0)
                                        <span class="absolute top-1.5 left-1.5 bg-primary-600 text-white text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded-md">Primary</span>
                                    @endif
                                @else
                                    <div class="w-full aspect-square flex items-center justify-center bg-gray-100">
                                        <span class="text-xs text-gray-400">Preview N/A</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if (empty($existing_images) && empty($new_images))
                    <div class="border-2 border-dashed border-gray-200 rounded-xl h-32 flex items-center justify-center">
                        <p class="text-sm text-gray-400 font-medium">No images yet. Click "Add Images" to upload.</p>
                    </div>
                @endif
            </div>

            {{-- ── Variants ──────────────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Product Variants</h2>
                        <p class="text-xs text-gray-500 mt-1">Add sizes, colors, or weights. Drag the handle to set display order.</p>
                    </div>
                </div>

                <div class="bg-gray-50/50 border border-gray-100 rounded-xl p-4 mb-6">
                                        {{-- How to fill this form --}}
                    <div class="mb-4 rounded-lg border border-blue-100 bg-blue-50 px-3 py-2.5 text-[11px] text-blue-800 leading-relaxed">
                        <p class="font-bold mb-1">How to fill this form</p>
                        <ul class="list-disc pl-4 space-y-0.5">
                            <li><strong>SKU</strong> is optional. Leave it blank and a unique code is created automatically (e.g. <span class="font-mono">P54-500GM</span>). If you type one, it must be unique across <u>all products</u>, using letters, numbers, - _ . only. It is saved in capitals.</li>
                            <li><strong>Attribute + Value</strong> describe the option (Attribute: Weight, Value: 500gm). The same pair cannot be added twice to one product.</li>
                            <li><strong>Price (+/-)</strong> is added to the product price. Use 0 for no change, or a negative number for a discount.</li>
                            <li><strong>Override Price</strong> replaces the final price completely. Leave blank to use the product price + adjustment.</li>
                            <li><strong>Stock</strong> must be a whole number (0 or more). Turn the toggle off if this variant is always available.</li>
                        </ul>
                    </div>

                    {{-- Error summary --}}
                    @if ($errors->hasAny(['v_sku','v_variant_title','v_attr_name','v_attr_value','v_price_adj','v_price_override','v_image_id','v_stock']))
                        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-700">
                            Please fix the highlighted fields below before saving this variant.
                        </div>
                    @endif

                    <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
                        <div class="col-span-2 md:col-span-1">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">SKU <span class="normal-case font-normal text-gray-400">optional</span></label>
                            <input type="text" wire:model.blur="v_sku" placeholder="Auto if blank"
                                   class="w-full px-3 py-2 text-sm border rounded-lg uppercase {{ $errors->has('v_sku') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                            @error('v_sku') <p class="text-red-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                        </div>
                        <div class="col-span-2 md:col-span-1">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
                                Variant Title <span class="normal-case font-normal text-gray-400">optional</span>
                            </label>
                            <input type="text" wire:model.blur="v_variant_title" placeholder="e.g. Pro Max Edition"
                                   class="w-full px-3 py-2 text-sm border rounded-lg {{ $errors->has('v_variant_title') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                            @error('v_variant_title') <p class="text-red-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Attribute <span class="text-red-500">*</span></label>
                            <input type="text" wire:model.blur="v_attr_name" placeholder="e.g. Size"
                                   class="w-full px-3 py-2 text-sm border rounded-lg {{ $errors->has('v_attr_name') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                            @error('v_attr_name') <p class="text-red-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Value <span class="text-red-500">*</span></label>
                            <input type="text" wire:model.blur="v_attr_value" placeholder="e.g. 100ml"
                                   class="w-full px-3 py-2 text-sm border rounded-lg {{ $errors->has('v_attr_value') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                            @error('v_attr_value') <p class="text-red-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Price (+/-) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" wire:model.blur="v_price_adj" placeholder="0"
                                   class="w-full px-3 py-2 text-sm border rounded-lg {{ $errors->has('v_price_adj') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                            @error('v_price_adj') <p class="text-red-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
                                Override Price <span class="normal-case font-normal text-gray-400">optional</span>
                            </label>
                            <input type="number" step="0.01" min="0" wire:model.blur="v_price_override" placeholder="Absolute ৳"
                                   class="w-full px-3 py-2 text-sm border rounded-lg {{ $errors->has('v_price_override') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                            @error('v_price_override') <p class="text-red-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Stock</label>
                                <button type="button" wire:click="$toggle('v_track_stock')"
                                        class="relative inline-flex h-4 w-7 rounded-full border-2 border-transparent transition-colors
                                               {{ $v_track_stock ? 'bg-primary-600' : 'bg-gray-300' }}"
                                        title="Toggle stock tracking for this variant">
                                    <span class="inline-block h-3 w-3 transform rounded-full bg-white transition
                                                {{ $v_track_stock ? 'translate-x-3' : 'translate-x-0' }}"></span>
                                </button>
                            </div>
                            <input type="number" min="0" step="1" wire:model.blur="v_stock" placeholder="0" @disabled(!$v_track_stock)
                                   class="w-full px-3 py-2 text-sm border rounded-lg disabled:bg-gray-100 disabled:text-gray-400 {{ $errors->has('v_stock') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                            @error('v_stock') <p class="text-red-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                            @if (!$v_track_stock)
                                <p class="text-[9px] text-gray-400 mt-0.5 font-medium">Not tracked — always purchasable</p>
                            @endif
                        </div>
                    </div>

                    {{-- Variant image picker — reuses the product's own gallery (edit mode only, since
                         create-mode products have no persisted media yet). --}}
                    @if ($isEditMode)
                        <div class="mt-3">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1.5">
                                Variant Image <span class="normal-case font-normal text-gray-400">optional — pick from gallery above</span>
                            </label>
                            @if (!empty($existing_images))
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="$set('v_image_id', '')"
                                            class="w-14 h-14 rounded-lg border-2 flex items-center justify-center text-[9px] font-bold uppercase text-gray-400 transition
                                                   {{ $v_image_id === '' ? 'border-primary-500 bg-primary-50 text-primary-600' : 'border-gray-200 bg-white' }}">
                                        None
                                    </button>
                                    @foreach ($existing_images as $img)
                                        <button type="button" wire:click="$set('v_image_id', {{ $img['id'] }})"
                                                class="w-14 h-14 rounded-lg overflow-hidden border-2 transition
                                                       {{ (string) $v_image_id === (string) $img['id'] ? 'border-primary-500 ring-2 ring-primary-200' : 'border-gray-200' }}">
                                            <img src="{{ $img['thumb'] ?? $img['url'] }}" class="w-full h-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-gray-400">Upload gallery images above first, then assign one here.</p>
                            @endif
                        </div>
                    @endif

                    <div class="flex items-center gap-2 mt-3">
                        <button type="button" wire:click="addVariant"
                                class="flex-1 py-2 text-white text-xs font-bold rounded-lg transition
                                       {{ $editing_variant_ref !== null ? 'bg-primary-600 hover:bg-primary-700' : 'bg-gray-900 hover:bg-gray-800' }}">
                            {{ $editing_variant_ref !== null ? 'Update Variant' : 'Add Variant' }}
                        </button>
                        @if ($editing_variant_ref !== null)
                            <button type="button" wire:click="cancelVariantEdit"
                                    class="px-4 py-2 text-xs font-bold text-gray-400 hover:text-gray-600">Cancel</button>
                        @endif
                    </div>
                    @error('v_image_id') <p class="text-red-500 text-[10px] mt-2 font-medium">{{ $message }}</p> @enderror
                    @if (session()->has('variant_success'))
                        <p class="text-green-600 text-xs mt-2 font-bold">{{ session('variant_success') }}</p>
                    @endif
                    @error('pending_variants')
                        <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-700">{{ $message }}</div>
                    @enderror
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-gray-100">
                                <th class="py-2 w-6"></th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Image</th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Title / SKU</th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Attribute</th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Value</th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Price Adj.</th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Final Price</th>
                                <th class="py-2 text-left text-[11px] font-bold text-gray-400 uppercase">Stock</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50" wire:sort="sortVariant">
                            @forelse ($isEditMode ? $product->variants : $pending_variants as $key => $variant)
                                @php
                                    $sku          = $isEditMode ? $variant->sku              : $variant['sku'];
                                    $variantTitle = $isEditMode ? $variant->variant_title     : ($variant['variant_title'] ?? null);
                                    $aName        = $isEditMode ? $variant->attribute_name    : $variant['attribute_name'];
                                    $aVal         = $isEditMode ? $variant->attribute_value   : $variant['attribute_value'];
                                    $padj         = $isEditMode ? $variant->price_adjustment  : $variant['price_adjustment'];
                                    $override     = $isEditMode ? $variant->price_override    : ($variant['price_override'] ?? null);
                                    $trackStock   = $isEditMode ? $variant->track_stock       : ($variant['track_stock'] ?? true);
                                    $stk          = $isEditMode ? $variant->stock_quantity     : $variant['stock_quantity'];
                                    $ref          = $isEditMode ? $variant->id                : $key;
                                    $thumbUrl     = $isEditMode ? ($variant->image?->getUrl('thumb') ?? $variant->image?->getUrl()) : null;
                                    $finalPrice   = $isEditMode ? $variant->effective_price : null;
                                @endphp
                                <tr wire:key="variant-row-{{ $ref }}" wire:sort:item="{{ $ref }}">
                                    <td class="py-2.5 pr-2 w-6">
                                        <span wire:sort:handle
                                              class="inline-flex cursor-grab active:cursor-grabbing text-gray-300 hover:text-gray-500 transition"
                                              title="Drag to reorder" aria-label="Drag to reorder">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                <circle cx="7" cy="5" r="1.5"/><circle cx="13" cy="5" r="1.5"/>
                                                <circle cx="7" cy="10" r="1.5"/><circle cx="13" cy="10" r="1.5"/>
                                                <circle cx="7" cy="15" r="1.5"/><circle cx="13" cy="15" r="1.5"/>
                                            </svg>
                                        </span>
                                    </td>
                                    <td class="py-2.5">
                                        @if ($thumbUrl)
                                            <img src="{{ $thumbUrl }}" class="w-9 h-9 rounded-lg object-cover border border-gray-200">
                                        @else
                                            <span class="w-9 h-9 rounded-lg bg-gray-100 flex items-center justify-center text-[9px] text-gray-300 font-bold">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-sm">
                                        @if ($variantTitle)
                                            <span class="font-bold text-gray-800">{{ $variantTitle }}</span>
                                            <span class="block text-[10px] font-mono text-gray-400">{{ $sku }}</span>
                                        @else
                                            <span class="font-mono text-gray-700">{{ $sku }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-sm text-gray-600">{{ $aName }}</td>
                                    <td class="py-2.5 text-sm font-bold text-gray-800">{{ $aVal }}</td>
                                    <td class="py-2.5 text-sm {{ $padj >= 0 ? 'text-gray-600' : 'text-green-600' }}">
                                        {{ $padj >= 0 ? '+' : '' }}৳{{ number_format($padj, 0) }}
                                    </td>
                                    <td class="py-2.5 text-sm font-bold text-primary-600">
                                        @if ($override !== null)
                                            ৳{{ number_format($override, 2) }}
                                            <span class="text-[9px] font-bold uppercase text-amber-600 bg-amber-50 px-1 py-0.5 rounded ml-1">Override</span>
                                        @elseif ($finalPrice !== null)
                                            ৳{{ number_format($finalPrice, 2) }}
                                        @else
                                            <span class="text-gray-300">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-sm">
                                        @if (!$trackStock)
                                            <span class="text-blue-600 font-bold text-[11px] uppercase">Not Tracked</span>
                                        @elseif ($stk <= 0)
                                            <span class="text-red-600 font-bold">Out</span>
                                        @elseif ($stk <= 5)
                                            <span class="text-amber-600 font-bold">{{ $stk }} ⚠</span>
                                        @else
                                            <span class="text-gray-700">{{ $stk }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-right whitespace-nowrap">
                                        <button wire:click="editVariant({{ $isEditMode ? $ref : "'{$ref}'" }})"
                                                class="text-xs font-bold text-primary-600 hover:text-primary-700 mr-3">Edit</button>
                                        <button wire:click="removeVariant({{ $ref }})"
                                                class="text-xs font-bold text-red-500 hover:text-red-700">Remove</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-6 text-center text-sm text-gray-400 font-medium">No variants added yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ── Specifications ────────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-5">Product Specifications</h2>
                @foreach ($pending_attributes as $i => $attr)
                    <div @class([
                            'flex items-center justify-between p-3 border rounded-xl mb-2',
                            'bg-primary-50 border-primary-200' => $editing_attribute_index === $i,
                            'bg-gray-50 border-gray-100' => $editing_attribute_index !== $i,
                        ])>
                        <span class="text-sm">
                            <strong class="text-gray-800">{{ $attr['key'] }}:</strong>
                            <span class="text-gray-600">{{ $attr['value'] }}</span>
                        </span>
                        <span class="flex items-center gap-3 shrink-0">
                            <button type="button" wire:click="editAttribute({{ $i }})"
                                    class="text-primary-600 text-xs font-bold hover:text-primary-700">Edit</button>
                            <button type="button" wire:click="removeAttribute({{ $i }})"
                                    class="text-red-500 text-xs font-bold">Remove</button>
                        </span>
                    </div>
                @endforeach
                <div class="grid grid-cols-2 gap-3 mt-3">
                    <input type="text" wire:model="attr_key" placeholder="Key (e.g. Brand)"
                           class="px-4 py-2.5 text-sm border border-gray-200 rounded-xl">
                    <input type="text" wire:model="attr_value" placeholder="Value (e.g. Apple)"
                           class="px-4 py-2.5 text-sm border border-gray-200 rounded-xl">
                </div>
                <div class="flex items-center gap-2 mt-3">
                    <button type="button" wire:click="addAttribute"
                            class="flex-1 py-2 border-2 border-dashed rounded-xl text-xs font-bold transition
                                   {{ $editing_attribute_index !== false
                                        ? 'border-primary-400 text-primary-600 bg-primary-50 hover:bg-primary-100'
                                        : 'border-gray-200 text-gray-500 hover:border-primary-300 hover:text-primary-600' }}">
                        {{ $editing_attribute_index !== false ? 'Update Spec' : '+ Add Spec' }}
                    </button>
                    @if ($editing_attribute_index !== false)
                        <button type="button" wire:click="cancelAttributeEdit"
                                class="px-3 py-2 text-xs font-bold text-gray-400 hover:text-gray-600">Cancel</button>
                    @endif
                </div>
            </div>

            {{-- ── FAQs ──────────────────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-1">Frequently Asked Questions</h2>
                <p class="text-xs text-gray-500 mb-5">Answer common pre-purchase questions for this product.</p>

                @if (!empty($pending_faqs))
                    <div class="space-y-2 mb-5">
                        @foreach ($pending_faqs as $i => $faq)
                            <div @class([
                                    'flex items-start justify-between gap-3 p-3 border rounded-xl',
                                    'bg-primary-50 border-primary-200' => $editing_faq_index === $i,
                                    'bg-gray-50 border-gray-100' => $editing_faq_index !== $i,
                                ])>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-gray-800">{{ $faq['question'] }}</p>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $faq['answer'] }}</p>
                                    @if (!empty($faq['faq_library_id']))
                                        <span class="inline-block mt-1 text-[9px] font-bold uppercase tracking-wide text-primary-600 bg-primary-50 px-1.5 py-0.5 rounded">From Library</span>
                                    @endif
                                </div>
                                <span class="flex items-center gap-3 shrink-0">
                                    <button type="button" wire:click="editFaq({{ $i }})"
                                            class="text-primary-600 text-xs font-bold hover:text-primary-700">Edit</button>
                                    <button type="button" wire:click="removeFaq({{ $i }})"
                                            class="text-red-500 text-xs font-bold hover:text-red-700">Remove</button>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($faqLibrary->isNotEmpty())
                    <div class="flex gap-2 mb-4">
                        <select wire:model="faq_library_pick"
                                class="flex-1 px-3 py-2 text-sm border border-gray-200 rounded-xl bg-gray-50">
                            <option value="">Import from FAQ library…</option>
                            @foreach ($faqLibrary as $lib)
                                <option value="{{ $lib->id }}">{{ $lib->question }}</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="importFaqFromLibrary"
                                class="px-4 py-2 bg-gray-900 text-white text-xs font-bold rounded-xl hover:bg-gray-800 transition">
                            Import
                        </button>
                    </div>
                @endif

                <div class="space-y-2">
                    <input type="text" wire:model="faq_question" placeholder="Question"
                           class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50">
                    @error('faq_question') <p class="text-red-500 text-xs font-medium">{{ $message }}</p> @enderror
                    <textarea wire:model="faq_answer" rows="2" placeholder="Answer"
                              class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 resize-none"></textarea>
                    @error('faq_answer') <p class="text-red-500 text-xs font-medium">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-center gap-2 mt-3">
                    <button type="button" wire:click="addFaq"
                            class="flex-1 py-2 border-2 border-dashed rounded-xl text-xs font-bold transition
                                   {{ $editing_faq_index !== false
                                        ? 'border-primary-400 text-primary-600 bg-primary-50 hover:bg-primary-100'
                                        : 'border-gray-200 text-gray-500 hover:border-primary-300 hover:text-primary-600' }}">
                        {{ $editing_faq_index !== false ? 'Update FAQ' : '+ Add FAQ' }}
                    </button>
                    @if ($editing_faq_index !== false)
                        <button type="button" wire:click="cancelFaqEdit"
                                class="px-3 py-2 text-xs font-bold text-gray-400 hover:text-gray-600">Cancel</button>
                    @endif
                </div>
            </div>
        </div>

        {{-- ══ RIGHT COLUMN ═══════════════════════════════════════════════════ --}}
        <div class="xl:col-span-1 space-y-6">

            {{-- Organization --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-4">Organization</h2>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">
                    Category <span class="text-red-500">*</span>
                </label>
                <select wire:model="category_id"
                        class="w-full px-4 py-2.5 text-sm border rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition mb-2
                               {{ $errors->has('category_id') ? 'border-red-300' : 'border-gray-200' }}">
                    <option value="">Select primary category…</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">
                            {{ $category->is_parent ? '' : '— ' }}{{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <p class="text-red-500 text-xs -mt-1 mb-2 font-medium">{{ $message }}</p>
                @else
                    <p class="text-[11px] text-gray-400 -mt-1 mb-2">Required — pick a top-level or sub-category below the tree.</p>
                @enderror

                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1.5">Also show in (optional)</p>
                <div class="max-h-40 sm:max-h-48 overflow-y-auto p-2 bg-gray-50 rounded-xl border border-gray-100 mb-4 divide-y divide-gray-100">
                    @foreach ($categories as $category)
                        @if ((string) $category->id !== (string) $category_id)
                            <label wire:key="cat-toggle-{{ $category->id }}"
                                   class="flex items-center gap-2 py-2 px-1.5 cursor-pointer hover:bg-white rounded-lg transition
                                          {{ $category->is_parent ? '' : 'pl-6' }}">
                                <input type="checkbox"
                                       wire:click="toggleSecondaryCategory({{ $category->id }})"
                                       @checked(in_array($category->id, $category_ids, true))
                                       class="rounded text-primary-600 shrink-0">
                                <span class="text-xs sm:text-sm break-words
                                             {{ $category->is_parent ? 'font-bold text-gray-800' : 'font-medium text-gray-600' }}">
                                    {{ $category->name }}
                                </span>
                            </label>
                        @endif
                    @endforeach
                </div>
                <select wire:model="status"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-primary-500">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                    <option value="archived">Archived</option>
                </select>
                @error('category_id') <p class="text-red-500 text-xs mb-3 font-medium">{{ $message }}</p> @enderror

                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Tags</label>
                <div class="flex flex-wrap gap-2 mb-2">
                    @foreach ($selected_tags as $i => $tag)
                        <span class="px-2 py-1 bg-gray-900 text-white text-[11px] font-bold rounded-md flex items-center gap-1">
                            {{ $tag }}
                            <button type="button" wire:click="removeTag({{ $i }})">×</button>
                        </span>
                    @endforeach
                </div>
                <input type="text" wire:model.live="tag_input" wire:keydown.enter.prevent="addTag"
                       placeholder="Type and press Enter or comma"
                       class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
            </div>

            {{-- ── SEO ───────────────────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-1">SEO</h2>
                <p class="text-xs text-gray-500 mb-4">Optional — falls back to product name & description if left blank.</p>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Meta Title</label>
                        <input type="text" wire:model="meta_title" placeholder="{{ $name ?: 'Defaults to product name' }}"
                               class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Meta Description</label>
                        <textarea wire:model="meta_description" rows="2" placeholder="Defaults to short description (trimmed to 160 chars)"
                                  class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition resize-none"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Meta Keywords</label>
                        <input type="text" wire:model="meta_keywords" placeholder="comma, separated, keywords"
                               class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                    </div>
                </div>
            </div>

            {{-- Pricing --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-4">Pricing</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Base Price (৳)</label>
                        <input type="number" step="0.01" wire:model="base_price"
                               class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                        @error('base_price') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Discount Price (৳)</label>
                        <input type="number" step="0.01" wire:model="discount_price"
                               class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                    </div>
                </div>
            </div>
            {{-- Flash Sale --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Flash Sale</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Set a timed discount window</p>
                    </div>
                    <button type="button" wire:click="$toggle('is_flash_sale')"
                            class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors
                                {{ $is_flash_sale ? 'bg-red-500' : 'bg-gray-300' }}">
                        <span class="inline-block h-4 w-4 transform rounded-full bg-white transition
                                    {{ $is_flash_sale ? 'translate-x-4' : 'translate-x-0' }}"></span>
                    </button>
                </div>

                @if ($is_flash_sale)
                    <div class="space-y-3 pt-1" x-data>

                        {{-- Active status indicator --}}
                        @if ($flash_starts_at && $flash_ends_at)
                            @php
                                $now = now();
                                $start = \Carbon\Carbon::parse($flash_starts_at);
                                $end   = \Carbon\Carbon::parse($flash_ends_at);
                                $isLive = $now->between($start, $end);
                                $isScheduled = $now->lt($start);
                                $isExpired = $now->gt($end);
                            @endphp
                            <div class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-bold
                                        {{ $isLive ? 'bg-green-50 text-green-700 border border-green-200' : '' }}
                                        {{ $isScheduled ? 'bg-blue-50 text-blue-700 border border-blue-200' : '' }}
                                        {{ $isExpired ? 'bg-red-50 text-red-600 border border-red-200' : '' }}">
                                <span class="w-1.5 h-1.5 rounded-full
                                            {{ $isLive ? 'bg-green-500 animate-pulse' : '' }}
                                            {{ $isScheduled ? 'bg-blue-400' : '' }}
                                            {{ $isExpired ? 'bg-red-400' : '' }}"></span>
                                {{ $isLive ? 'Live now' : ($isScheduled ? 'Scheduled' : 'Expired') }}
                            </div>
                        @endif

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
                                Starts At
                            </label>
                            <input type="datetime-local" wire:model="flash_starts_at"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-xl bg-gray-50
                                        focus:bg-white focus:outline-none focus:ring-2 focus:ring-red-400 transition">
                            @error('flash_starts_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
                                Ends At
                            </label>
                            <input type="datetime-local" wire:model="flash_ends_at"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-xl bg-gray-50
                                        focus:bg-white focus:outline-none focus:ring-2 focus:ring-red-400 transition">
                            @error('flash_ends_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Price summary --}}
                        @if ($flash_price && $base_price)
                            @php
                                $saving = $base_price - $flash_price;
                                $pct = $base_price > 0 ? round(($saving / $base_price) * 100) : 0;
                            @endphp
                            <div class="bg-red-50 border border-red-100 rounded-xl px-4 py-3 flex items-center justify-between">
                                <div>
                                    <p class="text-[10px] font-bold text-red-400 uppercase tracking-wider">Flash Price</p>
                                    <p class="text-lg font-bold text-red-600">৳{{ number_format($flash_price, 2) }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[10px] font-bold text-red-400 uppercase tracking-wider">You Save</p>
                                    <p class="text-sm font-bold text-red-600">{{ $pct }}% · ৳{{ number_format($saving, 2) }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <p class="text-xs text-gray-400 font-medium">Toggle on to schedule a flash sale for this product.</p>
                @endif
            </div>

            {{-- ── Stock Management ─────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-gray-900">Stock Management</h2>
                        @if (!$track_stock)
                            <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 bg-blue-50 text-blue-600 border border-blue-200 rounded-full">Not Tracked</span>
                        @elseif ($stock_quantity <= 0)
                            <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 bg-red-50 text-red-600 border border-red-200 rounded-full">Out of Stock</span>
                        @elseif ($stock_quantity <= $low_stock_threshold)
                            <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 bg-amber-50 text-amber-600 border border-amber-200 rounded-full">Low Stock</span>
                        @else
                            <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 bg-green-50 text-green-600 border border-green-200 rounded-full">In Stock</span>
                        @endif
                    </div>
                    <button type="button" wire:click="$toggle('track_stock')"
                            class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors {{ $track_stock ? 'bg-primary-600' : 'bg-gray-300' }}">
                        <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $track_stock ? 'translate-x-4' : 'translate-x-0' }}"></span>
                    </button>
                </div>
                @if (!$track_stock)
                    <p class="text-xs text-gray-400 font-medium mb-2">Stock tracking is off — this product is always purchasable regardless of quantity.</p>
                @endif
                <div class="space-y-4" @if(!$track_stock) style="display:none" @endif>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Current Stock Quantity</label>
                        <input type="number" wire:model.live="stock_quantity" min="0"
                               class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                        @error('stock_quantity') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">
                            Low Stock Alert Threshold
                            <span class="ml-1 text-gray-400 normal-case font-normal">(alert when stock ≤ this)</span>
                        </label>
                        <input type="number" wire:model.live="low_stock_threshold" min="1"
                               class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                    </div>
                </div>
                {{-- Visual stock meter --}}
                @if ($track_stock && $low_stock_threshold > 0 && $stock_quantity >= 0)
                    @php
                        $pct = $low_stock_threshold > 0
                            ? min(100, ($stock_quantity / max($low_stock_threshold * 2, 1)) * 100)
                            : 100;
                        $barColor = $stock_quantity <= 0 ? 'bg-red-500' : ($stock_quantity <= $low_stock_threshold ? 'bg-amber-400' : 'bg-green-500');
                    @endphp
                    <div class="mt-4">
                        <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500 {{ $barColor }}"
                                 style="width: {{ $pct }}%"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1 font-medium">{{ $stock_quantity }} units in stock</p>
                    </div>
                @endif
            </div>

            {{-- Shipping / Weight --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-1">Shipping</h2>
                <p class="text-xs text-gray-500 mb-4">Used to auto-fill the parcel weight when booking a courier.</p>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">
                    Weight per unit (grams)
                </label>
                <input type="number" min="1" max="25000" step="1" wire:model="weight_grams" placeholder="e.g. 300"
                       class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                @error('weight_grams') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                <p class="text-[11px] text-gray-400 mt-1.5">Product only, without packaging. Leave blank if unknown.</p>
            </div>

            {{-- Visibility --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
                <h2 class="text-base font-bold text-gray-900 mb-1">Visibility</h2>
                <div class="flex items-center justify-between">
                    <span class="text-sm font-bold text-gray-700">Active</span>
                    <button type="button" wire:click="$toggle('is_active')"
                            class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors {{ $is_active ? 'bg-primary-600' : 'bg-gray-300' }}">
                        <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                    </button>
                </div>

                {{-- ✅ ADD THIS --}}
                <div class="flex items-center justify-between">
                    <span class="text-sm font-bold text-gray-700">Featured</span>
                    <button type="button" wire:click="$toggle('is_featured')"
                            class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors {{ $is_featured ? 'bg-amber-500' : 'bg-gray-300' }}">
                        <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $is_featured ? 'translate-x-4' : 'translate-x-0' }}"></span>
                    </button>
                </div>
                <div class="flex items-center gap-3">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model="has_landing_page" class="sr-only peer">
                        <div class="w-10 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                    </label>
                    <span class="text-sm font-semibold text-gray-700">Enable Landing Page (/lp/{{ $product->slug ?? 'slug' }})</span>
                </div>

                                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-sm font-bold text-gray-700">Flash Sale</span>
                        <p class="text-[11px] text-gray-400">Show in flash sale section</p>
                    </div>
                    <button type="button" wire:click="$toggle('is_flash_sale')"
                            class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors {{ $is_flash_sale ? 'bg-red-500' : 'bg-gray-300' }}">
                        <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $is_flash_sale ? 'translate-x-4' : 'translate-x-0' }}"></span>
                    </button>
                </div>

                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-sm font-bold text-gray-700">Free Shipping</span>
                        <p class="text-[11px] text-gray-400">Order ships free only if every cart item is free-shipping eligible</p>
                    </div>
                    <button type="button" wire:click="$toggle('is_free_shipping')"
                            class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors {{ $is_free_shipping ? 'bg-green-500' : 'bg-gray-300' }}">
                        <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $is_free_shipping ? 'translate-x-4' : 'translate-x-0' }}"></span>
                    </button>
                </div>
            </div>

        </div>
    </div>
    {{-- ── Sticky Bottom Save Bar ─────────────────────────────────────────── --}}
    <div class="fixed bottom-0 left-0 right-0 lg:left-64 z-30 bg-white border-t border-gray-200 shadow-[0_-4px_12px_rgba(0,0,0,0.06)]">
        <div class="max-w-full px-6 py-3.5 flex items-center justify-between gap-4">
            <div class="hidden sm:flex items-center gap-2 text-xs text-gray-400 font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Changes are saved only when you click Save.
            </div>

            <div class="flex items-center gap-3 ml-auto">
                <a href="{{ route('admin.products') }}"
                   class="px-5 py-2.5 text-sm font-bold text-gray-500 hover:text-gray-700 transition">
                    Cancel
                </a>
                <button wire:click="save"
                        wire:loading.attr="disabled"
                        wire:target="save"
                        class="px-8 py-2.5 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white text-sm font-bold rounded-xl transition shadow-sm flex items-center gap-2">
                    <span wire:loading.remove wire:target="save">
                        {{ $isEditMode ? 'Save Changes' : 'Publish Product' }}
                    </span>
                    <span wire:loading wire:target="save" class="flex items-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Saving…
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- Spacer so the sticky bar doesn't overlap the last card --}}
    <div class="h-20"></div>
</div>
