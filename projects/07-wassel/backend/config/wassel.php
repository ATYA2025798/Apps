<?php

return [
    // Business currency (single-currency app; all amounts are integer agorot).
    'currency' => 'ILS',

    // Returned orders: the merchant is charged this percentage of the delivery fee (spec decision 2026-12-17).
    'return_fee_percent' => (int) env('WASSEL_RETURN_FEE_PERCENT', 50),

    // Failed attempts after which an order becomes "returned" automatically (spec §3: 2 attempts).
    'max_attempts' => 2,

    // Driver app sends its location every N seconds while an order is on_the_way (spec §3).
    'location_interval_seconds' => 30,

    // A location older than this is not shown on the live map / tracking page.
    'location_fresh_minutes' => 10,

    // Location points are deleted after N days (privacy).
    'location_retention_days' => 7,

    // Default driver commission (percent of the delivery fee) for new drivers.
    'default_commission_percent' => 40,
];
