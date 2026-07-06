<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Anti-Fraud Order Guard Settings
    |--------------------------------------------------------------------------
    */

    // Layer 2: how many orders allowed from a single IP within the window
    'ip_order_limit' => (int) env('ANTIFRAUD_IP_ORDER_LIMIT', 3),
    'ip_order_window_hours' => (int) env('ANTIFRAUD_IP_ORDER_WINDOW_HOURS', 24),

    // Layer 5: duplicate order window (same phone + address)
    'duplicate_window_minutes' => (int) env('ANTIFRAUD_DUPLICATE_WINDOW_MINUTES', 10),

    // Layer 7: submit rate limiting (per IP)
    'rate_limit_attempts'      => (int) env('ANTIFRAUD_RATE_LIMIT_ATTEMPTS', 5),
    'rate_limit_decay_seconds' => (int) env('ANTIFRAUD_RATE_LIMIT_DECAY_SECONDS', 60),

    // Layer 6: honeypot field name (must stay empty for real users)
    'honeypot_field' => 'hp_website',

];
