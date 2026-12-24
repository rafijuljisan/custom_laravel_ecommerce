@php
    $ptStores = $this->pathaoStoreOptions;
    $ptInput  = 'w-full text-xs rounded-lg border border-gray-200 px-2.5 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500';
    $ptLabel  = 'block text-[10px] font-bold text-gray-400 uppercase mb-1';
@endphp

<div wire:key="pathao-form-{{ $order->id }}" class="space-y-3 bg-gray-50 border border-gray-100 rounded-xl p-3.5">
    @if (empty($ptStores))
        <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
            ⚠️ No Pathao store loaded.
            <a href="{{ route('admin.settings') }}" class="underline font-bold">Connect Pathao in Settings → Courier</a>.
        </p>
    @else
        <div>
            <label class="{{ $ptLabel }}">Pickup Store</label>
            <select wire:model.live="pathaoStoreId" class="{{ $ptInput }}">
                @foreach ($ptStores as $store)
                    <option value="{{ $store['store_id'] }}">{{ $store['name'] }}{{ $store['is_default'] ? ' (default)' : '' }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <label class="flex items-center gap-2 text-xs font-bold text-gray-700 cursor-pointer">
        <input type="checkbox" wire:model.live="pathaoManual" class="w-4 h-4 rounded border-gray-300 text-indigo-600">
        Pick city / zone / area manually
    </label>

    @if ($pathaoManual)
        <div class="space-y-2">
            <div>
                <label class="{{ $ptLabel }}">City</label>
                <x-admin.searchable-select model="pathaoCityName"
                    :options="collect($pathaoCities)->pluck('name')->all()"
                    placeholder="Select or search city…" />
            </div>
            <div>
                <label class="{{ $ptLabel }}">Zone</label>
                <x-admin.searchable-select model="pathaoZoneName"
                    :options="collect($pathaoZones)->pluck('name')->all()"
                    :disabled="empty($pathaoZones)"
                    placeholder="Select or search zone…" />
            </div>
            <div>
                <label class="{{ $ptLabel }}">Area (optional)</label>
                <x-admin.searchable-select model="pathaoAreaName"
                    :options="collect($pathaoAreas)->pluck('name')->all()"
                    :disabled="empty($pathaoAreas)"
                    placeholder="Select or search area…" />
            </div>
        </div>
    @else
        <p class="text-[11px] text-gray-400">Pathao detects the location from the delivery address.</p>
    @endif

    <div class="grid grid-cols-2 gap-2">
        <div>
            <label class="{{ $ptLabel }}">Delivery</label>
            <select wire:model.live="pathaoDeliveryType" class="{{ $ptInput }}">
                <option value="48">Normal</option>
                <option value="12">On Demand</option>
            </select>
        </div>
        <div>
            <label class="{{ $ptLabel }}">Item Type</label>
            <select wire:model.live="pathaoItemType" class="{{ $ptInput }}">
                <option value="2">Parcel</option>
                <option value="1">Document</option>
            </select>
        </div>
    </div>

    <div>
        <label class="{{ $ptLabel }}">Weight (grams, 500 to 10,000)</label>
        <input type="number" min="1" max="10000" wire:model.live.debounce.400ms="courierWeightGrams" class="{{ $ptInput }}">
    </div>

    <div>
        <label class="{{ $ptLabel }}">Pathao instruction (empty = courier note)</label>
        <input type="text" maxlength="200" wire:model="pathaoInstruction" class="{{ $ptInput }}">
    </div>

    @if ($pathaoManual)
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="checkPathaoPrice({{ $order->id }})"
                wire:loading.attr="disabled" wire:target="checkPathaoPrice"
                class="px-3 py-2 rounded-lg bg-white border border-indigo-200 text-indigo-700 text-xs font-bold disabled:opacity-60">
                <span wire:loading.remove wire:target="checkPathaoPrice">Check Price</span>
                <span wire:loading wire:target="checkPathaoPrice">Checking…</span>
            </button>
            @if ($pathaoPrice !== null)
                <span class="text-sm font-black text-gray-900">৳{{ number_format($pathaoPrice, 2) }}</span>
            @endif
        </div>
        @if ($pathaoPriceError)
            <p class="text-xs font-bold text-red-500">{{ $pathaoPriceError }}</p>
        @endif
    @endif
</div>
