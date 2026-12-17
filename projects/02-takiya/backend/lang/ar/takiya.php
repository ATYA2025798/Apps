<?php

return [
    'donation_from' => 'تبرع عيني من :donor',
    'errors' => [
        'invalid_credentials' => 'رقم الجوال أو كلمة المرور غير صحيحة.',
        'inactive_account' => 'الحساب غير مفعّل أو لا يملك صلاحية استخدام التطبيق.',
        'batch_closed' => 'الدفعة مغلقة ولا يمكن تعديلها.',
        'allocation_exceeds' => 'مجموع الحصص المخصصة (:sum) أكبر من الحصص المطبوخة (:cooked).',
        'unknown_point' => 'نقطة توزيع غير معروفة.',
        'invalid_transition' => 'لا يمكن نقل الدفعة من «:from» إلى «:to».',
        'no_allocations' => 'خصّص الحصص على نقاط التوزيع قبل بدء التوزيع.',
        'point_not_assigned' => 'هذه النقطة غير مخصصة لك.',
        'household_not_found' => 'البطاقة غير معروفة.',
        'household_suspended' => 'الأسرة موقوفة ولا يمكنها الاستلام.',
        'household_other_point' => 'الأسرة مسجّلة في نقطة توزيع أخرى ولا تستلم من هذه النقطة.',
        'batch_not_open' => 'لا توجد دفعة مفتوحة للتوزيع.',
        'point_not_allocated' => 'لم تُخصص حصص من هذه الدفعة لهذه النقطة.',
        'not_a_conflict' => 'هذا الاستلام ليس تعارضاً.',
        'invalid_decision' => 'قرار غير صالح.',
        'quantity_positive' => 'الكمية يجب أن تكون أكبر من صفر.',
        'usage_is_out' => 'الاستخدام في دفعة يكون حركة صادرة.',
        'purchase_is_in' => 'الشراء والتبرع العيني حركة واردة.',
        'insufficient_stock' => 'الكمية المتاحة من «:item» هي :available :unit فقط.',
        'amount_positive' => 'المبلغ يجب أن يكون أكبر من صفر.',
        'in_kind_needs_item' => 'التبرع العيني يحتاج صنفاً وكمية.',
    ],
];
