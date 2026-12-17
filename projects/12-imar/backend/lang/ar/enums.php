<?php

return [
    'role' => ['admin' => 'مدير', 'reviewer' => 'مراجع', 'partner' => 'جهة شريكة', 'engineer' => 'مهندس ميداني'],
    'damage_level' => ['total' => 'كلي', 'severe' => 'بليغ', 'partial' => 'جزئي', 'minor' => 'طفيف', 'none' => 'لا ضرر'],
    'assessment_status' => ['draft' => 'مسودة', 'submitted' => 'بانتظار التدقيق', 'returned' => 'معادة للمهندس', 'approved' => 'معتمدة', 'rejected' => 'مرفوضة'],
    'case_stage' => [
        'surveyed' => 'محصورة', 'verified' => 'مدققة', 'approved' => 'معتمدة', 'funded' => 'ممولة',
        'in_progress' => 'قيد التنفيذ', 'handed_over' => 'مُسلّمة', 'closed' => 'مغلقة',
    ],
    'partner_type' => ['donor' => 'جهة مانحة', 'implementer' => 'جهة منفذة'],
    'building_type' => ['residential' => 'سكني', 'mixed' => 'مختلط (سكني/تجاري)'],
    'boq_unit' => ['m2' => 'م²', 'm3' => 'م³', 'count' => 'عدد', 'lm' => 'م.ط'],
    'duplicate_reason' => ['distance' => 'نفس الطابق والرقم ضمن 15م', 'owner_id' => 'نفس هوية المالك', 'both' => 'المسافة والهوية معاً'],
    'duplicate_status' => ['open' => 'مفتوحة', 'merged' => 'دُمجت', 'dismissed' => 'ليست تكراراً'],
    'appeal_status' => ['open' => 'مفتوح', 'accepted' => 'مقبول', 'rejected' => 'مرفوض'],
    'vulnerability' => [
        'elderly' => 'كبار سن', 'disability' => 'ذوو إعاقة', 'chronic_illness' => 'مرض مزمن', 'female_headed' => 'تعيلها امرأة',
        'children_under5' => 'أطفال دون 5 سنوات', 'pregnant' => 'حامل أو مرضع', 'orphans' => 'أيتام',
    ],
    'damage_element' => [
        'structure' => 'الهيكل الإنشائي', 'walls' => 'الجدران', 'roof' => 'السقف', 'openings' => 'الأبواب والنوافذ',
        'plumbing' => 'التمديدات الصحية', 'electrical' => 'الكهرباء', 'finishes' => 'التشطيبات',
    ],
];
