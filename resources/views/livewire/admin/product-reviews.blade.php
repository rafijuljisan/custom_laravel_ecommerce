<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Product Reviews</h1>
            <p class="text-sm text-gray-500 mt-1 font-medium">Moderate customer reviews before they go public.</p>
        </div>

        {{-- Right Side Actions --}}
        <div class="flex items-center gap-3">
            @if ($pendingCount > 0)
                <span class="px-4 py-2 bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-black uppercase tracking-wider rounded-xl shadow-sm">
                    {{ $pendingCount }} pending
                </span>
            @endif

            <button wire:click="openAddModal" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-xl text-sm font-semibold shadow-sm transition flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Add Trust Review
            </button>
        </div>
    </div>

    {{-- Flash Messages (floating toast, top-right) --}}
    <x-admin.flash-toast />

    {{-- Filters & Bulk Actions row --}}
    <div class="flex flex-col lg:flex-row items-center gap-4 bg-white p-4 rounded-3xl border border-gray-100 shadow-sm">

        {{-- Status Filters --}}
        <div class="flex flex-wrap gap-2 w-full lg:w-auto">
            @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'all' => 'All'] as $val => $label)
                <button wire:click="$set('filterStatus', '{{ $val }}')"
                        class="px-5 py-2.5 text-xs font-bold rounded-xl transition-all duration-200
                               {{ $filterStatus === $val ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-50 border border-gray-200 text-gray-600 hover:bg-primary-50 hover:text-primary-700 hover:border-primary-200' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Bulk Actions --}}
        @if(count($selectedIds) > 0)
            <div class="flex items-center gap-2 w-full lg:w-auto animate-pulse-once">
                <select wire:model="bulkAction" class="py-2.5 pl-4 pr-8 text-sm border border-gray-200 rounded-xl focus:ring-primary-500 focus:border-primary-500 bg-gray-50 font-medium">
                    <option value="">Select Action</option>
                    <option value="approve">Approve & Verify</option>
                    <option value="reject">Unpublish</option>
                    <option value="delete">Delete Permanently</option>
                </select>
                <button wire:click="applyBulkAction" class="px-4 py-2.5 bg-gray-900 hover:bg-black text-white text-xs font-bold rounded-xl transition shadow-sm">
                    Apply to {{ count($selectedIds) }}
                </button>
            </div>
        @endif

        {{-- Search --}}
        <div class="relative w-full lg:ml-auto lg:w-80">
            <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" wire:model.live.debounce.350ms="search"
                   placeholder="Search reviewer or product…"
                   class="w-full pl-10 pr-4 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition font-medium">
        </div>
    </div>

    {{-- Reviews table --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden flex flex-col h-fit">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100">
                        {{-- Bulk Select Header --}}
                        <th class="px-6 py-4 text-left w-10">
                            <input type="checkbox" wire:model.live="selectAll" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        </th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Reviewer</th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Product</th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Rating</th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Review</th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($reviews as $review)
                        <tr class="hover:bg-gray-50 transition-colors align-top group">

                            {{-- Bulk Select Row Checkbox --}}
                            <td class="px-6 py-5">
                                <input type="checkbox" wire:model.live="selectedIds" value="{{ $review->id }}" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            </td>

                            {{-- Reviewer --}}
                            <td class="px-6 py-5">
                                <div class="flex items-center gap-3">
                                    @if($review->avatar)
                                        <img src="{{ asset($review->avatar) }}" class="w-8 h-8 rounded-full object-cover shadow-sm">
                                    @endif
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">{{ $review->reviewer_name }}</p>
                                        @if ($review->reviewer_email)
                                            <p class="text-[11px] text-gray-500 font-medium mt-0.5">{{ $review->reviewer_email }}</p>
                                        @endif
                                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mt-1">{{ $review->created_at->diffForHumans() }}</p>
                                        @if ($review->is_verified_purchase)
                                            <span class="text-[9px] font-black text-primary-700 bg-primary-50 border border-primary-100 px-2 py-0.5 rounded-md mt-1.5 inline-flex items-center gap-1 uppercase tracking-widest shadow-sm">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                Verified
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Product --}}
                            <td class="px-6 py-5">
                                <p class="text-sm font-bold text-gray-700">{{ $review->product->name ?? '—' }}</p>
                            </td>

                            {{-- Rating --}}
                            <td class="px-6 py-5">
                                <div class="flex text-amber-400 text-sm gap-0.5">
                                    @for ($s = 1; $s <= 5; $s++)
                                        @if($s <= $review->rating)
                                            <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                        @else
                                            <svg class="w-4 h-4 text-gray-300 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                        @endif
                                    @endfor
                                </div>
                                <p class="text-[11px] font-bold text-gray-500 mt-1.5">{{ number_format($review->rating, 1) }} / 5.0</p>
                            </td>

                            {{-- Content --}}
                            <td class="px-6 py-5 max-w-xs">
                                @if ($review->title)
                                    <p class="text-sm font-black text-gray-900 mb-1.5">{{ $review->title }}</p>
                                @endif
                                @if ($review->body)
                                    <p class="text-xs font-medium text-gray-600 leading-relaxed line-clamp-3">{{ $review->body }}</p>
                                @else
                                    <span class="text-[11px] text-gray-400 italic font-bold">No body text</span>
                                @endif

                                {{-- Gallery Preview Indicator --}}
                                @if($review->hasMedia('review_gallery'))
                                    <div class="mt-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        {{ $review->getMedia('review_gallery')->count() }} Photos Attached
                                    </div>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="px-6 py-5">
                                @if ($review->is_approved)
                                    <span class="px-3 py-1 text-[10px] font-black uppercase tracking-wider rounded-lg bg-green-50 border border-green-200 text-green-700 shadow-sm">Approved</span>
                                @else
                                    <span class="px-3 py-1 text-[10px] font-black uppercase tracking-wider rounded-lg bg-amber-50 border border-amber-200 text-amber-700 shadow-sm">Pending</span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-5 text-right">
                                <div class="flex items-center justify-end gap-2 opacity-100 lg:opacity-0 lg:group-hover:opacity-100 transition-opacity duration-200">

                                    {{-- Edit Button --}}
                                    <button wire:click="openEditModal({{ $review->id }})"
                                            class="px-3 py-2 text-[11px] uppercase tracking-wider font-bold bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-xl shadow-sm border border-blue-100 transition">
                                        Edit
                                    </button>

                                    @if (!$review->is_approved)
                                        <button wire:click="approve({{ $review->id }})"
                                                class="px-4 py-2 text-[11px] uppercase tracking-wider font-bold bg-primary-600 hover:bg-primary-700 text-white rounded-xl shadow-sm transition">
                                            Approve
                                        </button>
                                    @else
                                        <button wire:click="reject({{ $review->id }})"
                                                class="px-4 py-2 text-[11px] uppercase tracking-wider font-bold bg-gray-100 hover:bg-gray-200 border border-gray-200 text-gray-700 rounded-xl transition">
                                            Unpublish
                                        </button>
                                    @endif

                                    <button wire:click="delete({{ $review->id }})"
                                            wire:confirm="Permanently delete this review?"
                                            class="px-3 py-2 text-xs font-bold text-red-500 hover:text-red-700 hover:bg-red-50 rounded-xl transition">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <div class="w-16 h-16 bg-gray-50 border border-gray-100 rounded-3xl flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                </div>
                                <p class="text-gray-900 font-bold text-base">No reviews found</p>
                                <p class="text-gray-500 text-sm mt-1 font-medium">There are no reviews matching your current filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($reviews->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $reviews->links('livewire.admin.partials.pagination') }}
            </div>
        @endif
    </div>

    {{-- ========================================== --}}
    {{-- ADD FAKE REVIEW MODAL                      --}}
    {{-- ========================================== --}}
    @if($showAddModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-xl" @click.stop>
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50 sticky top-0 z-10">
                    <h3 class="text-lg font-bold text-gray-900">Add Trust Review</h3>
                    <button wire:click="$set('showAddModal', false)" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    {{-- Product Selection --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Select Product *</label>
                        <select wire:model="productId" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">-- Choose a Product --</option>
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                            @endforeach
                        </select>
                        @error('productId') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        {{-- Reviewer Name --}}
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Reviewer Name *</label>
                            <input type="text" wire:model="reviewerName" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            @error('reviewerName') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>

                        {{-- Rating --}}
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Rating *</label>
                            <select wire:model="rating" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="5">5 Stars - Excellent</option>
                                <option value="4">4 Stars - Good</option>
                                <option value="3">3 Stars - Average</option>
                                <option value="2">2 Stars - Poor</option>
                                <option value="1">1 Star - Terrible</option>
                            </select>
                        </div>
                    </div>

                    {{-- Avatar Upload --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Profile Avatar (Optional)</label>
                        <input type="file" wire:model="avatarFile" accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                        @if ($avatarFile)
                            <img src="{{ $avatarFile->temporaryUrl() }}" class="mt-2 w-12 h-12 rounded-full object-cover">
                        @endif
                    </div>

                    {{-- Title & Body --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Review Title</label>
                        <input type="text" wire:model="reviewTitle" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Review Body *</label>
                        <textarea wire:model="reviewBody" rows="4" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                        @error('reviewBody') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    {{-- Verified Badge --}}
                    <div class="flex items-center">
                        <input type="checkbox" wire:model="isVerified" id="is_verified" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <label for="is_verified" class="ml-2 text-sm text-gray-700">Show "Verified Purchase" badge</label>
                    </div>

                    {{-- Gallery Images --}}
                    <div class="border-t border-gray-100 pt-4 mt-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Review Gallery Photos (Max 5)</label>
                        <input type="file" wire:model="galleryImages" multiple accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">

                        @if ($galleryImages)
                            <div class="flex gap-2 mt-3 flex-wrap">
                                @foreach ($galleryImages as $img)
                                    <img src="{{ $img->temporaryUrl() }}" class="w-16 h-16 rounded-lg object-cover border border-gray-200">
                                @endforeach
                            </div>
                        @endif
                        @error('galleryImages.*') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3 sticky bottom-0">
                    <button wire:click="$set('showAddModal', false)" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</button>
                    <button wire:click="saveFakeReview" wire:loading.attr="disabled" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm font-semibold shadow-sm flex items-center gap-2">
                        <span wire:loading.remove wire:target="saveFakeReview">Save Review</span>
                        <span wire:loading wire:target="saveFakeReview">Saving...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================== --}}
    {{-- EDIT REVIEW MODAL                          --}}
    {{-- ========================================== --}}
    @if($showEditModal)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-xl" @click.stop>
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50 sticky top-0 z-10">
                    <h3 class="text-lg font-bold text-gray-900">Edit Review</h3>
                    <button wire:click="$set('showEditModal', false)" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    {{-- Product Selection --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Select Product *</label>
                        <select wire:model="editProductId" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">-- Choose a Product --</option>
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                            @endforeach
                        </select>
                        @error('editProductId') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        {{-- Reviewer Name --}}
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Reviewer Name *</label>
                            <input type="text" wire:model="editReviewerName" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            @error('editReviewerName') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>

                        {{-- Rating --}}
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Rating *</label>
                            <select wire:model="editRating" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="5">5 Stars - Excellent</option>
                                <option value="4">4 Stars - Good</option>
                                <option value="3">3 Stars - Average</option>
                                <option value="2">2 Stars - Poor</option>
                                <option value="1">1 Star - Terrible</option>
                            </select>
                            @error('editRating') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    {{-- Avatar --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Profile Avatar (Optional)</label>

                        @if ($editCurrentAvatar)
                            <div class="flex items-center gap-3 mb-2">
                                <img src="{{ asset($editCurrentAvatar) }}"
                                     class="w-12 h-12 rounded-full object-cover border border-gray-200 {{ $editRemoveAvatar ? 'opacity-30 grayscale' : '' }}">
                                <label class="inline-flex items-center gap-2 text-xs font-semibold text-red-600 cursor-pointer">
                                    <input type="checkbox" wire:model.live="editRemoveAvatar" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                    Remove current avatar
                                </label>
                            </div>
                        @endif

                        <input type="file" wire:model="editAvatarFile" accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                        @if ($editAvatarFile)
                            <img src="{{ $editAvatarFile->temporaryUrl() }}" class="mt-2 w-12 h-12 rounded-full object-cover">
                        @endif
                        @error('editAvatarFile') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    {{-- Title & Body --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Review Title</label>
                        <input type="text" wire:model="editReviewTitle" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('editReviewTitle') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Review Body *</label>
                        <textarea wire:model="editReviewBody" rows="4" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                        @error('editReviewBody') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    {{-- Verified Badge --}}
                    <div class="flex items-center">
                        <input type="checkbox" wire:model="editIsVerified" id="edit_is_verified" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <label for="edit_is_verified" class="ml-2 text-sm text-gray-700">Show "Verified Purchase" badge</label>
                    </div>

                    {{-- Gallery Images --}}
                    <div class="border-t border-gray-100 pt-4 mt-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Review Gallery Photos (Max 5)</label>

                        {{-- Existing photos --}}
                        @if ($editPhotos->isNotEmpty())
                            <div class="flex gap-2 mb-3 flex-wrap">
                                @foreach ($editPhotos as $media)
                                    <div class="relative" wire:key="edit-photo-{{ $media->id }}">
                                        <img src="{{ $media->getUrl() }}" class="w-16 h-16 rounded-lg object-cover border border-gray-200">
                                        <button type="button"
                                                wire:click="removeEditPhoto({{ $media->id }})"
                                                title="Remove photo"
                                                class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-red-500 hover:bg-red-600 text-white text-xs leading-none flex items-center justify-center shadow">
                                            ×
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if (count($editRemoveMediaIds) > 0)
                            <p class="text-[11px] font-semibold text-red-500 mb-2">
                                {{ count($editRemoveMediaIds) }} photo(s) will be removed when you save.
                            </p>
                        @endif

                        {{-- Add new photos --}}
                        <input type="file" wire:model="editGalleryImages" multiple accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">

                        @if ($editGalleryImages)
                            <div class="flex gap-2 mt-3 flex-wrap">
                                @foreach ($editGalleryImages as $img)
                                    <img src="{{ $img->temporaryUrl() }}" class="w-16 h-16 rounded-lg object-cover border border-gray-200">
                                @endforeach
                            </div>
                        @endif
                        @error('editGalleryImages') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        @error('editGalleryImages.*') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-end gap-3 sticky bottom-0">
                    <button wire:click="$set('showEditModal', false)" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</button>
                    <button wire:click="updateReview" wire:loading.attr="disabled" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm flex items-center gap-2">
                        <span wire:loading.remove wire:target="updateReview">Save Changes</span>
                        <span wire:loading wire:target="updateReview">Saving...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
