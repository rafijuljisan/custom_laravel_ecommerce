@php
    /** @var array<string, mixed> $po  Result of Orders::pickupOverview() */
    $poReq = $po['latest']?->requested_at?->copy()->timezone('Asia/Dhaka');
@endphp

@if ($po['state'] === 'idle')
    🚚 No Steadfast parcels are waiting, so no pickup is needed.
    @if ($poReq)
        Last pickup request: {{ $poReq->format('d M, h:i A') }} ({{ $po['latest']->requested_at->diffForHumans() }}).
    @endif
@elseif ($po['state'] === 'requested')
    🚚 Pickup requested {{ $po['requested_today'] ? 'today' : '' }} at {{ $poReq->format('d M, h:i A') }} ({{ $po['latest']->requested_at->diffForHumans() }}).
    {{ $po['waiting'] }} parcel(s) still waiting. Steadfast confirmed the request; it does not report rider assignment.
@else
    ⚠️ {{ $po['waiting'] }} Steadfast parcel(s) waiting and no pickup requested in the last 24 hours.
    @if ($poReq) Last request: {{ $poReq->format('d M, h:i A') }}. @endif
@endif
