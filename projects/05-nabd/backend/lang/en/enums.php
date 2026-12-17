<?php

return [
    'role' => ['admin' => 'Admin', 'hospital_staff' => 'Hospital staff', 'donor' => 'Donor'],
    'gender' => ['male' => 'Male', 'female' => 'Female'],
    'component' => ['whole' => 'Whole blood', 'platelets' => 'Platelets', 'plasma' => 'Plasma'],
    'urgency' => ['critical' => 'Critical', 'urgent' => 'Urgent', 'normal' => 'Normal'],
    'request_status' => ['open' => 'Open', 'fulfilled' => 'Fulfilled', 'expired' => 'Expired', 'cancelled' => 'Cancelled'],
    'response_status' => ['accepted' => 'Accepted', 'arrived' => 'Arrived', 'donated' => 'Donated', 'no_show' => 'No-show', 'declined' => 'Declined'],
];
