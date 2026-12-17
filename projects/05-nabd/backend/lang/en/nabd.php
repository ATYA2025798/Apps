<?php

return [
    'disclaimer' => 'Nabd is a coordination tool only. Eligibility rules are guidance; the blood bank decides after screening.',
    'unnamed_donor' => 'Donor',
    'otp' => ['sent' => 'We sent a verification code to your phone.'],
    'errors' => [
        'invalid_credentials' => 'Wrong phone number or password.',
        'inactive_account' => 'This account is disabled.',
        'otp_invalid' => 'The code is wrong or expired.',
        'otp_staff' => 'This number belongs to a staff account; sign in with your password.',
        'hospital_not_verified' => 'Cannot create a request: the hospital is not verified yet.',
        'no_hospital' => 'Choose the hospital.',
        'uuid_taken' => 'This id is already used by another request.',
        'request_closed' => 'This request is no longer open.',
        'response_final' => 'The response cannot change after arrival or donation.',
        'response_not_pending' => 'This donor is not waiting to donate.',
        'incompatible' => 'Your blood type is not compatible with this request.',
        'not_eligible' => 'Your waiting period is not over yet. You can donate from :date.',
        'out_of_reach' => 'This request is outside your area.',
        'future_date' => 'The donation date cannot be in the future.',
        'before_request' => 'The donation date cannot be before the request.',
        'profile_required' => 'Complete your profile first.',
        'baseline_locked' => 'The last donation date cannot change once hospitals have confirmed your donations.',
    ],
    'notify' => [
        'new_request' => ['title' => ':type needed — :urgency', 'body' => ':hospital needs :units unit(s). Can you help?'],
        'closed_fulfilled' => ['title' => 'Thank you 🤍', 'body' => 'The request at :hospital is complete; no need to come. Thanks for being ready.'],
        'closed_cancelled' => ['title' => 'Request cancelled', 'body' => ':hospital cancelled the request. No need to come — thank you.'],
        'closed_expired' => ['title' => 'Request ended', 'body' => 'The request at :hospital expired. Thanks for being ready.'],
        'donation_confirmed' => ['title' => 'Donation confirmed', 'body' => ':hospital confirmed your donation. Next eligible date (guidance): :date.'],
    ],
];
