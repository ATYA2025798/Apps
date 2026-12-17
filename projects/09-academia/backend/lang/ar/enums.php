<?php

return [
    'role' => [
        'admin' => 'مدير',
        'registrar' => 'مسجّل',
        'trainer' => 'مدرب',
        'student' => 'طالب',
    ],
    'course_status' => [
        'draft' => 'مسودة',
        'published' => 'منشورة',
    ],
    'group_status' => [
        'open' => 'مفتوحة للتسجيل',
        'running' => 'جارية',
        'finished' => 'منتهية',
    ],
    'session_status' => [
        'scheduled' => 'مجدولة',
        'open' => 'مفتوحة',
        'closed' => 'مغلقة',
        'cancelled' => 'ملغاة',
    ],
    'payment_plan' => [
        'full' => 'دفعة كاملة',
        'installments' => 'أقساط',
    ],
    'enrollment_status' => [
        'pending' => 'قيد الانتظار',
        'active' => 'نشط',
        'completed' => 'مكتمل',
        'dropped' => 'منسحب',
    ],
    'payment_method' => [
        'cash' => 'نقداً',
        'bank_transfer' => 'تحويل بنكي',
        'wallet' => 'محفظة إلكترونية',
        'card' => 'بطاقة',
    ],
    'attendance_status' => [
        'present' => 'حاضر',
        'late' => 'متأخر',
        'absent' => 'غائب',
        'excused' => 'معذور',
    ],
    'attendance_method' => [
        'qr' => 'مسح رمز QR',
        'manual' => 'يدوي',
        'system' => 'تلقائي',
    ],
    'currency' => [
        'ILS' => 'شيكل',
        'USD' => 'دولار',
        'JOD' => 'دينار',
    ],
    'request_status' => [
        'new' => 'جديد',
        'contacted' => 'تم التواصل',
        'enrolled' => 'تم التسجيل',
        'rejected' => 'مرفوض',
    ],
    'installment_state' => [
        'paid' => 'مدفوع',
        'upcoming' => 'قادم',
        'due_soon' => 'مستحق قريباً',
        'overdue' => 'متأخر',
    ],
];
