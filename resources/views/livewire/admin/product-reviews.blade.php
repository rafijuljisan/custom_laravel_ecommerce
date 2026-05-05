<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Product Reviews</h1>
            <p class="text-sm text-gray-500 mt-1 font-medium">Moderate customer reviews before they go public.</p>
        </div>
        @if ($pendingCount > 0)
            <span class="px-4 py-2 bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-black uppercase tracking-wider rounded-xl shadow-sm">
                {{ $pendingCount }} pending
            </span>
        @endif
    </div>

    {{-- Flash --}}
    @if (session()->has('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm shadow-sm"
             x-data x-init="setTimeout(() => $el.remove(), 3500)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('success') }}</span>
        </div>
    @endif

    {{-- Filters row --}}
    <div class="flex flex-col sm:flex-row items-center gap-4 bg-white p-4 rounded-3xl border border-gray-100 shadow-sm">
        <div class="flex flex-wrap gap-2 w-full sm:w-auto">
            @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'all' => 'All'] as $val => $label)
                <button wire:click="$set('filterStatus', '{{ $val }}')"
                        class="px-5 py-2.5 text-xs font-bold rounded-xl transition-all duration-200
                               {{ $filterStatus === $val ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-50 border border-gray-200 text-gray-600 hover:bg-primary-50 hover:text-primary-700 hover:border-primary-200' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <div class="relative w-full sm:ml-auto sm:w-80">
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

                            {{-- Reviewer --}}
                            <td class="px-6 py-5">
                                <p class="text-sm font-bold text-gray-900">{{ $review->reviewer_name }}</p>
                                @if ($review->reviewer_email)
                                    <p class="text-[11px] text-gray-500 font-medium mt-1">{{ $review->reviewer_email }}</p>
                                @endif
                                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mt-1.5">{{ $review->created_at->diffForHumans() }}</p>
                                @if ($review->is_verified_purchase)
                                    <span class="text-[9px] font-black text-primary-700 bg-primary-50 border border-primary-100 px-2 py-0.5 rounded-md mt-2 inline-flex items-center gap-1 uppercase tracking-widest shadow-sm">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                        Verified
                                    </span>
                                @endif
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
                            <td colspan="6" class="px-6 py-16 text-center">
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
                {{ $reviews->links() }}
            </div>
        @endif
    </div>
</div>
