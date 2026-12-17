<?php

return [
    // Credit limit given to customers a cashier adds from the app (agorot). The owner can change it per customer.
    'default_credit_limit_minor' => (int) env('DUKKANI_DEFAULT_CREDIT_LIMIT', 30000),
    'display_timezone' => 'Asia/Gaza',
];
