<?php

return [
    'role' => ['owner' => 'Owner', 'cashier' => 'Cashier'],
    'currency' => ['ILS' => 'Shekel', 'USD' => 'US Dollar'],
    'unit' => ['piece' => 'Piece', 'kg' => 'Kilo', 'box' => 'Box'],
    'payment_method' => ['cash' => 'Cash', 'app' => 'App / transfer', 'debt' => 'Credit', 'mixed' => 'Mixed'],
    'ledger_type' => ['debt' => 'Debt', 'payment' => 'Payment', 'adjustment' => 'Adjustment'],
    'stock_reason' => ['sale' => 'Sale', 'purchase' => 'Purchase', 'adjust' => 'Count adjustment', 'damage' => 'Damaged'],
    'limit_override' => ['none' => 'Within limit', 'owner' => 'Owner approved', 'pin' => 'Owner PIN', 'unverified' => 'Unverified override'],
];
