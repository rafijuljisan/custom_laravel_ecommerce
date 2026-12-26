@php
    $statusColor = match (\App\Livewire\Admin\Orders::CALL_STATUSES[$csKey]['color']) {
        'green'  => 'bg-green-50 text-green-700 border-green-200',
        'amber'  => 'bg-amber-50 text-amber-700 border-amber-200',
        'red'    => 'bg-red-50 text-red-700 border-red-200',
        'blue'   => 'bg-blue-50 text-blue-700 border-blue-200',
        'sky'    => 'bg-sky-50 text-sky-700 border-sky-200',
        'teal'   => 'bg-teal-50 text-teal-700 border-teal-200',
        'purple' => 'bg-purple-50 text-purple-700 border-purple-200',
        'rose'   => 'bg-rose-50 text-rose-700 border-rose-200',
        default  => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<select wire:key="io-status-{{ $io->id }}-{{ $csKey }}" aria-label="Contact status"
    wire:change="updateIncompleteCallStatus({{ $io->id }}, $event.target.value)"
    class="w-full h-10 px-3 rounded-full border text-xs font-bold cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary-500 {{ $statusColor }}">
    @foreach (collect(\App\Livewire\Admin\Orders::CALL_STATUSES)->groupBy('group', true) as $groupName => $groupItems)
        <optgroup label="{{ $groupName }}">
            @foreach ($groupItems as $key => $info)
                <option value="{{ $key }}" @selected($csKey === $key)>{{ $info['label'] }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
