<div>
    {{-- ── Header ──────────────────────────────────────────────────────────── --}}
    <div class="mb-5 flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('admin.products') }}"
               title="Back to products" aria-label="Back to products"
               class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 transition hover:bg-gray-50 hover:text-gray-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div class="min-w-0">
                <h1 class="text-lg font-semibold tracking-tight text-gray-900 sm:text-xl">
                    {{ $isEditMode ? 'Edit product' : 'Create product' }}
                </h1>
                <p class="mt-0.5 text-[13px] text-gray-500">
                    {{ $isEditMode ? 'Update your product details, images, and stock.' : 'Add a new item to your catalog.' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Flash (floating toast, top-right) --}}
    <x-admin.flash-toast />

    <div class="grid grid-cols-1 gap-5 pb-20 xl:grid-cols-3">

        {{-- ══ LEFT COLUMN ═══════════════════════════════════════════════════ --}}
        <div class="space-y-5 xl:col-span-2">

            {{-- Basic information --}}
            <div class="admin-card">
                <h2 class="admin-card-title mb-4">Basic information</h2>
                <div class="space-y-4">
                    <div>
                        <label class="admin-label">Product name</label>
                        <input type="text" wire:model.live="name"
                               class="admin-input {{ $errors->has('name') ? 'admin-input-error' : '' }}">
                        @error('name') <p class="admin-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="admin-label">Slug URL</label>
                        <input type="text" wire:model="slug"
                               class="admin-input font-mono text-gray-500 {{ $errors->has('slug') ? 'admin-input-error' : '' }}">
                        @error('slug') <p class="admin-error">{{ $message }}</p> @enderror
                    </div>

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
                        <label class="admin-label">Short description</label>
                        <div class="overflow-hidden rounded-lg border border-gray-300">
                            <div x-ref="shortEditorEl" class="bg-white" style="min-height:110px"></div>
                        </div>
                        @error('short_description') <p class="admin-error">{{ $message }}</p> @enderror
                    </div>

                    <div wire:ignore wire:key="full-desc-editor-wrap" class="relative isolate"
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
                        <label class="admin-label">Full description</label>
                        <div class="overflow-hidden rounded-lg border border-gray-300">
                            <div x-ref="fullEditorEl" class="bg-white" style="min-height:180px"></div>
                        </div>
                        @error('description') <p class="admin-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Pricing --}}
            <div class="admin-card">
                <h2 class="admin-card-title mb-4">Pricing</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="admin-label">Base price (৳)</label>
                        <input type="number" step="0.01" wire:model="base_price"
                               class="admin-input {{ $errors->has('base_price') ? 'admin-input-error' : '' }}">
                        @error('base_price') <p class="admin-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="admin-label">Discount price (৳)</label>
                        <input type="number" step="0.01" wire:model="discount_price" class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">
                            Flash sale price (৳)
                            <span class="font-normal text-gray-400">· optional</span>
                        </label>
                        <input type="number" step="0.01" wire:model="flash_price" placeholder="Only during flash sale"
                               class="admin-input {{ $errors->has('flash_price') ? 'admin-input-error' : '' }}">
                        @error('flash_price') <p class="admin-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Gallery --}}
            <div class="admin-card">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="admin-card-title">Gallery</h2>
                        <p class="admin-card-sub">Upload multiple images. Hover a thumbnail to set it as primary.</p>
                    </div>
                    <label class="admin-btn admin-btn-secondary cursor-pointer">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add images
                        <input type="file" wire:model="new_images" multiple accept="image/*" class="hidden">
                    </label>
                </div>

                {{-- Upload progress --}}
                <div wire:loading wire:target="new_images"
                     class="mb-3 flex items-center gap-2 text-sm font-medium text-primary-600">
                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    Uploading images…
                </div>

                {{-- Existing images (edit mode) --}}
                @if (!empty($existing_images))
                    <div class="mb-4 grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5">
                        @foreach ($existing_images as $img)
                            <div class="group relative overflow-hidden rounded-lg border-2 transition
                                        {{ $img['is_primary'] ? 'border-primary-500' : 'border-gray-200' }}">
                                <img src="{{ $img['url'] }}" alt="{{ $img['alt'] }}"
                                     class="aspect-square w-full object-cover">

                                @if ($img['is_primary'])
                                    <span class="absolute left-1.5 top-1.5 rounded-md bg-primary-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                        Primary
                                    </span>
                                @endif

                                <div class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 bg-black/50 p-2 opacity-0 transition group-hover:opacity-100">
                                    @if (!$img['is_primary'])
                                        <button type="button" wire:click="setPrimaryImage({{ $img['id'] }})"
                                                class="w-full rounded-md bg-white py-1 text-[11px] font-medium text-gray-900 transition hover:bg-primary-50 hover:text-primary-700">
                                            Set primary
                                        </button>
                                    @endif
                                    <button type="button" wire:click="deleteImage({{ $img['id'] }})"
                                            wire:confirm="Delete this image?"
                                            class="w-full rounded-md bg-red-500 py-1 text-[11px] font-medium text-white transition hover:bg-red-600">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Preview new uploads (create mode) --}}
                @if (!empty($new_images))
                    <div class="mt-2 grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5">
                        @foreach ($new_images as $i => $img)
                            @php
                                try { $previewUrl = $img->temporaryUrl(); } catch (\Exception $e) { $previewUrl = null; }
                            @endphp
                            <div class="relative overflow-hidden rounded-lg border-2 border-dashed border-primary-300
                                        {{ $i === 0 ? 'ring-2 ring-primary-500' : '' }}">
                                @if ($previewUrl)
                                    <img src="{{ $previewUrl }}" class="aspect-square w-full object-cover">
                                    @if ($i === 0)
                                        <span class="absolute left-1.5 top-1.5 rounded-md bg-primary-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">Primary</span>
                                    @endif
                                @else
                                    <div class="flex aspect-square w-full items-center justify-center bg-gray-100">
                                        <span class="text-xs text-gray-400">Preview N/A</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if (empty($existing_images) && empty($new_images))
                    <div class="flex h-28 items-center justify-center rounded-lg border border-dashed border-gray-300">
                        <p class="text-sm text-gray-400">No images yet. Click “Add images” to upload.</p>
                    </div>
                @endif
            </div>

            {{-- Social proof --}}
            <div class="admin-card">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="admin-card-title">Social proof</h2>
                        <p class="admin-card-sub">
                            Facebook comment / review screenshots for the landing page carousel. You can crop each one before it uploads. Drag the handle to reorder.
                            <span class="font-medium text-gray-500">
                                {{ count($existing_proofs) + count($new_proofs) }} / {{ \App\Livewire\Admin\ProductForm::MAX_PROOFS }}
                            </span>
                        </p>
                    </div>

                    {{-- Picker + crop dialog. wire:ignore keeps the dialog state alive across Livewire re-renders. --}}
                    <div wire:ignore data-proof-root class="shrink-0 text-right">
                        <input type="file" multiple accept="image/jpeg,image/png,image/webp" class="hidden" data-proof-input>

                        <button type="button" data-proof-open class="admin-btn admin-btn-secondary">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span data-proof-label>Add screenshots</span>
                        </button>
                        <p data-proof-status class="mt-1 text-xs text-red-600"></p>

                        {{-- Crop dialog --}}
                        <div data-proof-modal class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/70 p-3 sm:p-6">
                            <div class="flex max-h-full w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white text-left shadow-xl">
                                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
                                    <h3 data-proof-title class="text-sm font-semibold text-gray-900">Crop screenshot</h3>
                                    <button type="button" data-act="cancel" class="text-xs font-medium text-gray-500 hover:text-gray-800">Cancel all</button>
                                </div>

                                <div class="overflow-y-auto p-3 sm:p-4">
                                    <div data-proof-stage class="w-full overflow-hidden rounded-lg bg-gray-900" style="height:min(60vh,520px)"></div>

                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <button type="button" data-ratio="free" class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700">Free</button>
                                        <button type="button" data-ratio="1:1" class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700">1:1</button>
                                        <button type="button" data-ratio="4:5" class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700">4:5</button>
                                        <button type="button" data-ratio="3:4" class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700">3:4</button>

                                        <span class="mx-1 h-4 w-px bg-gray-200"></span>

                                        <button type="button" data-act="rotate-left" class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700">⟲ Rotate</button>
                                        <button type="button" data-act="rotate-right" class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700">Rotate ⟳</button>
                                        <button type="button" data-act="reset" class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700">Reset</button>
                                    </div>
                                    <p class="mt-2 text-[11px] text-gray-400">Drag the box edges to keep only the comments you want. Scroll or pinch to zoom.</p>
                                </div>

                                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 bg-gray-50 px-4 py-3">
                                    <button type="button" data-act="skip-image" class="admin-btn text-gray-500 hover:text-gray-700">Skip this image</button>
                                    <button type="button" data-act="skip-crop" class="admin-btn admin-btn-secondary">Use original</button>
                                    <button type="button" data-act="confirm" class="admin-btn admin-btn-primary">Crop &amp; upload</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Server-side processing indicator (after the browser upload finishes) --}}
                <div wire:loading wire:target="proof_uploads"
                     class="mb-3 flex items-center gap-2 text-sm font-medium text-primary-600">
                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    Saving screenshots…
                </div>

                @if ($errors->has('proof_uploads') || $errors->has('proof_uploads.*'))
                    <p class="admin-error mb-3">{{ $errors->first('proof_uploads.*') ?: $errors->first('proof_uploads') }}</p>
                @endif

                @if ($isEditMode && !empty($existing_proofs))
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5" wire:sort="sortProof">
                        @foreach ($existing_proofs as $i => $proof)
                            <div wire:key="proof-{{ $proof['id'] }}" wire:sort:item="{{ $proof['id'] }}"
                                 class="relative overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                                <img src="{{ $proof['thumb'] }}" alt="Social proof {{ $i + 1 }}"
                                     class="aspect-[3/4] w-full object-contain">

                                <span wire:sort:handle
                                      class="absolute left-1.5 top-1.5 inline-flex cursor-grab items-center gap-1 rounded-md bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white active:cursor-grabbing"
                                      title="Drag to reorder">
                                    ⠿ {{ $i + 1 }}
                                </span>

                                <button type="button" wire:click="deleteProof({{ $proof['id'] }})"
                                        wire:confirm="Delete this screenshot?"
                                        class="absolute right-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-sm leading-none text-white transition hover:bg-red-600"
                                        aria-label="Delete screenshot {{ $i + 1 }}">×</button>
                            </div>
                        @endforeach
                    </div>
                @elseif (!$isEditMode && !empty($new_proofs))
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5" wire:sort="sortProof">
                        @foreach ($new_proofs as $i => $file)
                            @php
                                try { $proofPreview = $file->temporaryUrl(); } catch (\Exception $e) { $proofPreview = null; }
                            @endphp
                            <div wire:key="new-proof-{{ $file->getFilename() }}" wire:sort:item="{{ $i }}"
                                 class="relative overflow-hidden rounded-lg border-2 border-dashed border-primary-300 bg-gray-50">
                                @if ($proofPreview)
                                    <img src="{{ $proofPreview }}" alt="New screenshot {{ $i + 1 }}"
                                         class="aspect-[3/4] w-full object-contain">
                                @else
                                    <div class="flex aspect-[3/4] w-full items-center justify-center">
                                        <span class="text-xs text-gray-400">Preview N/A</span>
                                    </div>
                                @endif

                                <span wire:sort:handle
                                      class="absolute left-1.5 top-1.5 inline-flex cursor-grab items-center gap-1 rounded-md bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white active:cursor-grabbing"
                                      title="Drag to reorder">
                                    ⠿ {{ $i + 1 }}
                                </span>

                                <button type="button" wire:click="removeNewProof({{ $i }})"
                                        class="absolute right-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-sm leading-none text-white transition hover:bg-red-600"
                                        aria-label="Remove screenshot {{ $i + 1 }}">×</button>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-gray-400">These will be saved when you click “Publish product”.</p>
                @else
                    <div class="flex h-28 items-center justify-center rounded-lg border border-dashed border-gray-300">
                        <p class="text-sm text-gray-400">No screenshots yet. Click “Add screenshots” to upload.</p>
                    </div>
                @endif
            </div>

            {{-- Variants --}}
            <div class="admin-card">
                <div class="mb-4">
                    <h2 class="admin-card-title">Variants</h2>
                    <p class="admin-card-sub">Add sizes, colors, or weights. Drag the handle to set display order.</p>
                </div>

                <div class="mb-5 rounded-lg border border-gray-200 bg-gray-50/60 p-4">
                    <details class="mb-4 text-xs text-gray-600">
                        <summary class="cursor-pointer select-none font-medium text-gray-700">How to fill this form</summary>
                        <ul class="mt-2 list-disc space-y-1 pl-5 leading-relaxed">
                            <li><strong>SKU</strong> is optional. Leave it blank and a unique code is created automatically (e.g. <span class="font-mono">P54-500GM</span>). If you type one, it must be unique across <u>all products</u>, using letters, numbers, - _ . only. It is saved in capitals.</li>
                            <li><strong>Attribute + Value</strong> describe the option (Attribute: Weight, Value: 500gm). The same pair cannot be added twice to one product.</li>
                            <li><strong>Price (+/-)</strong> is added to the product price. Use 0 for no change, or a negative number for a discount.</li>
                            <li><strong>Override price</strong> replaces the final price completely. Leave blank to use the product price + adjustment.</li>
                            <li><strong>Stock</strong> must be a whole number (0 or more). Turn the toggle off if this variant is always available.</li>
                        </ul>
                    </details>

                    @if ($errors->hasAny(['v_sku','v_variant_title','v_attr_name','v_attr_value','v_price_adj','v_price_override','v_image_id','v_stock']))
                        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">
                            Please fix the highlighted fields below before saving this variant.
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        <div>
                            <label class="admin-label">SKU <span class="font-normal text-gray-400">· optional</span></label>
                            <input type="text" wire:model.blur="v_sku" placeholder="Auto if blank"
                                   class="admin-input uppercase {{ $errors->has('v_sku') ? 'admin-input-error' : '' }}">
                            @error('v_sku') <p class="admin-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="admin-label">Variant title <span class="font-normal text-gray-400">· optional</span></label>
                            <input type="text" wire:model.blur="v_variant_title" placeholder="e.g. Pro Max Edition"
                                   class="admin-input {{ $errors->has('v_variant_title') ? 'admin-input-error' : '' }}">
                            @error('v_variant_title') <p class="admin-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="admin-label">Attribute <span class="text-red-500">*</span></label>
                            <input type="text" wire:model.blur="v_attr_name" placeholder="e.g. Size"
                                   class="admin-input {{ $errors->has('v_attr_name') ? 'admin-input-error' : '' }}">
                            @error('v_attr_name') <p class="admin-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="admin-label">Value <span class="text-red-500">*</span></label>
                            <input type="text" wire:model.blur="v_attr_value" placeholder="e.g. 100ml"
                                   class="admin-input {{ $errors->has('v_attr_value') ? 'admin-input-error' : '' }}">
                            @error('v_attr_value') <p class="admin-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="admin-label">Price (+/-) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" wire:model.blur="v_price_adj" placeholder="0"
                                   class="admin-input {{ $errors->has('v_price_adj') ? 'admin-input-error' : '' }}">
                            @error('v_price_adj') <p class="admin-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="admin-label">Override price <span class="font-normal text-gray-400">· optional</span></label>
                            <input type="number" step="0.01" min="0" wire:model.blur="v_price_override" placeholder="Absolute ৳"
                                   class="admin-input {{ $errors->has('v_price_override') ? 'admin-input-error' : '' }}">
                            @error('v_price_override') <p class="admin-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <div class="mb-1.5 flex items-center justify-between">
                                <label class="text-xs font-medium text-gray-600">Stock</label>
                                <x-admin.toggle size="sm" :on="$v_track_stock"
                                                wire:click="$toggle('v_track_stock')"
                                                title="Toggle stock tracking for this variant"
                                                label="Track stock for this variant" />
                            </div>
                            <input type="number" min="0" step="1" wire:model.blur="v_stock" placeholder="0" @disabled(!$v_track_stock)
                                   class="admin-input {{ $errors->has('v_stock') ? 'admin-input-error' : '' }}">
                            @error('v_stock') <p class="admin-error">{{ $message }}</p> @enderror
                            @if (!$v_track_stock)
                                <p class="mt-1 text-[11px] text-gray-400">Not tracked — always purchasable</p>
                            @endif
                        </div>
                    </div>

                    {{-- Variant image picker — reuses the product's own gallery (edit mode only) --}}
                    @if ($isEditMode)
                        <div class="mt-4">
                            <label class="admin-label">
                                Variant image <span class="font-normal text-gray-400">· optional, pick from the gallery above</span>
                            </label>
                            @if (!empty($existing_images))
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="$set('v_image_id', '')"
                                            class="flex h-14 w-14 items-center justify-center rounded-lg border-2 text-[10px] font-medium transition
                                                   {{ $v_image_id === '' ? 'border-primary-500 bg-primary-50 text-primary-600' : 'border-gray-200 bg-white text-gray-400' }}">
                                        None
                                    </button>
                                    @foreach ($existing_images as $img)
                                        <button type="button" wire:click="$set('v_image_id', {{ $img['id'] }})"
                                                class="h-14 w-14 overflow-hidden rounded-lg border-2 transition
                                                       {{ (string) $v_image_id === (string) $img['id'] ? 'border-primary-500 ring-2 ring-primary-200' : 'border-gray-200' }}">
                                            <img src="{{ $img['thumb'] ?? $img['url'] }}" class="h-full w-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-gray-400">Upload gallery images above first, then assign one here.</p>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4 flex items-center gap-2">
                        <button type="button" wire:click="addVariant"
                                class="admin-btn flex-1 text-white {{ $editing_variant_ref !== null ? 'bg-primary-600 hover:bg-primary-700' : 'bg-gray-900 hover:bg-gray-800' }}">
                            {{ $editing_variant_ref !== null ? 'Update variant' : 'Add variant' }}
                        </button>
                        @if ($editing_variant_ref !== null)
                            <button type="button" wire:click="cancelVariantEdit"
                                    class="admin-btn text-gray-500 hover:text-gray-700">Cancel</button>
                        @endif
                    </div>
                    @error('v_image_id') <p class="admin-error">{{ $message }}</p> @enderror
                    @if (session()->has('variant_success'))
                        <p class="mt-2 text-xs font-medium text-green-600">{{ session('variant_success') }}</p>
                    @endif
                    @error('pending_variants')
                        <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ $message }}</div>
                    @enderror
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-gray-200 text-left text-xs font-medium text-gray-500">
                                <th class="w-6 py-2"></th>
                                <th class="py-2 pr-3">Image</th>
                                <th class="py-2 pr-3">Title / SKU</th>
                                <th class="py-2 pr-3">Attribute</th>
                                <th class="py-2 pr-3">Value</th>
                                <th class="py-2 pr-3">Price adj.</th>
                                <th class="py-2 pr-3">Final price</th>
                                <th class="py-2 pr-3">Stock</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100" wire:sort="sortVariant">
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
                                    <td class="w-6 py-2.5 pr-2">
                                        <span wire:sort:handle
                                              class="inline-flex cursor-grab text-gray-300 transition hover:text-gray-500 active:cursor-grabbing"
                                              title="Drag to reorder" aria-label="Drag to reorder">
                                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                                <circle cx="7" cy="5" r="1.5"/><circle cx="13" cy="5" r="1.5"/>
                                                <circle cx="7" cy="10" r="1.5"/><circle cx="13" cy="10" r="1.5"/>
                                                <circle cx="7" cy="15" r="1.5"/><circle cx="13" cy="15" r="1.5"/>
                                            </svg>
                                        </span>
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        @if ($thumbUrl)
                                            <img src="{{ $thumbUrl }}" class="h-9 w-9 rounded-lg border border-gray-200 object-cover">
                                        @else
                                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-[10px] text-gray-300">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-sm">
                                        @if ($variantTitle)
                                            <span class="font-medium text-gray-900">{{ $variantTitle }}</span>
                                            <span class="block font-mono text-[11px] text-gray-400">{{ $sku }}</span>
                                        @else
                                            <span class="font-mono text-gray-700">{{ $sku }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-sm text-gray-600">{{ $aName }}</td>
                                    <td class="py-2.5 pr-3 text-sm font-medium text-gray-900">{{ $aVal }}</td>
                                    <td class="whitespace-nowrap py-2.5 pr-3 text-sm {{ $padj >= 0 ? 'text-gray-600' : 'text-green-600' }}">
                                        {{ $padj >= 0 ? '+' : '' }}৳{{ number_format($padj, 0) }}
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 pr-3 text-sm font-semibold text-gray-900">
                                        @if ($override !== null)
                                            ৳{{ number_format($override, 2) }}
                                            <span class="ml-1 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">Override</span>
                                        @elseif ($finalPrice !== null)
                                            ৳{{ number_format($finalPrice, 2) }}
                                        @else
                                            <span class="text-gray-300">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-sm">
                                        @if (!$trackStock)
                                            <span class="text-xs font-medium text-blue-600">Not tracked</span>
                                        @elseif ($stk <= 0)
                                            <span class="font-medium text-red-600">Out</span>
                                        @elseif ($stk <= 5)
                                            <span class="font-medium text-amber-600">{{ $stk }} ⚠</span>
                                        @else
                                            <span class="text-gray-700">{{ $stk }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 text-right">
                                        <button type="button" wire:click="editVariant({{ $isEditMode ? $ref : "'{$ref}'" }})"
                                                class="mr-3 text-xs font-medium text-primary-600 hover:text-primary-700">Edit</button>
                                        <button type="button" wire:click="removeVariant({{ $ref }})"
                                                class="text-xs font-medium text-red-500 hover:text-red-700">Remove</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-6 text-center text-sm text-gray-400">No variants added yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Specifications --}}
            <div class="admin-card">
                <h2 class="admin-card-title mb-4">Specifications</h2>

                @foreach ($pending_attributes as $i => $attr)
                    <div @class([
                            'mb-2 flex items-center justify-between rounded-lg border px-3 py-2',
                            'border-primary-200 bg-primary-50' => $editing_attribute_index === $i,
                            'border-gray-200 bg-gray-50' => $editing_attribute_index !== $i,
                        ])>
                        <span class="text-sm">
                            <strong class="font-medium text-gray-900">{{ $attr['key'] }}:</strong>
                            <span class="text-gray-600">{{ $attr['value'] }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-3">
                            <button type="button" wire:click="editAttribute({{ $i }})"
                                    class="text-xs font-medium text-primary-600 hover:text-primary-700">Edit</button>
                            <button type="button" wire:click="removeAttribute({{ $i }})"
                                    class="text-xs font-medium text-red-500 hover:text-red-700">Remove</button>
                        </span>
                    </div>
                @endforeach

                <div class="mt-3 grid grid-cols-2 gap-3">
                    <input type="text" wire:model="attr_key" placeholder="Key (e.g. Brand)" class="admin-input">
                    <input type="text" wire:model="attr_value" placeholder="Value (e.g. Apple)" class="admin-input">
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <button type="button" wire:click="addAttribute"
                            class="admin-btn-dashed {{ $editing_attribute_index !== false ? '!border-primary-400 !text-primary-600 bg-primary-50' : '' }}">
                        {{ $editing_attribute_index !== false ? 'Update spec' : '+ Add spec' }}
                    </button>
                    @if ($editing_attribute_index !== false)
                        <button type="button" wire:click="cancelAttributeEdit"
                                class="admin-btn text-gray-500 hover:text-gray-700">Cancel</button>
                    @endif
                </div>
            </div>

            {{-- FAQs --}}
            <div class="admin-card">
                <h2 class="admin-card-title">Frequently asked questions</h2>
                <p class="admin-card-sub mb-4">Answer common pre-purchase questions for this product.</p>

                @if (!empty($pending_faqs))
                    <div class="mb-4 space-y-2">
                        @foreach ($pending_faqs as $i => $faq)
                            <div @class([
                                    'flex items-start justify-between gap-3 rounded-lg border px-3 py-2.5',
                                    'border-primary-200 bg-primary-50' => $editing_faq_index === $i,
                                    'border-gray-200 bg-gray-50' => $editing_faq_index !== $i,
                                ])>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-900">{{ $faq['question'] }}</p>
                                    <p class="mt-0.5 text-xs text-gray-500">{{ $faq['answer'] }}</p>
                                    @if (!empty($faq['faq_library_id']))
                                        <span class="mt-1 inline-block rounded bg-primary-50 px-1.5 py-0.5 text-[10px] font-medium text-primary-700">From library</span>
                                    @endif
                                </div>
                                <span class="flex shrink-0 items-center gap-3">
                                    <button type="button" wire:click="editFaq({{ $i }})"
                                            class="text-xs font-medium text-primary-600 hover:text-primary-700">Edit</button>
                                    <button type="button" wire:click="removeFaq({{ $i }})"
                                            class="text-xs font-medium text-red-500 hover:text-red-700">Remove</button>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($faqLibrary->isNotEmpty())
                    <div class="mb-4 flex gap-2">
                        <select wire:model="faq_library_pick" class="admin-input flex-1">
                            <option value="">Import from FAQ library…</option>
                            @foreach ($faqLibrary as $lib)
                                <option value="{{ $lib->id }}">{{ $lib->question }}</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="importFaqFromLibrary"
                                class="admin-btn bg-gray-900 text-white hover:bg-gray-800">
                            Import
                        </button>
                    </div>
                @endif

                <div class="space-y-2">
                    <input type="text" wire:model="faq_question" placeholder="Question"
                           class="admin-input {{ $errors->has('faq_question') ? 'admin-input-error' : '' }}">
                    @error('faq_question') <p class="admin-error">{{ $message }}</p> @enderror
                    <textarea wire:model="faq_answer" rows="2" placeholder="Answer"
                              class="admin-input resize-none {{ $errors->has('faq_answer') ? 'admin-input-error' : '' }}"></textarea>
                    @error('faq_answer') <p class="admin-error">{{ $message }}</p> @enderror
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <button type="button" wire:click="addFaq"
                            class="admin-btn-dashed {{ $editing_faq_index !== false ? '!border-primary-400 !text-primary-600 bg-primary-50' : '' }}">
                        {{ $editing_faq_index !== false ? 'Update FAQ' : '+ Add FAQ' }}
                    </button>
                    @if ($editing_faq_index !== false)
                        <button type="button" wire:click="cancelFaqEdit"
                                class="admin-btn text-gray-500 hover:text-gray-700">Cancel</button>
                    @endif
                </div>
            </div>
        </div>

        {{-- ══ RIGHT COLUMN ═══════════════════════════════════════════════════ --}}
        <div class="space-y-5 xl:col-span-1">

            {{-- Visibility --}}
            <div class="admin-card">
                <h2 class="admin-card-title mb-4">Visibility</h2>
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-gray-700">Active</span>
                        <x-admin.toggle :on="$is_active" wire:click="$toggle('is_active')" label="Active" />
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-gray-700">Featured</span>
                        <x-admin.toggle :on="$is_featured" color="amber" wire:click="$toggle('is_featured')" label="Featured" />
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-sm font-medium text-gray-700">Landing page</span>
                            <p class="truncate text-xs text-gray-400">/lp/{{ $product->slug ?? 'slug' }}</p>
                        </div>
                        <x-admin.toggle :on="$has_landing_page" wire:click="$toggle('has_landing_page')" label="Enable landing page" />
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-sm font-medium text-gray-700">Free shipping</span>
                            <p class="text-xs text-gray-400">Order ships free only if every cart item is eligible</p>
                        </div>
                        <x-admin.toggle :on="$is_free_shipping" color="green" wire:click="$toggle('is_free_shipping')" label="Free shipping" />
                    </div>
                </div>
            </div>

            {{-- Organization --}}
            <div class="admin-card">
                <h2 class="admin-card-title mb-4">Organization</h2>

                <label class="admin-label">Status</label>
                <select wire:model="status" class="admin-input mb-4">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                    <option value="archived">Archived</option>
                </select>

                <label class="admin-label">Category <span class="text-red-500">*</span></label>
                <select wire:model="category_id"
                        class="admin-input {{ $errors->has('category_id') ? 'admin-input-error' : '' }}">
                    <option value="">Select primary category…</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">
                            {{ $category->is_parent ? '' : '— ' }}{{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <p class="admin-error">{{ $message }}</p>
                @else
                    <p class="admin-hint">Required — pick a top-level category or a sub-category.</p>
                @enderror

                <p class="admin-label mt-4">Also show in <span class="font-normal text-gray-400">· optional</span></p>
                <div class="mb-4 max-h-48 divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 p-1">
                    @foreach ($categories as $category)
                        @if ((string) $category->id !== (string) $category_id)
                            <label wire:key="cat-toggle-{{ $category->id }}"
                                   class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 transition hover:bg-gray-50
                                          {{ $category->is_parent ? '' : 'pl-6' }}">
                                <input type="checkbox"
                                       wire:click="toggleSecondaryCategory({{ $category->id }})"
                                       @checked(in_array($category->id, $category_ids, true))
                                       class="shrink-0 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                <span class="break-words text-sm {{ $category->is_parent ? 'font-medium text-gray-800' : 'text-gray-600' }}">
                                    {{ $category->name }}
                                </span>
                            </label>
                        @endif
                    @endforeach
                </div>

                <label class="admin-label">Tags</label>
                @if (!empty($selected_tags))
                    <div class="mb-2 flex flex-wrap gap-1.5">
                        @foreach ($selected_tags as $i => $tag)
                            <span class="inline-flex items-center gap-1 rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700">
                                {{ $tag }}
                                <button type="button" wire:click="removeTag({{ $i }})"
                                        class="text-gray-400 hover:text-gray-700" aria-label="Remove tag {{ $tag }}">×</button>
                            </span>
                        @endforeach
                    </div>
                @endif
                <input type="text" wire:model.live="tag_input" wire:keydown.enter.prevent="addTag"
                       placeholder="Type and press Enter or comma" class="admin-input">
            </div>

            {{-- Stock --}}
            <div class="admin-card">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h2 class="admin-card-title">Stock</h2>
                        @if (!$track_stock)
                            <span class="rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700">Not tracked</span>
                        @elseif ($stock_quantity <= 0)
                            <span class="rounded-md bg-red-50 px-2 py-0.5 text-[11px] font-medium text-red-700">Out of stock</span>
                        @elseif ($stock_quantity <= $low_stock_threshold)
                            <span class="rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700">Low stock</span>
                        @else
                            <span class="rounded-md bg-green-50 px-2 py-0.5 text-[11px] font-medium text-green-700">In stock</span>
                        @endif
                    </div>
                    <x-admin.toggle :on="$track_stock" wire:click="$toggle('track_stock')" label="Track stock" />
                </div>

                @if (!$track_stock)
                    <p class="mb-2 text-xs text-gray-400">Stock tracking is off — this product is always purchasable regardless of quantity.</p>
                @endif

                <div class="space-y-4" @if(!$track_stock) style="display:none" @endif>
                    <div>
                        <label class="admin-label">Current stock quantity</label>
                        <input type="number" wire:model.live="stock_quantity" min="0"
                               class="admin-input {{ $errors->has('stock_quantity') ? 'admin-input-error' : '' }}">
                        @error('stock_quantity') <p class="admin-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="admin-label">
                            Low stock alert threshold
                            <span class="font-normal text-gray-400">· alert when stock ≤ this</span>
                        </label>
                        <input type="number" wire:model.live="low_stock_threshold" min="1" class="admin-input">
                    </div>
                </div>

                @if ($track_stock && $low_stock_threshold > 0 && $stock_quantity >= 0)
                    @php
                        $stockPct = min(100, ($stock_quantity / max($low_stock_threshold * 2, 1)) * 100);
                        $barColor = $stock_quantity <= 0 ? 'bg-red-500' : ($stock_quantity <= $low_stock_threshold ? 'bg-amber-400' : 'bg-green-500');
                    @endphp
                    <div class="mt-4">
                        <div class="h-1.5 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full transition-all duration-500 {{ $barColor }}"
                                 style="width: {{ $stockPct }}%"></div>
                        </div>
                        <p class="mt-1.5 text-xs text-gray-500">{{ $stock_quantity }} units in stock</p>
                    </div>
                @endif
            </div>

            {{-- Flash sale --}}
            <div class="admin-card">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="admin-card-title">Flash sale</h2>
                        <p class="admin-card-sub">Set a timed discount window</p>
                    </div>
                    <x-admin.toggle :on="$is_flash_sale" color="red" wire:click="$toggle('is_flash_sale')" label="Flash sale" />
                </div>

                @if ($is_flash_sale)
                    <div class="mt-4 space-y-3">
                        @if ($flash_starts_at && $flash_ends_at)
                            @php
                                $now = now();
                                $start = \Carbon\Carbon::parse($flash_starts_at);
                                $end   = \Carbon\Carbon::parse($flash_ends_at);
                                $isLive = $now->between($start, $end);
                                $isScheduled = $now->lt($start);
                                $isExpired = $now->gt($end);
                            @endphp
                            <div class="inline-flex items-center gap-2 rounded-md px-2.5 py-1 text-xs font-medium
                                        {{ $isLive ? 'bg-green-50 text-green-700' : '' }}
                                        {{ $isScheduled ? 'bg-blue-50 text-blue-700' : '' }}
                                        {{ $isExpired ? 'bg-red-50 text-red-600' : '' }}">
                                <span class="h-1.5 w-1.5 rounded-full
                                            {{ $isLive ? 'animate-pulse bg-green-500' : '' }}
                                            {{ $isScheduled ? 'bg-blue-400' : '' }}
                                            {{ $isExpired ? 'bg-red-400' : '' }}"></span>
                                {{ $isLive ? 'Live now' : ($isScheduled ? 'Scheduled' : 'Expired') }}
                            </div>
                        @endif

                        <div>
                            <label class="admin-label">Starts at</label>
                            <input type="datetime-local" wire:model="flash_starts_at"
                                   class="admin-input {{ $errors->has('flash_starts_at') ? 'admin-input-error' : '' }}">
                            @error('flash_starts_at') <p class="admin-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="admin-label">Ends at</label>
                            <input type="datetime-local" wire:model="flash_ends_at"
                                   class="admin-input {{ $errors->has('flash_ends_at') ? 'admin-input-error' : '' }}">
                            @error('flash_ends_at') <p class="admin-error">{{ $message }}</p> @enderror
                        </div>

                        @if ($flash_price && $base_price)
                            @php
                                $saving   = $base_price - $flash_price;
                                $flashPct = $base_price > 0 ? round(($saving / $base_price) * 100) : 0;
                            @endphp
                            <div class="flex items-center justify-between rounded-lg border border-red-100 bg-red-50 px-4 py-3">
                                <div>
                                    <p class="text-xs text-red-500">Flash price</p>
                                    <p class="text-base font-semibold text-red-600">৳{{ number_format($flash_price, 2) }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-red-500">You save</p>
                                    <p class="text-sm font-semibold text-red-600">{{ $flashPct }}% · ৳{{ number_format($saving, 2) }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <p class="mt-3 text-xs text-gray-400">Toggle on to schedule a flash sale. Set the flash price under Pricing.</p>
                @endif
            </div>

            {{-- Shipping --}}
            <div class="admin-card">
                <h2 class="admin-card-title">Shipping</h2>
                <p class="admin-card-sub mb-4">Used to auto-fill the parcel weight when booking a courier.</p>
                <label class="admin-label">Weight per unit (grams)</label>
                <input type="number" min="1" max="25000" step="1" wire:model="weight_grams" placeholder="e.g. 300"
                       class="admin-input {{ $errors->has('weight_grams') ? 'admin-input-error' : '' }}">
                @error('weight_grams')
                    <p class="admin-error">{{ $message }}</p>
                @else
                    <p class="admin-hint">Product only, without packaging. Leave blank if unknown.</p>
                @enderror
            </div>

            {{-- SEO --}}
            <div class="admin-card">
                <h2 class="admin-card-title">SEO</h2>
                <p class="admin-card-sub mb-4">Optional — falls back to the product name and description if left blank.</p>
                <div class="space-y-3">
                    <div>
                        <label class="admin-label">Meta title</label>
                        <input type="text" wire:model="meta_title" placeholder="{{ $name ?: 'Defaults to product name' }}"
                               class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">Meta description</label>
                        <textarea wire:model="meta_description" rows="2" placeholder="Defaults to short description (trimmed to 160 chars)"
                                  class="admin-input resize-none"></textarea>
                    </div>
                    <div>
                        <label class="admin-label">Meta keywords</label>
                        <input type="text" wire:model="meta_keywords" placeholder="comma, separated, keywords"
                               class="admin-input">
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Sticky bottom save bar ─────────────────────────────────────────── --}}
    <div class="fixed bottom-0 left-0 right-0 z-30 border-t border-gray-200 bg-white/95 backdrop-blur lg:left-64">
        <div class="flex max-w-full items-center justify-between gap-4 px-4 py-3 lg:px-6">
            <p class="hidden items-center gap-2 text-xs text-gray-400 sm:flex">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Changes are saved only when you click Save.
            </p>

            <div class="ml-auto flex items-center gap-2">
                <a href="{{ route('admin.products') }}" class="admin-btn text-gray-500 hover:text-gray-800">Cancel</a>
                <button type="button" wire:click="save"
                        wire:loading.attr="disabled"
                        wire:target="save"
                        class="admin-btn admin-btn-primary px-5">
                    <span wire:loading.remove wire:target="save">
                        {{ $isEditMode ? 'Save changes' : 'Publish product' }}
                    </span>
                    <span wire:loading wire:target="save" class="flex items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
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

    @script
    <script>
        (() => {
            const MAX = {{ \App\Livewire\Admin\ProductForm::MAX_PROOFS }};
            const ALLOWED = /^image\/(jpeg|png|webp)$/;

            const root = $wire.$el.querySelector('[data-proof-root]');
            if (!root) return;

            const input      = root.querySelector('[data-proof-input]');
            const openBtn    = root.querySelector('[data-proof-open]');
            const label      = root.querySelector('[data-proof-label]');
            const status     = root.querySelector('[data-proof-status]');
            const modal      = root.querySelector('[data-proof-modal]');
            const stage      = modal.querySelector('[data-proof-stage]');
            const title      = modal.querySelector('[data-proof-title]');
            const confirmBtn = modal.querySelector('[data-act="confirm"]');
            const ratioBtns  = modal.querySelectorAll('[data-ratio]');

            let queue = [], results = [], total = 0, index = 0;
            let current = null, cropper = null, objectUrl = null;
            let ratio = NaN;      // remembered across images in one batch
            let busy = false;

            // ── Cropper.js: loaded lazily from cdnjs the first time it is needed ──
            const loadCropper = () => {
                if (window.Cropper) return Promise.resolve();
                if (window.__cropperReady) return window.__cropperReady;

                window.__cropperReady = new Promise((resolve, reject) => {
                    const css = document.createElement('link');
                    css.rel  = 'stylesheet';
                    css.href = 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css';
                    document.head.appendChild(css);

                    const js = document.createElement('script');
                    js.src     = 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js';
                    js.onload  = () => resolve();
                    js.onerror = () => { window.__cropperReady = null; reject(new Error('Cropper failed to load')); };
                    document.head.appendChild(js);
                });

                return window.__cropperReady;
            };

            // ── Small helpers ──
            const setStatus = (msg) => { status.textContent = msg || ''; };

            const setBusy = (state, text) => {
                busy = state;
                openBtn.disabled = state;
                openBtn.classList.toggle('opacity-60', state);
                label.textContent = state ? (text || 'Uploading…') : 'Add screenshots';
            };

            const openModal = () => { modal.classList.remove('hidden'); modal.classList.add('flex'); };
            const closeModal = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); };

            const destroyCropper = () => {
                if (cropper) { cropper.destroy(); cropper = null; }
                if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
                stage.innerHTML = '';
            };

            const parseRatio = (value) => {
                if (value === 'free') return NaN;
                const [a, b] = value.split(':').map(Number);
                return a / b;
            };

            const markRatio = () => {
                ratioBtns.forEach((btn) => {
                    const r  = parseRatio(btn.dataset.ratio);
                    const on = Number.isNaN(ratio) ? Number.isNaN(r) : r === ratio;
                    btn.classList.toggle('!bg-gray-900', on);
                    btn.classList.toggle('!text-white', on);
                    btn.classList.toggle('!border-gray-900', on);
                });
            };

            // ── Flow ──
            const addFiles = (picked) => {
                if (busy || !modal.classList.contains('hidden')) return;
                setStatus('');

                const used  = ($wire.existing_proofs || []).length + ($wire.new_proofs || []).length;
                const slots = MAX - used;

                let files = picked.filter((f) => ALLOWED.test(f.type));
                if (files.length < picked.length) {
                    setStatus('Only JPG, PNG or WebP images are allowed. Other files were skipped.');
                }
                if (slots <= 0) {
                    setStatus('Limit reached (' + MAX + ' screenshots). Delete one to add more.');
                    return;
                }
                if (files.length > slots) {
                    files = files.slice(0, slots);
                    setStatus('Only ' + slots + ' more screenshot(s) fit. Extra files were skipped.');
                }
                if (!files.length) return;

                queue = files.slice();
                results = [];
                total = files.length;
                index = 0;
                showNext();
            };

            const showNext = () => {
                if (!queue.length) return finish();

                current = queue.shift();
                index++;

                title.textContent = 'Crop screenshot ' + index + ' of ' + total;
                confirmBtn.textContent = queue.length ? 'Crop & next' : 'Crop & upload';
                openModal();
                destroyCropper();

                objectUrl = URL.createObjectURL(current);
                const img = new Image();
                img.className = 'block max-w-full';
                img.alt = '';
                stage.appendChild(img);

                img.onload = async () => {
                    try {
                        await loadCropper();
                    } catch (e) {
                        return cropperUnavailable();
                    }
                    cropper = new Cropper(img, {
                        viewMode: 1,
                        autoCropArea: 1,
                        background: false,
                        responsive: true,
                        checkOrientation: true,
                        aspectRatio: ratio,
                        toggleDragModeOnDblclick: false,
                    });
                    markRatio();
                };
                img.src = objectUrl;
            };

            const advance = () => { destroyCropper(); showNext(); };

            const cropperUnavailable = () => {
                setStatus('Cropper could not load, uploading the original images instead.');
                results.push(current, ...queue);
                queue = [];
                finish();
            };

            const finish = () => {
                closeModal();
                destroyCropper();

                const files = results;
                results = [];
                if (!files.length) return;

                setBusy(true, 'Uploading…');
                $wire.uploadMultiple(
                    'proof_uploads',
                    files,
                    () => setBusy(false),
                    () => { setBusy(false); setStatus('Upload failed. Please try again.'); },
                    (event) => {
                        const pct = event?.detail?.progress;
                        if (typeof pct === 'number') setBusy(true, 'Uploading ' + pct + '%');
                    }
                );
            };

            const actions = {
                'rotate-left':  () => cropper?.rotate(-90),
                'rotate-right': () => cropper?.rotate(90),
                'reset':        () => { cropper?.reset(); },
                'skip-image':   () => advance(),
                'skip-crop':    () => { results.push(current); advance(); },
                'cancel':       () => { queue = []; results = []; closeModal(); destroyCropper(); },
                'confirm': () => {
                    if (!cropper) return;
                    const canvas = cropper.getCroppedCanvas({
                        maxWidth: 2000,
                        maxHeight: 6000,
                        fillColor: '#fff',
                        imageSmoothingQuality: 'high',
                    });
                    if (!canvas) { results.push(current); return advance(); }

                    canvas.toBlob((blob) => {
                        if (!blob) {
                            results.push(current);
                        } else {
                            // Safari may ignore WebP and return PNG, so name the file by the real type.
                            const ext = blob.type === 'image/webp' ? 'webp' : (blob.type === 'image/png' ? 'png' : 'jpg');
                            results.push(new File([blob], 'proof-' + Date.now() + '-' + index + '.' + ext, { type: blob.type }));
                        }
                        advance();
                    }, 'image/webp', 0.92);
                },
            };

            openBtn.addEventListener('click', () => { if (!busy) input.click(); });

            input.addEventListener('change', () => {
                const picked = Array.from(input.files || []);
                input.value = '';
                addFiles(picked);
            });

            modal.addEventListener('click', (e) => {
                const ratioEl = e.target.closest('[data-ratio]');
                if (ratioEl) {
                    ratio = parseRatio(ratioEl.dataset.ratio);
                    cropper?.setAspectRatio(ratio);
                    markRatio();
                    return;
                }
                const act = e.target.closest('[data-act]')?.dataset.act;
                if (act && actions[act]) actions[act]();
            });

            markRatio();
        })();
    </script>
    @endscript
</div>
