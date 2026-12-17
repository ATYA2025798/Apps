<?php

return [
    'role' => ['admin' => 'Admin', 'kitchen_manager' => 'Kitchen manager', 'distributor' => 'Distributor', 'donor' => 'Donor'],
    'batch_status' => ['planned' => 'Planned', 'cooking' => 'Cooking', 'distributing' => 'Distributing', 'closed' => 'Closed'],
    'household_status' => ['active' => 'Active', 'suspended' => 'Suspended'],
    'movement_type' => ['in' => 'In', 'out' => 'Out'],
    'movement_source' => ['purchase' => 'Purchase', 'donation' => 'In-kind donation', 'batch_usage' => 'Used in batch', 'adjustment' => 'Stock adjustment'],
    'donation_type' => ['cash' => 'Cash', 'in_kind' => 'In kind'],
    'conflict_status' => ['pending' => 'Pending review', 'approved' => 'Approved', 'voided' => 'Voided'],
    'currency' => ['USD' => 'US dollar', 'ILS' => 'Shekel', 'JOD' => 'Jordanian dinar'],
];
