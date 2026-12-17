<?php

return [
    'role' => ['admin' => 'Company admin', 'dispatcher' => 'Dispatcher', 'merchant' => 'Merchant', 'driver' => 'Driver'],
    'order_status' => ['new' => 'New', 'assigned' => 'Assigned', 'picked_up' => 'Picked up', 'on_the_way' => 'On the way', 'delivered' => 'Delivered', 'failed' => 'Failed', 'returned' => 'Returned'],
    'fee_payer' => ['customer' => 'Customer', 'merchant' => 'Merchant'],
    'driver_status' => ['offline' => 'Offline', 'available' => 'Available', 'busy' => 'Busy'],
    'vehicle_type' => ['motorcycle' => 'Motorcycle', 'car' => 'Car', 'bicycle' => 'Bicycle', 'tuktuk' => 'Tuk-tuk'],
    'failure_reason' => ['no_answer' => 'Customer not answering', 'wrong_address' => 'Wrong address', 'refused' => 'Customer refused', 'postponed' => 'Asked to postpone', 'not_enough_cash' => 'Not enough cash', 'other' => 'Other'],
    'driver_settlement_status' => ['open' => 'Open', 'closed' => 'Closed'],
    'merchant_settlement_status' => ['pending' => 'Pending payment', 'paid' => 'Paid'],
];
