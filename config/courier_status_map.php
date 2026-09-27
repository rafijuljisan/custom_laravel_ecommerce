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

    'returning' => [
        'return.*(process|transit|initiated)',
        'returning',
    ],

    'returned' => [
        'returned',
        'return.*(complete|delivered)',
    ],

    'on_hold' => [
        'hold',
        'exception',
        'delay(ed)?',
    ],

    // Left empty on purpose — enable only if you want a courier-reported
    // cancellation to auto-cancel the order, e.g. by adding 'cancel'.
    'cancelled' => [],
];
