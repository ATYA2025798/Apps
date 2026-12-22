<?php

return [
    'role' => ['admin' => 'Network admin', 'pharmacy_owner' => 'Pharmacy owner', 'pharmacist' => 'Pharmacist', 'patient' => 'Patient'],
    'currency' => ['ILS' => 'Shekel', 'USD' => 'US dollar'],
    'medicine_form' => ['tablet' => 'Tablets', 'capsule' => 'Capsules', 'syrup' => 'Syrup', 'suspension' => 'Suspension', 'injection' => 'Injection', 'cream' => 'Cream/ointment', 'drops' => 'Drops', 'inhaler' => 'Inhaler', 'suppository' => 'Suppositories', 'sachet' => 'Sachets'],
    'movement_type' => ['receive' => 'Receive', 'dispense' => 'Dispense', 'adjust' => 'Stock adjustment', 'expire' => 'Write-off (expired)', 'transfer_out' => 'Transfer out', 'transfer_in' => 'Transfer in', 'return' => 'Return'],
    'payment_method' => ['cash' => 'Cash', 'app' => 'App/transfer', 'insurance' => 'Insurance'],
    'offer_reason' => ['near_expiry' => 'Near expiry', 'surplus' => 'Surplus'],
    'offer_status' => ['open' => 'Open', 'reserved' => 'Fully reserved', 'closed' => 'Closed'],
    'transfer_status' => ['requested' => 'Requested', 'accepted' => 'Accepted (reserved)', 'rejected' => 'Rejected', 'shipped' => 'Shipped', 'received' => 'Received', 'cancelled' => 'Cancelled'],
    'conflict_kind' => ['insufficient' => 'Insufficient stock', 'expired_batch' => 'Expired batch'],
    'availability' => ['available' => 'Available', 'limited' => 'Limited quantity', 'none' => 'Not available'],
    'expiry_band' => ['expired' => 'Expired', 'd30' => 'Within 30 days', 'd90' => 'Within 90 days', 'ok' => 'OK'],
];
