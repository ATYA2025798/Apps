<?php

return [
    'role' => ['admin' => 'Admin', 'reception' => 'Reception', 'trainer' => 'Trainer', 'member' => 'Member'],
    'gender' => ['male' => 'Male', 'female' => 'Female'],
    'section_kind' => ['men' => 'Men', 'women' => 'Women', 'mixed' => 'Mixed'],
    'subscription_status' => ['active' => 'Active', 'frozen' => 'Frozen', 'expired' => 'Expired', 'cancelled' => 'Cancelled'],
    'payment_method' => ['cash' => 'Cash', 'transfer' => 'Bank transfer', 'wallet' => 'E-wallet'],
    'check_in_result' => ['allowed' => 'Allowed', 'denied' => 'Denied'],
    'deny_reason' => [
        'unknown_card' => 'Unknown card',
        'inactive_member' => 'Membership suspended',
        'no_subscription' => 'No subscription',
        'not_started' => 'Subscription not started yet',
        'expired' => 'Subscription expired',
        'frozen' => 'Subscription frozen',
        'cancelled' => 'Subscription cancelled',
        'wrong_section' => "Not the member's section",
        'outside_hours' => 'Outside section hours',
    ],
    'booking_status' => ['booked' => 'Booked', 'cancelled' => 'Cancelled', 'attended' => 'Attended', 'no_show' => 'No-show'],
    'currency' => ['USD' => 'US dollar', 'ILS' => 'Shekel', 'JOD' => 'Jordanian dinar'],
    'weekday' => ['0' => 'Sunday', '1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday', '6' => 'Saturday'],
];
