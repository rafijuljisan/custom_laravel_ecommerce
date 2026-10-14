<?php

return [
    // Internal status => case-insensitive regex fragments matched against the
    // courier's raw status text (Steadfast/RedX/Pathao/Carrybee).
    //
    // 'pending' is intentionally ABSENT from this file. Steadfast reports
    // "pending" to mean "not yet delivered", which is not the same as our
    // internal "not yet booked" pending — mapping it would silently revert
    // booked orders. Order::resolveCourierStatus() also hard-blocks 'pending'
    // even if it were added here by mistake.
    //
    // If a courier's real status text doesn't match a pattern below, that
    // sync simply leaves the order's internal status untouched — it never
    // guesses. Add real strings you observe from each courier's API/webhook
    // here as you confirm them.

    'assigned_for_delivery' => [
        'out[\s_-]*for[\s_-]*delivery',
        'assigned[\s_-]*(to)?[\s_-]*(rider|delivery)?',
        'in[\s_-]*transit',
        'on[\s_-]*the[\s_-]*way',
    ],

    'delivered' => [
        'delivered',
        'success(ful)?',
        'completed',
    ],

    // 'partial' must stay here: resolveCourierStatus() checks 'returning' before
    // 'delivered', so "partial_delivered" resolves to returning (leftover goods come back).
    // 'cancel' = a courier-side cancel on a BOOKED parcel means "going back to merchant".
    // It is only applied if Order::courierTransitionTo() allows it, so a manual
    // cancel is never overwritten.
    'returning' => [
        'return.*(process|transit|initiated)',
        'returning',
        'partial',
        'cancel',
    ],

    'returned' => [
        'returned',
        'return.*(complete|delivered)',
        'return[\s_-]*received',
    ],

    'on_hold' => [
        'hold',
        'exception',
        'delay(ed)?',
    ],

    // Left empty on purpose — enable only if you want a courier-reported
    // cancellation to auto-cancel the order, e.g. by adding 'cancel'.
    'cancelled' => [],

    // Steadfast tracking MESSAGES (the real history; delivery_status stays "pending"
    // until the very end). Checked in this order: returned, returning,
    // assigned_for_delivery, shipped. Patterns are case-insensitive and cannot contain "/".
    'steadfast_tracking' => [
        'returned' => [
            'returned[\s_-]*(back)?[\s_-]*to[\s_-]*(merchant|sender|you)',
            'handed[\s_-]*over[\s_-]*to[\s_-]*(merchant|sender)',
            'return.*(received|delivered)[\s_-]*(by|to)[\s_-]*(merchant|sender)',
        ],
        'returning' => [
            'listed[\s_-]*for[\s_-]*revers',
            'revers(ed|e)[\s_-]*back',
            'partially[\s_-]*cancel',
            'cancelled[\s_-]*by[\s_-]*rider',
            'return.*(initiated|process|transit)',
        ],
        'assigned_for_delivery' => [
            'assigned[\s_-]*to[\s_-]*rider',
        ],
        'shipped' => [
            'sent[\s_-]*to',
            'received[\s_-]*at',
            'dispatch',
        ],
    ],
];
