<?php

return [
    'role' => ['admin' => 'مدير الشبكة', 'pharmacy_owner' => 'صاحب صيدلية', 'pharmacist' => 'صيدلي', 'patient' => 'مريض'],
    'currency' => ['ILS' => 'شيكل', 'USD' => 'دولار أمريكي'],
    'medicine_form' => ['tablet' => 'أقراص', 'capsule' => 'كبسولات', 'syrup' => 'شراب', 'suspension' => 'معلّق', 'injection' => 'حقن', 'cream' => 'كريم/مرهم', 'drops' => 'قطرات', 'inhaler' => 'بخاخ', 'suppository' => 'تحاميل', 'sachet' => 'أكياس'],
    'movement_type' => ['receive' => 'استلام', 'dispense' => 'صرف', 'adjust' => 'تعديل جرد', 'expire' => 'إتلاف (منتهي)', 'transfer_out' => 'تحويل صادر', 'transfer_in' => 'تحويل وارد', 'return' => 'مرتجع'],
    'payment_method' => ['cash' => 'نقدي', 'app' => 'تطبيق/تحويل', 'insurance' => 'تأمين'],
    'offer_reason' => ['near_expiry' => 'قريب الانتهاء', 'surplus' => 'فائض'],
    'offer_status' => ['open' => 'مفتوح', 'reserved' => 'محجوز بالكامل', 'closed' => 'مغلق'],
    'transfer_status' => ['requested' => 'مطلوب', 'accepted' => 'مقبول (محجوز)', 'rejected' => 'مرفوض', 'shipped' => 'تم الشحن', 'received' => 'تم الاستلام', 'cancelled' => 'ملغى'],
    'conflict_kind' => ['insufficient' => 'كمية غير كافية', 'expired_batch' => 'دفعة منتهية'],
    'availability' => ['available' => 'متوفر', 'limited' => 'كمية محدودة', 'none' => 'غير متوفر'],
    'expiry_band' => ['expired' => 'منتهي', 'd30' => 'خلال 30 يوماً', 'd90' => 'خلال 90 يوماً', 'ok' => 'سليم'],
];
