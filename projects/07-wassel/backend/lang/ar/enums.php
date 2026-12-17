<?php

return [
    'role' => ['admin' => 'مدير الشركة', 'dispatcher' => 'موزّع', 'merchant' => 'تاجر', 'driver' => 'سائق'],
    'order_status' => ['new' => 'جديد', 'assigned' => 'معيَّن لسائق', 'picked_up' => 'تم الاستلام', 'on_the_way' => 'في الطريق', 'delivered' => 'تم التسليم', 'failed' => 'فشل التسليم', 'returned' => 'مرتجع'],
    'fee_payer' => ['customer' => 'الزبون', 'merchant' => 'المتجر'],
    'driver_status' => ['offline' => 'غير متصل', 'available' => 'متاح', 'busy' => 'مشغول'],
    'vehicle_type' => ['motorcycle' => 'دراجة نارية', 'car' => 'سيارة', 'bicycle' => 'دراجة هوائية', 'tuktuk' => 'توك توك'],
    'failure_reason' => ['no_answer' => 'الزبون لا يرد', 'wrong_address' => 'العنوان غير صحيح', 'refused' => 'الزبون رفض الاستلام', 'postponed' => 'طلب التأجيل', 'not_enough_cash' => 'لا يملك المبلغ', 'other' => 'سبب آخر'],
    'driver_settlement_status' => ['open' => 'مفتوحة', 'closed' => 'مُغلقة'],
    'merchant_settlement_status' => ['pending' => 'بانتظار الدفع', 'paid' => 'مدفوعة'],
];
