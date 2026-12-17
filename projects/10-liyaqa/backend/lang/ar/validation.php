<?php

/* Arabic validation messages for the rules used by the API and dashboard. Missing rules fall back to English. */
return [
    'accepted' => 'يجب قبول :attribute.',
    'after_or_equal' => ':attribute يجب أن يكون تاريخاً بعد أو يساوي :date.',
    'array' => ':attribute يجب أن يكون مصفوفة.',
    'before_or_equal' => ':attribute يجب أن يكون تاريخاً قبل أو يساوي :date.',
    'between' => [
        'numeric' => ':attribute يجب أن يكون بين :min و :max.',
        'string' => 'عدد حروف :attribute يجب أن يكون بين :min و :max.',
        'array' => ':attribute يجب أن يحتوي بين :min و :max عناصر.',
    ],
    'boolean' => ':attribute يجب أن يكون صحيحاً أو خطأ.',
    'date' => ':attribute ليس تاريخاً صحيحاً.',
    'date_format' => ':attribute لا يطابق الصيغة :format.',
    'distinct' => ':attribute مكرر.',
    'email' => ':attribute يجب أن يكون بريداً إلكترونياً صحيحاً.',
    'exists' => ':attribute المحدد غير موجود.',
    'image' => ':attribute يجب أن يكون صورة.',
    'in' => ':attribute غير صالح.',
    'integer' => ':attribute يجب أن يكون عدداً صحيحاً.',
    'max' => [
        'numeric' => ':attribute يجب ألا يزيد عن :max.',
        'string' => ':attribute يجب ألا يزيد عن :max حرفاً.',
        'array' => ':attribute يجب ألا يحتوي أكثر من :max عناصر.',
        'file' => ':attribute يجب ألا يزيد عن :max كيلوبايت.',
    ],
    'min' => [
        'numeric' => ':attribute يجب ألا يقل عن :min.',
        'string' => ':attribute يجب ألا يقل عن :min حروف.',
        'array' => ':attribute يجب أن يحتوي :min عنصراً على الأقل.',
    ],
    'numeric' => ':attribute يجب أن يكون رقماً.',
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => ':attribute مطلوب.',
    'required_without' => ':attribute مطلوب إذا لم يتوفر :values.',
    'string' => ':attribute يجب أن يكون نصاً.',
    'unique' => ':attribute مستخدم من قبل.',
    'uuid' => ':attribute يجب أن يكون UUID صحيحاً.',

    'attributes' => [
        'phone' => 'رقم الجوال', 'password' => 'كلمة المرور', 'name' => 'الاسم', 'email' => 'البريد الإلكتروني',
        'class_session_id' => 'الحصة', 'client_uuid' => 'المعرّف', 'from' => 'من', 'to' => 'إلى', 'date' => 'التاريخ',
        'measured_on' => 'تاريخ القياس', 'weight_kg' => 'الوزن', 'body_fat_pct' => 'نسبة الدهون', 'notes' => 'الملاحظات',
        'title' => 'العنوان', 'days' => 'الأيام', 'marks' => 'الحضور', 'items' => 'العناصر', 'updated_since' => 'تاريخ آخر تحديث',
    ],
];
