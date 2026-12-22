<?php

return [
    'errors' => [
        'invalid_credentials' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
        'inactive_account' => 'هذا الحساب غير مفعّل أو لا يملك صلاحية استخدام التطبيق.',
        'quran_not_imported' => 'بيانات المصحف غير مستوردة. شغّل: php artisan halaqat:import-quran',
        'invalid_ayah' => 'الآية :ayah غير موجودة في السورة رقم :surah.',
        'range_reversed' => 'بداية التسميع يجب أن تسبق نهايته في ترتيب المصحف.',
        'invalid_grade' => 'التقدير يجب أن يكون من 1 إلى 5.',
        'future_date' => 'لا يمكن تسجيل تسميع بتاريخ مستقبلي.',
        'uuid_conflict' => 'المعرّف client_uuid مستخدم لسجل آخر.',
        'not_your_student' => 'هذا الطالب ليس في حلقتك.',
        'no_circle' => 'لا توجد حلقة مسندة إليك.',
    ],
    'absence' => [
        'title' => 'غياب :name اليوم',
        'title_past' => 'غياب :name يوم :date',
        'corrected_title' => 'تصحيح حضور :name',
        'corrected_body' => 'سُجّل غياب :name بتاريخ :date بالخطأ، والصحيح: :status.',
        'corrected_status' => ['present' => 'حاضر', 'late' => 'حضر متأخراً', 'excused' => 'غياب بعذر'],
        'body' => 'نود إعلامكم بغياب :name عن :circle بتاريخ :date.',
        'whatsapp' => 'السلام عليكم ورحمة الله، نود إعلامكم بغياب الطالب/ة :name عن :circle بتاريخ :date. نرجو المتابعة، وجزاكم الله خيراً.',
    ],
];
