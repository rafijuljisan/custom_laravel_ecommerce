@php
    $problems = collect($missingParcels)->map(fn ($r) => sprintf(
        'Parcel missing from this settlement: CN %s, invoice %s, %s, %s, COD ৳%s',
        $r['consignment_id'] ?: '—',
        $r['invoice'] ?: '—',
        $r['recipient'],
        $r['phone'],
        number_format((float) $r['cod_amount'], 2)
    ));

    $problems = $problems->merge($importIssues)->merge($errors->all());

    if ($formError !== '' && ! ($importIssues && str_contains($formError, 'Skipped:'))) {
        $problems->push($formError);
    }
@endphp

<x-admin.action-alert :problems="$problems->unique()->values()->all()" class="mt-5" />

@if ($showForm)
    @can('finance_settlements.create')
        @foreach ($missingParcels as $parcel)
            @if ((float) $parcel['cod_amount'] == 0 && $parcel['consignment_id'] !== '')
                <div wire:key="non-order-{{ $parcel['consignment_id'] }}" class="mt-2 flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl border border-red-200 bg-white text-xs">
                    <p class="text-gray-800">
                        <span class="font-bold">CN {{ $parcel['consignment_id'] }}</span> has 0 COD. If it is a return parcel and not a sale, ignore it.
                    </p>
                    <button type="button"
                        wire:click="ignoreNonOrderParcel('{{ $parcel['consignment_id'] }}')"
                        wire:confirm="Ignore this parcel as not a customer order?"
                        wire:loading.attr="disabled" wire:target="ignoreNonOrderParcel"
                        class="px-3 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold disabled:opacity-60">
                        Not a customer order
                    </button>
                </div>
            @endif
        @endforeach
    @endcan
@endif
