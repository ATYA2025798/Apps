<?php

return [
    'errors' => [
        'no_exchange_rate' => 'No :currency exchange rate is recorded on or before this date.',
        'documents_not_reviewed' => "The orphan's documents have not been reviewed yet.",
        'orphan_not_sponsorable' => 'A suspended or graduated orphan cannot be sponsored.',
        'share_range' => 'Share percent must be between 1 and 100.',
        'share_exceeds' => 'Total sponsorship shares exceed 100%. Available: :available%.',
        'amount_positive' => 'Amount must be greater than zero.',
        'duplicate_sponsorship' => 'This sponsor already has an open sponsorship for this orphan.',
        'sponsorship_ended' => 'The sponsorship has ended.',
        'invalid_month' => 'Month must be in YYYY-MM format.',
        'month_outside_sponsorship' => 'The month is outside the sponsorship period.',
        'duplicate_payment' => 'A payment for this sponsorship and month already exists.',
        'session_not_found' => 'Delivery session not found.',
        'session_closed' => 'The delivery session is closed.',
        'orphan_not_assigned' => 'This orphan is not assigned to you.',
        'payment_delivered' => 'The family has already received this payment, so it cannot be deleted.',
        'already_delivered' => 'A delivery has already been recorded for this payment.',
        'invalid_image' => 'Invalid image (PNG or JPEG up to 5MB).',
        'video_not_found' => 'Video not found.',
        'video_incomplete' => 'The video upload is not complete yet.',
        'video_in_use' => 'The video is linked to another delivery.',
        'delivery_locked' => 'A reviewed delivery video cannot be changed.',
        'video_unreadable' => 'The video file is corrupt or unplayable; reject the delivery so the agent films it again.',
        'not_reviewable' => 'The delivery is not awaiting review.',
        'rejection_reason_required' => 'A rejection reason is required.',
        'invalid_credentials' => 'Wrong phone number or password.',
        'inactive_account' => 'This account is disabled.',
    ],
    // On a locked screen: never the orphan's name, photo, place or any detail.
    'push' => [
        'video_ready' => ['title' => 'Your sponsorship video is ready', 'body' => 'Open the app to watch it.'],
    ],
];
