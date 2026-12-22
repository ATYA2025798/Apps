<?php

return [
    'display_timezone' => 'Asia/Gaza',
    // Public indicator: ≥ this many sellable packs = "available", 1..(n-1) = "limited". Exact numbers are never shown.
    'available_threshold' => 5,
    // Expiry warnings for pharmacies (days before expiry).
    'expiry_warning_days' => [90, 30],
    // Exchange board: only batches expiring at least this many days from today may be offered.
    'exchange_min_days_to_expiry' => 30,
    // Default patient search radius when the app sends coordinates without a radius.
    'default_radius_km' => (int) env('DAWAI_DEFAULT_RADIUS_KM', 10),
    'max_radius_km' => 50,
    // Offline sync: maximum dispenses per batch request.
    'sync_batch_max' => 250,
];
