<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Marketing Campaigns</h1>
            <p class="text-sm text-gray-500 mt-1">Each campaign splits its spend across the products it advertises.</p>
        </div>
        <div class="flex items-center gap-3">
            @can('finance_marketing.manage_platforms')
                <button type="button" wire:click="startCreatePlatform" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition shadow-sm">Add Platform</button>
            @endcan
            @can('finance_marketing.create')
                <button type="button" wire:click="startCreate" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">New Campaign</button>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Platforms strip --}}
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($platforms as $platform)
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold
                {{ $platform->is_active ? 'bg-primary-50 text-primary-700' : 'bg-gray-100 text-gray-400 line-through' }}">
                {{ $platform->name }}
                @can('finance_marketing.manage_platforms')
                    <button type="button" wire:click="togglePlatform({{ $platform->id }})" class="hover:opacity-70">
                        {{ $platform->is_active ? '×' : '↺' }}
                    </button>
                @endcan
            </span>
        @endforeach
    </div>

    @if ($showPlatformForm)
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex items-end gap-3">
            <div class="flex-1">
                <label class="block text-xs font-bold text-gray-600 mb-1">Platform name</label>
                <input type="text" wire:model="platform_name" placeholder="e.g. Meta"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @error('platform_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <button type="button" wire:click="savePlatform" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Add</button>
            <button type="button" wire:click="$set('showPlatformForm', false)" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
        </div>
    @endif

    {{-- Campaign form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">{{ $editingId ? 'Edit Campaign' : 'New Campaign' }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Campaign name</label>
                    <input type="text" wire:model="name" placeholder="e.g. Zero Body Mist - Sales - Sept"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Platform</label>
                    <select wire:model="marketing_platform_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select platform</option>
                        @foreach ($platforms->where('is_active', true) as $platform)
                            <option value="{{ $platform->id }}">{{ $platform->name }}</option>
                        @endforeach
                    </select>
                    @error('marketing_platform_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Expense category</label>
                    <select wire:model="expense_category_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select category</option>
                        @foreach ($categories as $option)
                            <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    @error('expense_category_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <textarea wire:model="notes" rows="2" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    {{ $editingId ? 'Save Changes' : 'Create Campaign' }}
                </button>
                <button type="button" wire:click="cancel" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    {{-- List --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Campaign</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Platform</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Current allocation</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($campaigns as $c)
                        @php $latest = $c->allocationVersions->first(); @endphp
                        <tr wire:key="campaign-{{ $c->id }}" class="hover:bg-gray-50/60 transition-colors {{ $c->is_active ? '' : 'opacity-60' }}">
                            <td class="px-6 py-3">
                                <p class="text-sm font-bold text-gray-900">{{ $c->name }}</p>
                                <p class="text-[11px] text-gray-400">{{ $c->category?->name }}</p>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ $c->platform?->name }}</td>
                            <td class="px-6 py-3 text-xs text-gray-600">
                                @if ($latest)
                                    @foreach ($latest->allocations as $a)
                                        <p>{{ number_format((float) $a->percentage, 0) }}% {{ \Illuminate\Support\Str::limit($a->product?->name ?? 'Deleted product', 30) }}</p>
                                    @endforeach
                                    <p class="text-[10px] text-gray-400 mt-0.5">since {{ $latest->effective_from->format('M j, Y') }}</p>
                                @else
                                    <span class="text-amber-600 font-semibold">Not set</span>
                                @endif
                            </td>
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $c->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $c->is_active ? 'Active' : 'Paused' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                @can('finance_marketing.allocate')
                                    <button type="button" wire:click="startAllocate({{ $c->id }})" class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Allocation</button>
                                @endcan
                                @can('finance_marketing.create')
                                    <button type="button" wire:click="edit({{ $c->id }})" class="text-xs font-bold text-gray-500 hover:text-gray-700 mr-3">Edit</button>
                                    <button type="button" wire:click="toggleActive({{ $c->id }})" class="text-xs font-bold {{ $c->is_active ? 'text-amber-600 hover:text-amber-800' : 'text-emerald-600 hover:text-emerald-800' }}">
                                        {{ $c->is_active ? 'Pause' : 'Resume' }}
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-400">No campaigns yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Allocation modal --}}
    @if ($allocating)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6">
                <h3 class="text-base font-bold text-gray-900">Product allocation: {{ $allocating->name }}</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Must add up to 100%. This creates a new version — spend before the start date keeps using the old split.</p>

                @error('allocationLines') <div class="mb-3 p-2.5 rounded-xl bg-red-50 text-xs font-semibold text-red-700">{{ $message }}</div> @enderror

                <label class="block text-xs font-bold text-gray-600 mb-1">Starts from</label>
                <input type="date" wire:model="allocation_date" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 mb-4">
                @error('allocation_date') <p class="text-xs text-red-600 mt-1 mb-2">{{ $message }}</p> @enderror

                <div class="space-y-3">
                    @foreach ($allocationLines as $i => $line)
                        <div wire:key="alloc-line-{{ $i }}" class="grid grid-cols-12 gap-3 items-start">
                            <div class="col-span-7">
                                <select wire:model="allocationLines.{{ $i }}.product_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                    <option value="">Select product</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ \Illuminate\Support\Str::limit($product->name, 50) }}</option>
                                    @endforeach
                                </select>
                                @error('allocationLines.' . $i . '.product_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-4">
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" max="100" wire:model.live="allocationLines.{{ $i }}.percentage"
                                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 pr-7">
                                    <span class="absolute right-3 top-2.5 text-xs text-gray-400">%</span>
                                </div>
                                @error('allocationLines.' . $i . '.percentage') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-1 pt-2 text-right">
                                <button type="button" wire:click="removeAllocationLine({{ $i }})" class="text-gray-400 hover:text-red-500 text-lg leading-none">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" wire:click="addAllocationLine" class="mt-3 text-xs font-bold text-primary-600 hover:text-primary-800">+ Add product</button>

                <div class="mt-4 p-3 rounded-xl {{ abs($this->allocationTotal - 100) < 0.05 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} text-sm font-bold text-center">
                    Total: {{ number_format($this->allocationTotal, 2) }}%
                </div>

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelAllocate" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveAllocation" wire:loading.attr="disabled" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Save Allocation</button>
                </div>
            </div>
        </div>
    @endif
</div>
