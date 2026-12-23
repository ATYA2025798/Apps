<?php

return [
    'errors' => [
        'no_exchange_rate' => 'لا يوجد سعر صرف مسجل لعملة :currency في هذا التاريخ أو قبله.',
        'documents_not_reviewed' => 'لم تتم مراجعة وثائق اليتيم بعد.',
        'orphan_not_sponsorable' => 'لا يمكن كفالة يتيم موقوف أو متخرج.',
        'share_range' => 'نسبة المشاركة يجب أن تكون بين 1 و100.',
        'share_exceeds' => 'مجموع نسب الكفالة يتجاوز 100٪. المتاح: :available٪.',
        'amount_positive' => 'المبلغ يجب أن يكون أكبر من صفر.',
        'duplicate_sponsorship' => 'لهذا الكافل كفالة مفتوحة لنفس اليتيم.',
        'sponsorship_ended' => 'الكفالة منتهية.',
        'invalid_month' => 'صيغة الشهر يجب أن تكون YYYY-MM.',
        'month_outside_sponsorship' => 'الشهر خارج فترة الكفالة.',
        'duplicate_payment' => 'توجد دفعة مسجلة لهذه الكفالة عن نفس الشهر.',
        'session_not_found' => 'جلسة التسليم غير موجودة.',
        'session_closed' => 'جلسة التسليم مغلقة.',
        'orphan_not_assigned' => 'هذا اليتيم غير مسند إليك.',
        'payment_delivered' => 'استلمت الأسرة هذه الدفعة، فلا يمكن حذفها.',
        'already_delivered' => 'تم تسجيل تسليم لهذه الدفعة مسبقاً.',
        'invalid_image' => 'الصورة غير صالحة (PNG أو JPEG حتى 5MB).',
        'video_not_found' => 'الفيديو غير موجود.',
        'video_incomplete' => 'لم يكتمل رفع الفيديو بعد.',
        'video_in_use' => 'الفيديو مرتبط بتسليم آخر.',
        'delivery_locked' => 'لا يمكن تعديل فيديو تسليم تمت مراجعته.',
        'video_unreadable' => 'ملف الفيديو تالف أو غير قابل للتشغيل؛ ارفض التسليم ليعيد الوسيط التصوير.',
        'not_reviewable' => 'التسليم ليس بانتظار المراجعة.',
        'rejection_reason_required' => 'سبب الرفض مطلوب.',
        'invalid_credentials' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
        'inactive_account' => 'الحساب موقوف.',
    ],
    // On a locked screen: never the orphan's name, photo, place or any detail.
    'push' => [
        'video_ready' => ['title' => 'فيديو كفالتك جاهز', 'body' => 'افتح التطبيق لمشاهدته.'],
    ],
];
