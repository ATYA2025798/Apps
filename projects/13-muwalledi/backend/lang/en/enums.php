<?php

return [
    'role' => ['admin' => 'Owner', 'accountant' => 'Accountant', 'collector' => 'Collector', 'subscriber' => 'Subscriber'],
    'currency' => ['ILS' => 'Shekel', 'USD' => 'US dollar'],
    'source_type' => ['diesel' => 'Diesel', 'solar' => 'Solar', 'hybrid' => 'Hybrid'],
    'subscriber_category' => ['residential' => 'Residential', 'commercial' => 'Commercial', 'tent_point' => 'Tent point'],
    'billing_type' => ['metered' => 'Metered (kWh)', 'ampere' => 'Ampere', 'flat' => 'Flat'],
    'subscriber_status' => ['active' => 'Active', 'suspended' => 'Suspended', 'disconnected' => 'Disconnected', 'closed' => 'Closed'],
    'reading_flag' => ['none' => 'Normal', 'anomaly_high' => 'Abnormally high', 'anomaly_zero' => 'Zero consumption', 'rollover' => 'Meter rollover'],
    'reading_source' => ['app' => 'App', 'dashboard' => 'Dashboard'],
    'period_type' => ['weekly' => 'Weekly', 'monthly' => 'Monthly'],
    'period_status' => ['open' => 'Open', 'issued' => 'Issued', 'closed' => 'Closed'],
    'bill_status' => ['unpaid' => 'Unpaid', 'partial' => 'Partially paid', 'paid' => 'Paid'],
    'payment_method' => ['cash' => 'Cash', 'transfer' => 'Bank transfer', 'wallet' => 'E-wallet'],
    'ledger_type' => ['bill' => 'Bill', 'payment' => 'Payment', 'adjustment' => 'Adjustment', 'reconnect_fee' => 'Reconnect fee'],
    'service_order_type' => ['disconnect' => 'Disconnect', 'reconnect' => 'Reconnect'],
    'service_order_status' => ['pending' => 'Pending', 'done' => 'Done', 'cancelled' => 'Cancelled'],
    'expense_category' => ['maintenance' => 'Maintenance', 'salary' => 'Salaries', 'oil' => 'Oil', 'parts' => 'Spare parts', 'other' => 'Other'],
    'announcement_type' => ['planned_outage' => 'Planned outage', 'fault' => 'Fault', 'info' => 'Notice'],
];
