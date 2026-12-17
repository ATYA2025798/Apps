<?php

return [
    // Reconstruction costs are budgeted in one currency; amounts are integer minor units (cents).
    'currency' => env('IMAR_CURRENCY', 'USD'),

    // Duplicate detection (spec §3): another unit on the same floor + number within this radius (metres).
    'duplicate_radius_m' => (int) env('IMAR_DUPLICATE_RADIUS_M', 15),

    // BOQ item used for "total" damage: rebuild cost per m² of the unit's floor area (spec §3).
    'rebuild_item_code' => 'RB-01',

    // Field photos: limits for one assessment and the resumable chunk protocol.
    'photos' => [
        'max_per_assessment' => 12,
        'max_bytes' => 8 * 1024 * 1024,
        'max_chunk_bytes' => 512 * 1024,
        'disk' => 'local',
    ],

    // Owner portal access code length (digits). Codes are stored hashed only.
    'access_code_digits' => 6,
];
