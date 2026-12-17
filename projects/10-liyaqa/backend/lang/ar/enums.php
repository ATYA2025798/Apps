<?php

return [
    'role' => ['admin' => 'مدير', 'reception' => 'استقبال', 'trainer' => 'مدرب', 'member' => 'عضو'],
    'gender' => ['male' => 'ذكر', 'female' => 'أنثى'],
    'section_kind' => ['men' => 'رجال', 'women' => 'نساء', 'mixed' => 'مختلط'],
    'subscription_status' => ['active' => 'ساري', 'frozen' => 'مجمّد', 'expired' => 'منتهٍ', 'cancelled' => 'ملغى'],
    'payment_method' => ['cash' => 'نقداً', 'transfer' => 'تحويل بنكي', 'wallet' => 'محفظة إلكترونية'],
    'check_in_result' => ['allowed' => 'مسموح', 'denied' => 'مرفوض'],
    'deny_reason' => [
        'unknown_card' => 'بطاقة غير معروفة',
        'inactive_member' => 'العضوية موقوفة',
        'no_subscription' => 'لا يوجد اشتراك',
        'not_started' => 'الاشتراك لم يبدأ بعد',
        'expired' => 'الاشتراك منتهٍ',
        'frozen' => 'الاشتراك مجمّد',
        'cancelled' => 'الاشتراك ملغى',
        'wrong_section' => 'قسم غير قسم العضو',
        'outside_hours' => 'خارج أوقات القسم',
    ],
    'booking_status' => ['booked' => 'محجوز', 'cancelled' => 'ملغى', 'attended' => 'حضر', 'no_show' => 'لم يحضر'],
    'currency' => ['USD' => 'دولار أمريكي', 'ILS' => 'شيكل', 'JOD' => 'دينار أردني'],
    'weekday' => ['0' => 'الأحد', '1' => 'الإثنين', '2' => 'الثلاثاء', '3' => 'الأربعاء', '4' => 'الخميس', '5' => 'الجمعة', '6' => 'السبت'],
];
