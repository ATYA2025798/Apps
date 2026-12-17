<?php

return [
    // Rotating attendance QR (spec §3). The screen refreshes every `qr_rotate_seconds`;
    // a payload stays valid for `qr_ttl_seconds` (rotation + grace for slow networks).
    'qr_rotate_seconds' => (int) env('ACADEMIA_QR_ROTATE', 30),
    'qr_ttl_seconds' => (int) env('ACADEMIA_QR_TTL', 45),
    // HMAC key for QR payloads; defaults to a key derived from APP_KEY.
    'qr_secret' => env('ACADEMIA_QR_SECRET'),

    // A QR scan later than this many minutes after the session start counts as "late".
    'late_after_minutes' => (int) env('ACADEMIA_LATE_AFTER', 15),

    // Installment reminders: "due within N days".
    'reminder_days' => 3,

    // Certificate serials: ACA-2026-000123
    'serial_prefix' => 'ACA',

    // Base currency ILS. Rates used to snapshot fx_rate_to_ils when an installment is paid
    // (edit to the day's rate; the snapshot keeps history stable).
    'fx_to_ils' => [
        'ILS' => 1.0,
        'USD' => (float) env('ACADEMIA_FX_USD', 3.65),
        'JOD' => (float) env('ACADEMIA_FX_JOD', 5.15),
    ],

    'academy_name' => env('ACADEMIA_NAME', 'أكاديمية التدريب'),
];
