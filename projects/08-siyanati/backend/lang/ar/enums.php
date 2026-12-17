<?php

return [
    'role' => ['owner' => 'المالك', 'receptionist' => 'الاستقبال', 'technician' => 'فني'],
    'ticket_status' => [
        'received' => 'تم الاستلام', 'diagnosing' => 'قيد الفحص', 'waiting_approval' => 'بانتظار موافقتك',
        'approved' => 'تمت الموافقة', 'waiting_parts' => 'بانتظار قطع', 'repairing' => 'قيد الإصلاح',
        'testing' => 'قيد الاختبار', 'ready' => 'جاهز للاستلام', 'delivered' => 'تم التسليم',
        'rejected_by_customer' => 'رفض الزبون السعر', 'cannot_repair' => 'تعذر الإصلاح',
    ],
    'ticket_priority' => ['low' => 'منخفضة', 'normal' => 'عادية', 'high' => 'عالية', 'urgent' => 'مستعجلة'],
    'device_type' => ['phone' => 'جوال', 'tablet' => 'تابلت', 'laptop' => 'لابتوب', 'other' => 'أخرى'],
    'check_result' => ['ok' => 'سليم', 'damaged' => 'معطوب', 'not_checked' => 'غير مفحوص'],
    'check_item' => [
        'screen' => 'الشاشة', 'touch' => 'اللمس', 'back' => 'الغطاء الخلفي', 'camera' => 'الكاميرا',
        'charging' => 'الشحن', 'speaker' => 'السماعة', 'microphone' => 'الميكروفون', 'buttons' => 'الأزرار',
    ],
    'quote_status' => ['sent' => 'مرسل للزبون', 'approved' => 'موافق عليه', 'rejected' => 'مرفوض'],
    'payment_method' => ['cash' => 'نقداً', 'bank_transfer' => 'تحويل بنكي', 'e_wallet' => 'محفظة إلكترونية'],
    'lock_type' => ['none' => 'بلا قفل', 'pin' => 'رمز أرقام', 'password' => 'كلمة مرور', 'pattern' => 'نمط'],
    'photo_stage' => ['intake' => 'عند الاستلام', 'before' => 'قبل الإصلاح', 'after' => 'بعد الإصلاح'],
];
