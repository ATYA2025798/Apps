<?php

return [
    'role' => ['owner' => 'المالك', 'cashier' => 'كاشير'],
    'currency' => ['ILS' => 'شيكل', 'USD' => 'دولار أمريكي'],
    'unit' => ['piece' => 'حبة', 'kg' => 'كيلو', 'box' => 'علبة'],
    'payment_method' => ['cash' => 'نقدي', 'app' => 'تطبيق/تحويل', 'debt' => 'دين', 'mixed' => 'مختلط'],
    'ledger_type' => ['debt' => 'دين', 'payment' => 'تسديد', 'adjustment' => 'تسوية'],
    'stock_reason' => ['sale' => 'بيع', 'purchase' => 'شراء', 'adjust' => 'تسوية جرد', 'damage' => 'تالف'],
    'limit_override' => ['none' => 'ضمن الحد', 'owner' => 'بموافقة المالك', 'pin' => 'برمز المالك', 'unverified' => 'تجاوز غير موثق'],
];
