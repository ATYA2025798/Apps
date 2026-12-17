<?php

/*
 * Shop settings (single shop per installation). Shown on the receipt, the tracking page and WhatsApp messages.
 */
return [
    'shop' => [
        'name' => env('SHOP_NAME', 'صيانتي'),
        'phone' => env('SHOP_PHONE', '0590000000'),
        'address' => env('SHOP_ADDRESS', 'غزة'),
        'hours' => env('SHOP_HOURS', 'السبت–الخميس 9:00–19:00'),
    ],
    'currency' => 'ILS',
    // Default warranty granted on delivery of a repaired device (days, 0 = none) and its wording.
    'warranty' => [
        'days' => (int) env('WARRANTY_DAYS', 30),
        'covers' => env('WARRANTY_COVERS', 'القطع المستبدلة وأجرة إعادة تركيبها'),
    ],
    // Devices "ready" but not collected after this many days appear on the dashboard.
    'ready_uncollected_days' => 7,
    // Default promised turnaround for new tickets (hours).
    'default_due_hours' => 48,
    'receipt_terms' => [
        'الجهاز غير المستلم خلال 60 يوماً من إشعار الجاهزية لا يتحمل المحل مسؤوليته.',
        'المحل غير مسؤول عن البيانات؛ يُنصح بأخذ نسخة احتياطية قبل الصيانة.',
        'الضمان يشمل القطعة المستبدلة فقط ولا يشمل الكسر أو السوائل.',
    ],
];
