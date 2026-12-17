<?php

/** Defaults for the settings table (the admin changes them from the dashboard Settings page). */
return [
    'display_timezone' => 'Asia/Gaza',
    'defaults' => [
        'business_name' => 'مولّد الحيّ (تجريبي)',
        'base_currency' => 'ILS',
        // 1 USD = x ILS, used when a payment is received in the other currency.
        'usd_rate' => '3.65',
        // Official price cap per kWh in base minor units (Gaza energy authority cap: 29 ₪ in Oct 2026).
        'official_cap_per_kwh' => 2900,
        'due_days' => 3,
        'disconnect_balance_threshold' => 30000,
        'disconnect_overdue_days' => 7,
        'reconnect_fee' => 1000,
        // Consumption > factor × average of the last N deltas → anomaly_high.
        'anomaly_factor' => 3,
        'anomaly_window' => 4,
    ],
    // Scale for the demo seeder (1.0 = spec §7 volumes: 400 subscribers × 12 weeks).
    'seed_scale' => (float) env('MUWALLEDI_SEED_SCALE', 1.0),
];
