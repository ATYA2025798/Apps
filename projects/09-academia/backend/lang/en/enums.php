<?php

return [
    'role' => [
        'admin' => 'Admin',
        'registrar' => 'Registrar',
        'trainer' => 'Trainer',
        'student' => 'Student',
    ],
    'course_status' => [
        'draft' => 'Draft',
        'published' => 'Published',
    ],
    'group_status' => [
        'open' => 'Open for enrollment',
        'running' => 'Running',
        'finished' => 'Finished',
    ],
    'session_status' => [
        'scheduled' => 'Scheduled',
        'open' => 'Open',
        'closed' => 'Closed',
        'cancelled' => 'Cancelled',
    ],
    'payment_plan' => [
        'full' => 'Full payment',
        'installments' => 'Installments',
    ],
    'enrollment_status' => [
        'pending' => 'Pending',
        'active' => 'Active',
        'completed' => 'Completed',
        'dropped' => 'Dropped',
    ],
    'payment_method' => [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'wallet' => 'E-wallet',
        'card' => 'Card',
    ],
    'attendance_status' => [
        'present' => 'Present',
        'late' => 'Late',
        'absent' => 'Absent',
        'excused' => 'Excused',
    ],
    'attendance_method' => [
        'qr' => 'QR scan',
        'manual' => 'Manual',
        'system' => 'Automatic',
    ],
    'currency' => [
        'ILS' => 'Shekel',
        'USD' => 'Dollar',
        'JOD' => 'Dinar',
    ],
    'request_status' => [
        'new' => 'New',
        'contacted' => 'Contacted',
        'enrolled' => 'Enrolled',
        'rejected' => 'Rejected',
    ],
    'installment_state' => [
        'paid' => 'Paid',
        'upcoming' => 'Upcoming',
        'due_soon' => 'Due soon',
        'overdue' => 'Overdue',
    ],
];
