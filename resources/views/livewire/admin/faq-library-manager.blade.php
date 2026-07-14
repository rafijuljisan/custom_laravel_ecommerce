<div>
    {{-- ── Header ─────────────────────────────────────────────────────── --}}
    <div class="mb-6 flex items-center justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">FAQ Library</h1>
            <p class="text-sm text-gray-500 mt-1">Reusable questions you can import into any product.</p>
        </div>
        <button wire:click="openCreate"
                class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Add FAQ
        </button>
    </div>

    {{-- Flash --}}
    @if (session()->has('success'))
        <div class="mb-5 flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm font-medium shadow-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            ✓ {{ session('success') }}
        </div>
    @endif

    {{-- Search --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 mb-5">
        <div class="relative">
            <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" wire:model.live.debounce.400ms="search" placeholder="Search questions or answers…"
                   class="w-full pl-10 pr-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
        </div>
    </div>

    {{-- List --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        @forelse ($faqs as $faq)
            <div class="p-5 {{ !$loop->last ? 'border-b border-gray-100' : '' }} flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 mb-1">
                        <p class="text-sm font-bold text-gray-900">{{ $faq->question }}</p>
                        @if ($faq->product_faqs_count > 0)
                            <span class="text-[10px] font-bold uppercase tracking-wide text-primary-600 bg-primary-50 px-1.5 py-0.5 rounded-full shrink-0">
                                Used on {{ $faq->product_faqs_count }} product{{ $faq->product_faqs_count !== 1 ? 's' : '' }}
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-500 leading-relaxed">{{ $faq->answer }}</p>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <button wire:click="openEdit({{ $faq->id }})"
                            class="text-xs font-bold text-primary-600 hover:text-primary-800">Edit</button>
                    <button wire:click="delete({{ $faq->id }})"
                            wire:confirm="Delete this FAQ? Products that already imported it will keep their copy."
                            class="text-xs font-bold text-red-500 hover:text-red-700">Delete</button>
                </div>
            </div>
        @empty
            <div class="p-10 text-center">
                <p class="text-sm text-gray-400 font-medium">No FAQs yet. Click "Add FAQ" to build your library.</p>
            </div>
        @endforelse
    </div>

    @if ($faqs->hasPages())
        <div class="mt-5">
            {{ $faqs->links() }}
        </div>
    @endif

    {{-- ── Modal ──────────────────────────────────────────────────────── --}}
    <div x-show="@js($showModal)" style="display:none" x-cloak
         class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6" @click.stop>
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-base font-bold text-gray-900">{{ $editingId ? 'Edit FAQ' : 'Add FAQ' }}</h2>
                <button wire:click="closeModal" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Question</label>
                    <input type="text" wire:model="question"
                           class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                    @error('question') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Answer</label>
                    <textarea wire:model="answer" rows="5"
                              class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition resize-none"></textarea>
                    @error('answer') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button wire:click="save" wire:loading.attr="disabled" wire:target="save"
                        class="flex-1 px-5 py-2.5 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Save Changes' : 'Add to Library' }}</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
                <button wire:click="closeModal"
                        class="px-5 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-500 text-sm font-semibold rounded-xl transition">
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>
