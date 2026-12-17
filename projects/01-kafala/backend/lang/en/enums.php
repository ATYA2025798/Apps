<?php

return [
    'gender' => ['male' => 'Male', 'female' => 'Female'],
    'parent_status' => ['alive' => 'Alive', 'deceased' => 'Deceased', 'unknown' => 'Unknown'],
    'orphan_status' => ['waiting' => 'Awaiting sponsor', 'sponsored' => 'Sponsored', 'suspended' => 'Suspended', 'graduated' => 'Graduated'],
    'privacy_level' => ['full' => 'Full', 'initials' => 'Initials only', 'hidden_face' => 'Hide face'],
    'currency' => ['USD' => 'US Dollar', 'ILS' => 'Israeli Shekel', 'JOD' => 'Jordanian Dinar'],
    'frequency' => ['monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'yearly' => 'Yearly'],
    'sponsorship_status' => ['active' => 'Active', 'paused' => 'Paused', 'ended' => 'Ended'],
    'payment_method' => ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'money_transfer' => 'Money transfer', 'online' => 'Online payment', 'other' => 'Other'],
    'session_status' => ['open' => 'Open', 'submitted' => 'Submitted', 'reviewed' => 'Reviewed'],
    'delivery_status' => ['pending_upload' => 'Awaiting video', 'uploaded' => 'Awaiting review', 'approved' => 'Approved', 'rejected' => 'Rejected'],
    'video_status' => ['uploading' => 'Uploading', 'processing' => 'Processing', 'ready' => 'Ready', 'failed' => 'Failed'],
    'update_type' => ['academic' => 'Academic', 'health' => 'Health', 'general' => 'General'],
    'document_type' => ['death_certificate' => 'Death certificate', 'birth_certificate' => 'Birth certificate', 'school_certificate' => 'School certificate', 'id_card' => 'ID card', 'other' => 'Other'],
    'contact_method' => ['whatsapp' => 'WhatsApp', 'email' => 'Email', 'phone' => 'Phone call'],
    'role' => ['admin' => 'Administrator', 'officer' => 'Sponsorship officer', 'agent' => 'Field agent', 'sponsor' => 'Sponsor'],
];
