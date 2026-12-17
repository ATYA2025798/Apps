<?php

return [
    'role' => ['admin' => 'مشرف', 'hospital_staff' => 'موظف مستشفى', 'donor' => 'متبرع'],
    'gender' => ['male' => 'ذكر', 'female' => 'أنثى'],
    'component' => ['whole' => 'دم كامل', 'platelets' => 'صفائح دموية', 'plasma' => 'بلازما'],
    'urgency' => ['critical' => 'حرج', 'urgent' => 'عاجل', 'normal' => 'عادي'],
    'request_status' => ['open' => 'مفتوح', 'fulfilled' => 'مكتمل', 'expired' => 'منتهي الصلاحية', 'cancelled' => 'ملغى'],
    'response_status' => ['accepted' => 'قبل', 'arrived' => 'وصل', 'donated' => 'تبرّع', 'no_show' => 'لم يحضر', 'declined' => 'اعتذر'],
];
