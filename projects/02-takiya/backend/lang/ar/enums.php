<?php

return [
    'role' => ['admin' => 'مدير', 'kitchen_manager' => 'مدير المطبخ', 'distributor' => 'موزّع', 'donor' => 'مانح'],
    'batch_status' => ['planned' => 'مخطط لها', 'cooking' => 'قيد الطبخ', 'distributing' => 'قيد التوزيع', 'closed' => 'مغلقة'],
    'household_status' => ['active' => 'نشطة', 'suspended' => 'موقوفة'],
    'movement_type' => ['in' => 'وارد', 'out' => 'صادر'],
    'movement_source' => ['purchase' => 'شراء', 'donation' => 'تبرع عيني', 'batch_usage' => 'استخدام في دفعة', 'adjustment' => 'تسوية جرد'],
    'donation_type' => ['cash' => 'نقدي', 'in_kind' => 'عيني'],
    'conflict_status' => ['pending' => 'بانتظار المراجعة', 'approved' => 'معتمد', 'voided' => 'مُبطَل'],
    'currency' => ['USD' => 'دولار أمريكي', 'ILS' => 'شيكل', 'JOD' => 'دينار أردني'],
];
