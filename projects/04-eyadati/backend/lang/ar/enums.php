<?php

return [
    'role' => ['clinic_admin' => 'مدير العيادة', 'receptionist' => 'الاستقبال', 'doctor' => 'طبيب', 'patient' => 'مريض'],
    'appointment_source' => ['app' => 'التطبيق', 'web' => 'رابط الحجز', 'phone' => 'هاتف', 'walk_in' => 'حضور مباشر'],
    'appointment_status' => ['booked' => 'محجوز', 'checked_in' => 'حضر', 'in_progress' => 'في الكشف', 'done' => 'انتهى', 'no_show' => 'لم يحضر', 'cancelled' => 'ملغى'],
    'ticket_status' => ['waiting' => 'بالانتظار', 'called' => 'منادى', 'serving' => 'في الكشف', 'done' => 'انتهى', 'skipped' => 'تم تخطيه'],
    'ticket_kind' => ['appointment' => 'موعد', 'walk_in' => 'مباشر'],
    'exception_type' => ['day_off' => 'إجازة', 'delay' => 'تأخير', 'custom_hours' => 'ساعات خاصة'],
    'weekday' => ['sat' => 'السبت', 'sun' => 'الأحد', 'mon' => 'الإثنين', 'tue' => 'الثلاثاء', 'wed' => 'الأربعاء', 'thu' => 'الخميس', 'fri' => 'الجمعة'],
];
