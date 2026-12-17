<?php

return [
    'role' => ['owner' => 'Owner', 'receptionist' => 'Reception', 'technician' => 'Technician'],
    'ticket_status' => [
        'received' => 'Received', 'diagnosing' => 'Diagnosing', 'waiting_approval' => 'Waiting for approval',
        'approved' => 'Approved', 'waiting_parts' => 'Waiting for parts', 'repairing' => 'Repairing',
        'testing' => 'Testing', 'ready' => 'Ready for pickup', 'delivered' => 'Delivered',
        'rejected_by_customer' => 'Price rejected', 'cannot_repair' => 'Cannot repair',
    ],
    'ticket_priority' => ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'],
    'device_type' => ['phone' => 'Phone', 'tablet' => 'Tablet', 'laptop' => 'Laptop', 'other' => 'Other'],
    'check_result' => ['ok' => 'OK', 'damaged' => 'Damaged', 'not_checked' => 'Not checked'],
    'check_item' => [
        'screen' => 'Screen', 'touch' => 'Touch', 'back' => 'Back cover', 'camera' => 'Camera',
        'charging' => 'Charging', 'speaker' => 'Speaker', 'microphone' => 'Microphone', 'buttons' => 'Buttons',
    ],
    'quote_status' => ['sent' => 'Sent', 'approved' => 'Approved', 'rejected' => 'Rejected'],
    'payment_method' => ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'e_wallet' => 'E-wallet'],
    'lock_type' => ['none' => 'No lock', 'pin' => 'PIN', 'password' => 'Password', 'pattern' => 'Pattern'],
    'photo_stage' => ['intake' => 'At intake', 'before' => 'Before repair', 'after' => 'After repair'],
];
