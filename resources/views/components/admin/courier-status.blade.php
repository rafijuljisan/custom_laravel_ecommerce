@props(['status' => null])

@php
    $key = strtolower(trim((string) $status));

    // [label, tailwind classes]. Codes come from Steadfast's delivery + return status reference.
    $map = [
        'in_review'                               => ['In review',                          'bg-slate-100 text-slate-700'],
        'pending'                                 => ['Pending',                            'bg-amber-50 text-amber-700'],
        'hold'                                    => ['On hold',                            'bg-slate-100 text-slate-700'],
        'delivered_approval_pending'              => ['Delivered · awaiting approval',      'bg-amber-50 text-amber-700'],
        'partial_delivered_approval_pending'      => ['Partial delivered · awaiting approval', 'bg-amber-50 text-amber-700'],
        'cancelled_approval_pending'              => ['Cancelled · awaiting approval',      'bg-amber-50 text-amber-700'],
        'unknown_approval_pending'                => ['Awaiting approval',                  'bg-amber-50 text-amber-700'],
        'delivered'                               => ['Delivered',                          'bg-emerald-50 text-emerald-700'],
        'partial_delivered'                       => ['Partial delivered',                  'bg-teal-50 text-teal-700'],
        'cancelled'                               => ['Cancelled',                          'bg-red-50 text-red-700'],
        'exceptional'                             => ['Exceptional',                        'bg-rose-50 text-rose-700'],
        'unknown'                                 => ['Unknown',                            'bg-gray-100 text-gray-600'],
        'partial_delivered_return_proccessing'    => ['Partial delivered · return processing', 'bg-orange-50 text-orange-700'],
        'partial_delivered_return_processing'     => ['Partial delivered · return processing', 'bg-orange-50 text-orange-700'],
        'partial_delivered_return_rider_assigned' => ['Partial delivered · return rider assigned', 'bg-orange-50 text-orange-700'],
        'partial_delivered_return_received'       => ['Partial delivered · return received', 'bg-orange-50 text-orange-700'],
        'cancelled_return_proccessing'            => ['Cancelled · return processing',      'bg-orange-50 text-orange-700'],
        'cancelled_return_processing'             => ['Cancelled · return processing',      'bg-orange-50 text-orange-700'],
        'cancelled_return_rider_assigned'         => ['Cancelled · return rider assigned',  'bg-orange-50 text-orange-700'],
        'cancelled_return_received'               => ['Cancelled · return received',        'bg-orange-50 text-orange-700'],
    ];

    [$label, $classes] = $map[$key] ?? [
        ucfirst(str_replace('_', ' ', $key)),
        'bg-gray-100 text-gray-600',
    ];
@endphp

@if ($key !== '')
    <span {{ $attributes->class(['inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold leading-tight', $classes]) }}>
        {{ $label }}
    </span>
@endif
