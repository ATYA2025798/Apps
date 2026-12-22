<?php

return [
    'role' => ['admin' => 'المالك', 'accountant' => 'محاسب', 'collector' => 'محصّل', 'subscriber' => 'مشترك'],
    'currency' => ['ILS' => 'شيكل', 'USD' => 'دولار أمريكي'],
    'source_type' => ['diesel' => 'ديزل', 'solar' => 'شمسي', 'hybrid' => 'هجين'],
    'subscriber_category' => ['residential' => 'منزلي', 'commercial' => 'تجاري', 'tent_point' => 'نقطة خيام'],
    'billing_type' => ['metered' => 'عداد (كيلوواط ساعة)', 'ampere' => 'أمبير', 'flat' => 'مقطوع'],
    'subscriber_status' => ['active' => 'فعّال', 'suspended' => 'موقوف مؤقتاً', 'disconnected' => 'مقطوع', 'closed' => 'مغلق'],
    'reading_flag' => ['none' => 'عادية', 'anomaly_high' => 'استهلاك مرتفع شاذ', 'anomaly_zero' => 'استهلاك صفري', 'rollover' => 'دوران العداد'],
    'reading_source' => ['app' => 'التطبيق', 'dashboard' => 'اللوحة'],
    'period_type' => ['weekly' => 'أسبوعية', 'monthly' => 'شهرية'],
    'period_status' => ['open' => 'مفتوحة', 'issued' => 'صدرت فواتيرها', 'closed' => 'مغلقة'],
    'bill_status' => ['unpaid' => 'غير مدفوعة', 'partial' => 'مدفوعة جزئياً', 'paid' => 'مدفوعة'],
    'payment_method' => ['cash' => 'نقدي', 'transfer' => 'تحويل بنكي', 'wallet' => 'محفظة إلكترونية'],
    'ledger_type' => ['bill' => 'فاتورة', 'payment' => 'دفعة', 'adjustment' => 'تسوية', 'reconnect_fee' => 'رسوم وصل'],
    'service_order_type' => ['disconnect' => 'قطع', 'reconnect' => 'وصل'],
    'service_order_status' => ['pending' => 'بانتظار التنفيذ', 'done' => 'تم', 'cancelled' => 'ملغى'],
    'expense_category' => ['maintenance' => 'صيانة', 'salary' => 'رواتب', 'oil' => 'زيت', 'parts' => 'قطع غيار', 'other' => 'أخرى'],
    'announcement_type' => ['planned_outage' => 'انقطاع مخطط', 'fault' => 'عطل', 'info' => 'إعلان'],
];
