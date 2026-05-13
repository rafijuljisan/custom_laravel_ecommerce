<div class="relative">
    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Categories</h1>
        <p class="text-sm text-gray-500 mt-1">Manage product categories and subcategories</p>
    </div>

    {{-- Flash Message --}}
    @if (session()->has('success'))
        <div class="mb-5 flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm shadow-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- LEFT COLUMN: Forms --}}
        <div class="xl:col-span-1 space-y-6">

            {{-- Add Category --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-primary-50 border border-primary-100 flex items-center justify-center flex-shrink-0 text-primary-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-800">New Category</h2>
                        <p class="text-xs text-gray-400">Top-level catalog section</p>
                    </div>
                </div>

                <form wire:submit="save" class="px-5 py-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Name</label>
                        <input type="text" wire:model.live="name" placeholder="e.g. Skin Care"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                        @error('name') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Slug URL</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm font-bold">/</span>
                            <input type="text" wire:model="slug"
                                class="w-full pl-7 pr-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white text-gray-600 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                        </div>
                        @error('slug') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Image (Optional)</label>
                        <input type="file" wire:model="image" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                        @if ($image)
                            <img src="{{ $image->temporaryUrl() }}" class="mt-3 h-16 rounded-lg object-cover border border-gray-200">
                        @endif
                        @error('image') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-between px-4 py-3 bg-gray-50/50 border border-gray-200 rounded-xl">
                        <label class="text-sm text-gray-700 font-semibold">Active Status</label>
                        <button type="button" wire:click="$toggle('is_active')"
                            class="relative inline-flex h-5 w-9 flex-shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none cursor-pointer {{ $is_active ? 'bg-primary-600' : 'bg-gray-300' }}">
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 {{ $is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                        </button>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm flex items-center justify-center gap-2">
                        Save Category
                    </button>
                </form>
            </div>

            {{-- Add Subcategory --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-gray-50 border border-gray-200 flex items-center justify-center flex-shrink-0 text-gray-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-800">New Subcategory</h2>
                        <p class="text-xs text-gray-400">Nested under a parent category</p>
                    </div>
                </div>

                <form wire:submit="saveSubcategory" class="px-5 py-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Parent Category</label>
                        <select wire:model="sub_parent_id"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                            <option value="">— Select parent —</option>
                            @foreach ($parentCategories as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                            @endforeach
                        </select>
                        @error('sub_parent_id') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Name</label>
                        <input type="text" wire:model.live="sub_name" placeholder="e.g. Moisturisers"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                        @error('sub_name') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Slug URL</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm font-bold">/</span>
                            <input type="text" wire:model="sub_slug"
                                class="w-full pl-7 pr-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white text-gray-600 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                        </div>
                        @error('sub_slug') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Image (Optional)</label>
                        <input type="file" wire:model="sub_image" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                        @if ($sub_image)
                            <img src="{{ $sub_image->temporaryUrl() }}" class="mt-3 h-16 rounded-lg object-cover border border-gray-200">
                        @endif
                        @error('sub_image') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-between px-4 py-3 bg-gray-50/50 border border-gray-200 rounded-xl">
                        <label class="text-sm text-gray-700 font-semibold">Active Status</label>
                        <button type="button" wire:click="$toggle('sub_is_active')"
                            class="relative inline-flex h-5 w-9 flex-shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none cursor-pointer {{ $sub_is_active ? 'bg-primary-600' : 'bg-gray-300' }}">
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 {{ $sub_is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                        </button>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold rounded-xl transition shadow-sm flex items-center justify-center gap-2">
                        Save Subcategory
                    </button>
                </form>
            </div>

        </div>

        {{-- RIGHT COLUMN: Table --}}
        <div class="xl:col-span-2">
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">

                {{-- Table Header --}}
                <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">All Categories</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ $categories->count() }} top-level {{ Str::plural('category', $categories->count()) }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-white border border-gray-200 rounded-lg text-xs font-semibold text-gray-600 shadow-sm">
                            <span class="w-2 h-2 rounded-full bg-primary-600"></span> Category
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-white border border-gray-200 rounded-lg text-xs font-semibold text-gray-600 shadow-sm">
                            <span class="w-2 h-2 rounded-full bg-gray-400"></span> Subcategory
                        </span>
                    </div>
                </div>

                {{-- Table --}}
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-gray-100 bg-white">
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Slug</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($categories as $category)

                            {{-- Parent Row --}}
                            <tr class="group hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-lg bg-primary-50 flex items-center justify-center flex-shrink-0 border border-primary-100 overflow-hidden">
                                            @if($category->image)
                                                <img src="{{ Storage::url($category->image) }}" class="w-full h-full object-cover">
                                            @else
                                                <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            @endif
                                        </div>
                                        <span class="text-sm font-bold text-gray-900">{{ $category->name }}</span>
                                        @if($category->children->count() > 0)
                                            <span class="text-[10px] font-bold text-gray-500 bg-gray-100 border border-gray-200 px-2 py-0.5 rounded-full uppercase tracking-wide">
                                                {{ $category->children->count() }} sub
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-xs text-gray-500 font-mono bg-gray-50 px-2 py-1 rounded-md border border-gray-100">/{{ $category->slug }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    @if($category->is_active)
                                        <span class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-green-50 border border-green-200 text-green-700">Active</span>
                                    @else
                                        <span class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-red-50 border border-red-200 text-red-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <button wire:click="edit({{ $category->id }})" class="text-xs text-gray-500 hover:text-primary-600 font-bold transition">Edit</button>
                                        <button wire:click="delete({{ $category->id }})" wire:confirm="Delete '{{ $category->name }}' and all its subcategories?" class="text-xs text-red-500 hover:text-red-700 font-bold transition">Delete</button>
                                    </div>
                                </td>
                            </tr>

                            {{-- Child Rows --}}
                            @foreach($category->children as $child)
                                <tr class="group/child bg-white hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-3">
                                        <div class="flex items-center gap-3 pl-11">
                                            <svg class="w-4 h-4 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                            </svg>
                                            <div class="w-7 h-7 rounded-lg bg-gray-50 flex items-center justify-center flex-shrink-0 border border-gray-200">
                                                <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                                </svg>
                                            </div>
                                            <span class="text-sm text-gray-700 font-semibold">{{ $child->name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-3">
                                        <span class="text-xs text-gray-500 font-mono bg-gray-50 px-2 py-1 rounded-md border border-gray-100">/{{ $child->slug }}</span>
                                    </td>
                                    <td class="px-6 py-3">
                                        @if($child->is_active)
                                            <span class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-green-50 border border-green-200 text-green-700">Active</span>
                                        @else
                                            <span class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-red-50 border border-red-200 text-red-600">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-right">
                                        <div class="flex items-center justify-end gap-3 opacity-0 group-hover/child:opacity-100 transition-opacity">
                                            <button wire:click="edit({{ $child->id }})" class="text-xs text-gray-500 hover:text-primary-600 font-bold transition">Edit</button>
                                            <button wire:click="deleteSubcategory({{ $child->id }})" wire:confirm="Delete '{{ $child->name }}'?" class="text-xs text-red-500 hover:text-red-700 font-bold transition">Delete</button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-16 text-center bg-gray-50/50">
                                    <div class="w-14 h-14 bg-white rounded-2xl border border-gray-200 flex items-center justify-center mx-auto mb-4 shadow-sm">
                                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                        </svg>
                                    </div>
                                    <p class="text-sm font-bold text-gray-900">No categories yet</p>
                                    <p class="text-xs text-gray-500 mt-1">Create your first category using the form on the left.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            </div>
        </div>
    </div>

    {{-- Universal Edit Modal --}}
    @if($showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm transition-opacity">
            <div class="bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-md mx-4 overflow-hidden transform transition-all">

                {{-- Modal Header --}}
                <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                    <h3 class="text-lg font-bold text-gray-900">Edit Category</h3>
                    <button wire:click="closeModal" class="text-gray-400 hover:text-gray-600 transition p-1 rounded-lg hover:bg-gray-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <form wire:submit="update" class="px-6 py-6 space-y-5">

                    {{-- Optional Parent Dropdown (Hidden if it was originally a parent category) --}}
                    @if($edit_parent_id !== null)
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Parent Category</label>
                            <select wire:model="edit_parent_id"
                                class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                                <option value="">— Make Top Level Category —</option>
                                @foreach ($editParentCategories as $parent)
                                    <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                                @endforeach
                            </select>
                            @error('edit_parent_id') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Name</label>
                        <input type="text" wire:model.live="edit_name"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                        @error('edit_name') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Slug URL</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm font-bold">/</span>
                            <input type="text" wire:model="edit_slug"
                                class="w-full pl-7 pr-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white text-gray-600 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                        </div>
                        @error('edit_slug') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase tracking-wide">Image</label>
                        <input type="file" wire:model="edit_image" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">

                        <div class="mt-3 flex gap-4">
                            @if ($edit_image)
                                <img src="{{ $edit_image->temporaryUrl() }}" class="h-16 rounded-lg object-cover border border-gray-200">
                            @elseif ($current_image)
                                <img src="{{ Storage::url($current_image) }}" class="h-16 rounded-lg object-cover border border-gray-200">
                            @endif
                        </div>
                        @error('edit_image') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-between px-4 py-3 bg-gray-50/50 border border-gray-200 rounded-xl">
                        <label class="text-sm text-gray-700 font-semibold">Active Status</label>
                        <button type="button" wire:click="$toggle('edit_is_active')"
                            class="relative inline-flex h-5 w-9 flex-shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none cursor-pointer {{ $edit_is_active ? 'bg-primary-600' : 'bg-gray-300' }}">
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 {{ $edit_is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                        </button>
                    </div>

                    <div class="pt-4 flex gap-3">
                        <button type="button" wire:click="closeModal" class="flex-1 py-2.5 px-4 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold rounded-xl transition">
                            Cancel
                        </button>
                        <button type="submit" class="flex-1 py-2.5 px-4 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
