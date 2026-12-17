<?php

return [
    'donation_from' => 'In-kind donation from :donor',
    'errors' => [
        'invalid_credentials' => 'Wrong phone number or password.',
        'inactive_account' => 'This account is disabled or cannot use the app.',
        'batch_closed' => 'The batch is closed and cannot be changed.',
        'allocation_exceeds' => 'Allocated portions (:sum) exceed cooked portions (:cooked).',
        'unknown_point' => 'Unknown distribution point.',
        'invalid_transition' => 'Cannot move the batch from ":from" to ":to".',
        'no_allocations' => 'Allocate portions to distribution points before starting distribution.',
        'point_not_assigned' => 'This point is not assigned to you.',
        'household_not_found' => 'Unknown card.',
        'household_suspended' => 'This household is suspended and cannot claim.',
        'household_other_point' => 'This household is registered at another distribution point.',
        'batch_not_open' => 'No batch is open for distribution.',
        'point_not_allocated' => 'This batch has no portions allocated to this point.',
        'not_a_conflict' => 'This claim is not a conflict.',
        'invalid_decision' => 'Invalid decision.',
        'quantity_positive' => 'Quantity must be greater than zero.',
        'usage_is_out' => 'Batch usage must be an outgoing movement.',
        'purchase_is_in' => 'Purchases and in-kind donations are incoming movements.',
        'insufficient_stock' => 'Only :available :unit of ":item" is available.',
        'amount_positive' => 'Amount must be greater than zero.',
        'in_kind_needs_item' => 'An in-kind donation needs an item and a quantity.',
    ],
];
