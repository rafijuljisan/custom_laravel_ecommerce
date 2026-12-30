@php
    $couriers = [
        'carrybee' => [
            'name'   => 'Carrybee',
            'ready'  => $carrybee_client_id && $carrybee_client_secret && $carrybee_client_context,
            'env'    => $carrybee_environment,
            'active' => 'bg-gradient-to-br from-violet-600 to-fuchsia-500 text-white shadow-lg border-transparent',
        ],
        'steadfast' => [
            'name'   => 'Steadfast',
            'ready'  => $steadfast_api_key && $steadfast_secret_key,
            'env'    => null,
            'active' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-lg border-transparent',
        ],
        'pathao' => [
            'name'   => 'Pathao',
            'ready'  => $pathao_client_id && $pathao_client_secret && $pathao_username && $pathao_password,
            'env'    => $pathao_environment,
            'active' => 'bg-gradient-to-br from-rose-600 to-orange-500 text-white shadow-lg border-transparent',
        ],
    ];

    $selectClass = 'w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm focus:outline-none focus:ring-2';
@endphp

<div x-show="activeTab === 'courier'" x-data="{ courier: $persist('carrybee').as('settings-courier') }"
     class="space-y-5" style="display: none;">

    {{-- Sub-tabs --}}
    <div role="tablist" aria-label="Couriers" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        @foreach ($couriers as $key => $courierInfo)
            <button type="button" role="tab"
                    @click="courier = '{{ $key }}'"
                    :aria-selected="courier === '{{ $key }}'"
                    :class="courier === '{{ $key }}' ? '{{ $courierInfo['active'] }}' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                    class="relative flex items-center gap-3 rounded-2xl border p-4 text-left transition">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-black/10 text-base font-black">
                    {{ substr($courierInfo['name'], 0, 1) }}
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-bold">{{ $courierInfo['name'] }}</span>
                    <span class="block text-xs opacity-80">
                        {{ $courierInfo['ready'] ? 'Credentials added' : 'Not set up' }}
                        @if ($courierInfo['env'])
                            · {{ $courierInfo['env'] === 'production' ? 'Live' : 'Sandbox' }}
                        @endif
                    </span>
                </span>
                @if ($errors->has($key . '_*'))
                    <span class="absolute top-2 right-2 h-3 w-3 rounded-full bg-red-500 ring-2 ring-white" title="Has errors"></span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Carrybee --}}
    <section x-show="courier === 'carrybee'" role="tabpanel" class="space-y-5">
        <div class="rounded-2xl border border-violet-100 bg-violet-50/60 p-4 sm:p-5">
            <h3 class="text-sm font-bold text-violet-800">API credentials</h3>
            <p class="text-xs text-gray-500 mt-1 mb-4">
                From the <a href="https://developers.carrybee.com" target="_blank" rel="noopener" class="underline text-violet-700">Carrybee dashboard</a>.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="carrybee_environment" class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Environment</label>
                    <select id="carrybee_environment" wire:model="carrybee_environment" class="{{ $selectClass }} focus:ring-violet-500">
                        <option value="sandbox">Sandbox (testing)</option>
                        <option value="production">Production (live)</option>
                    </select>
                    @error('carrybee_environment') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                </div>
                @foreach ([
                    'carrybee_client_id'      => ['Client ID', 'text'],
                    'carrybee_client_secret'  => ['Client Secret', 'password'],
                    'carrybee_client_context' => ['Client Context', 'text'],
                ] as $model => [$label, $type])
                    @include('livewire.admin.settings.courier-field', ['ring' => 'focus:ring-violet-500'])
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-fuchsia-100 bg-fuchsia-50/60 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-fuchsia-800">Pickup stores</h3>
                <button type="button" wire:click="addCarrybeeStore" class="rounded-lg bg-fuchsia-600 hover:bg-fuchsia-700 px-3 py-2 text-xs font-bold text-white">+ Add Store</button>
            </div>
            <p class="text-xs text-gray-500 mt-1 mb-4">The default store is preselected when booking. Save to apply changes.</p>

            <div class="space-y-3">
                @forelse ($carrybee_stores as $i => $store)
                    <div wire:key="cb-store-{{ $i }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 rounded-xl border border-fuchsia-100 bg-white p-3">
                        <div class="sm:col-span-4">
                            <input type="text" wire:model="carrybee_stores.{{ $i }}.name" placeholder="Store name" aria-label="Store name"
                                   class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                            @error('carrybee_stores.' . $i . '.name') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-4">
                            <input type="text" wire:model="carrybee_stores.{{ $i }}.store_id" placeholder="Store ID" aria-label="Store ID"
                                   class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-fuchsia-500">
                            @error('carrybee_stores.' . $i . '.store_id') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <label class="sm:col-span-2 flex items-center gap-2 text-xs font-bold text-gray-600">
                            <input type="radio" wire:model="carrybee_default_store" value="{{ $i }}" class="h-4 w-4 text-fuchsia-600 focus:ring-fuchsia-500">
                            Default
                        </label>
                        <button type="button" wire:click="removeCarrybeeStore({{ $i }})" class="sm:col-span-2 text-left sm:text-right text-xs font-bold text-red-500 hover:text-red-700">Remove</button>
                    </div>
                @empty
                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-700">No stores yet. Add the Store ID from your Carrybee dashboard.</p>
                @endforelse
            </div>
            @error('carrybee_stores') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
        </div>

        @include('livewire.admin.settings.courier-webhook', [
            'model' => 'carrybee_webhook_secret', 'label' => 'Webhook Secret',
            'path' => '/webhooks/carrybee', 'ring' => 'focus:ring-violet-500',
        ])

        @include('livewire.admin.settings.blank-slip-buttons', ['slipCourier' => 'carrybee'])
    </section>

    {{-- Steadfast --}}
    <section x-show="courier === 'steadfast'" role="tabpanel" class="space-y-5" style="display: none;">
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 sm:p-5">
            <h3 class="text-sm font-bold text-emerald-800">API credentials</h3>
            <p class="text-xs text-gray-500 mt-1 mb-4">
                From the <a href="https://portal.packzy.com" target="_blank" rel="noopener" class="underline text-emerald-700">Steadfast merchant panel</a>.
                The Merchant ID is entered by hand; it is printed on shipping labels.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ([
                    'steadfast_api_key'     => ['Api-Key', 'text'],
                    'steadfast_secret_key'  => ['Secret-Key', 'password'],
                    'steadfast_merchant_id' => ['Merchant ID', 'text'],
                ] as $model => [$label, $type])
                    @include('livewire.admin.settings.courier-field', ['ring' => 'focus:ring-emerald-500'])
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-teal-100 bg-teal-50/60 p-4 sm:p-5">
            <h3 class="text-sm font-bold text-teal-800">Pickup request defaults</h3>
            <p class="text-xs text-gray-500 mt-1 mb-4">
                Add the address in <a href="https://steadfast.com.bd/business/pickup-addresses" target="_blank" rel="noopener" class="underline text-teal-700">Steadfast Pickup Addresses</a> first.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ([
                    'steadfast_pickup_address_id' => ['Pickup Address ID', 'number'],
                    'steadfast_pickup_contact'    => ['Rider Contact Number', 'text'],
                    'steadfast_pickup_address'    => ['Pickup Address', 'text'],
                ] as $model => [$label, $type])
                    @include('livewire.admin.settings.courier-field', ['ring' => 'focus:ring-teal-500'])
                @endforeach

                <div>
                    <label for="steadfast_pickup_police_station_id" class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Pickup Thana</label>
                    @php $stations = $this->steadfastStationOptions; @endphp
                    @if (! empty($stations))
                        <select id="steadfast_pickup_police_station_id" wire:model="steadfast_pickup_police_station_id" class="{{ $selectClass }} focus:ring-teal-500">
                            <option value="">Select thana…</option>
                            @foreach ($stations as $district => $items)
                                <optgroup label="{{ $district }}">
                                    @foreach ($items as $station)
                                        <option value="{{ $station['id'] }}">{{ $station['name'] }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    @else
                        <input id="steadfast_pickup_police_station_id" type="number" min="1" wire:model="steadfast_pickup_police_station_id" placeholder="Thana ID" class="{{ $selectClass }} focus:ring-teal-500">
                        <p class="text-xs text-amber-600 mt-1.5">Thana list not loaded. Save the API keys first, or enter the ID.</p>
                    @endif
                    @error('steadfast_pickup_police_station_id') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        @include('livewire.admin.settings.courier-webhook', [
            'model' => 'steadfast_webhook_token', 'label' => 'Auth Token (Bearer)',
            'path' => '/webhooks/steadfast', 'ring' => 'focus:ring-emerald-500',
        ])

        @include('livewire.admin.settings.blank-slip-buttons', ['slipCourier' => 'steadfast'])
    </section>

    {{-- Pathao --}}
    <section x-show="courier === 'pathao'" role="tabpanel" class="space-y-5" style="display: none;">
        <div class="rounded-2xl border border-rose-100 bg-rose-50/60 p-4 sm:p-5">
            <h3 class="text-sm font-bold text-rose-800">API credentials</h3>
            <p class="text-xs text-gray-500 mt-1 mb-4">Pathao merchant panel → Developer API. Sandbox and live use different credentials.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="pathao_environment" class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Environment</label>
                    <select id="pathao_environment" wire:model="pathao_environment" class="{{ $selectClass }} focus:ring-rose-500">
                        <option value="sandbox">Sandbox (testing)</option>
                        <option value="production">Production (live)</option>
                    </select>
                    @error('pathao_environment') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                </div>
                @foreach ([
                    'pathao_client_id'     => ['Client ID', 'text'],
                    'pathao_client_secret' => ['Client Secret', 'password'],
                    'pathao_username'      => ['Login Email', 'email'],
                    'pathao_password'      => ['Login Password', 'password'],
                ] as $model => [$label, $type])
                    @include('livewire.admin.settings.courier-field', ['ring' => 'focus:ring-rose-500'])
                @endforeach
            </div>
            <button type="button" wire:click="fetchPathaoStores" wire:loading.attr="disabled" wire:target="fetchPathaoStores"
                    class="mt-4 w-full sm:w-auto rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 px-4 py-2.5 text-xs font-bold text-white">
                <span wire:loading.remove wire:target="fetchPathaoStores">Connect &amp; Load Stores</span>
                <span wire:loading wire:target="fetchPathaoStores">Connecting…</span>
            </button>
        </div>

        <div class="rounded-2xl border border-orange-100 bg-orange-50/60 p-4 sm:p-5">
            <label for="pathao_store_id" class="block text-sm font-bold text-orange-800 mb-2">Default pickup store</label>
            @if (! empty($pathao_stores))
                <select id="pathao_store_id" wire:model="pathao_store_id" class="{{ $selectClass }} focus:ring-orange-500">
                    @foreach ($pathao_stores as $store)
                        <option value="{{ $store['store_id'] }}">{{ $store['name'] }} (#{{ $store['store_id'] }})</option>
                    @endforeach
                </select>
            @else
                <p class="text-xs text-gray-500">Click Connect &amp; Load Stores to choose one.</p>
            @endif
            @error('pathao_store_id') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
        </div>

        @include('livewire.admin.settings.courier-webhook', [
            'model' => 'pathao_webhook_secret', 'label' => 'Webhook Secret',
            'path' => '/webhooks/pathao', 'ring' => 'focus:ring-rose-500',
        ])

        @include('livewire.admin.settings.blank-slip-buttons', ['slipCourier' => 'pathao'])
    </section>
</div>
