<?php

return [
    'gender' => ['male' => 'ذكر', 'female' => 'أنثى'],
    'parent_status' => ['alive' => 'على قيد الحياة', 'deceased' => 'متوفى', 'unknown' => 'غير معروف'],
    'orphan_status' => ['waiting' => 'بانتظار كفالة', 'sponsored' => 'مكفول', 'suspended' => 'موقوف', 'graduated' => 'متخرج'],
    'privacy_level' => ['full' => 'كامل', 'initials' => 'الأحرف الأولى فقط', 'hidden_face' => 'إخفاء الوجه'],
    'currency' => ['USD' => 'دولار أمريكي', 'ILS' => 'شيكل', 'JOD' => 'دينار أردني'],
    'frequency' => ['monthly' => 'شهري', 'quarterly' => 'ربع سنوي', 'yearly' => 'سنوي'],
    'sponsorship_status' => ['active' => 'نشطة', 'paused' => 'موقوفة مؤقتاً', 'ended' => 'منتهية'],
    'payment_method' => ['cash' => 'نقداً', 'bank_transfer' => 'تحويل بنكي', 'money_transfer' => 'حوالة مالية', 'online' => 'دفع إلكتروني', 'other' => 'أخرى'],
    'session_status' => ['open' => 'مفتوحة', 'submitted' => 'مُرسلة', 'reviewed' => 'تمت مراجعتها'],
    'delivery_status' => ['pending_upload' => 'بانتظار رفع الفيديو', 'uploaded' => 'بانتظار المراجعة', 'approved' => 'معتمد', 'rejected' => 'مرفوض'],
    'video_status' => ['uploading' => 'قيد الرفع', 'processing' => 'قيد المعالجة', 'ready' => 'جاهز', 'failed' => 'فشل'],
    'update_type' => ['academic' => 'دراسي', 'health' => 'صحي', 'general' => 'عام'],
    'document_type' => ['death_certificate' => 'شهادة وفاة', 'birth_certificate' => 'شهادة ميلاد', 'school_certificate' => 'شهادة دراسية', 'id_card' => 'هوية', 'other' => 'أخرى'],
    'contact_method' => ['whatsapp' => 'واتساب', 'email' => 'بريد إلكتروني', 'phone' => 'اتصال هاتفي'],
    'role' => ['admin' => 'مدير الجمعية', 'officer' => 'موظف الكفالات', 'agent' => 'وسيط ميداني', 'sponsor' => 'كافل'],
];
