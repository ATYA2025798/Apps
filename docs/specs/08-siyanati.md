# SPEC 08 — صيانتي (Siyanati)
> المرجع: `docs/research/08-siyanati.md` · slug: `siyanati` · package: `com.atya.siyanati`

## 1. الأدوار
owner · receptionist (لوحة: استلام وتسليم) · technician (تطبيق + لوحة: تذاكره) · customer (صفحة تتبع عامة عبر QR).

## 2. الكيانات
- `customers` (الاسم، الهاتف)
- `devices` (customer_id، النوع: جوال/تابلت/لابتوب، الماركة، الموديل، IMEI/الرقم التسلسلي، اللون)
- `tickets` (رقم مقروء مثل S-2026-00123، device_id، المشكلة كما وصفها الزبون، **فحص الاستلام** JSON: شاشة/ضهر/كاميرا/شحن/صوت/أزرار… سليم|معطوب|غير مفحوص، الإكسسوارات المستلمة، **رمز القفل مشفر** (encrypted cast)، الصور (4 جهات)، توقيع الزبون، التقدير المبدئي، العربون، technician_id، الأولوية، due_at، `tracking_token`، status)
- حالات التذكرة: `received → diagnosing → waiting_approval → approved → waiting_parts → repairing → testing → ready → delivered` + `rejected_by_customer`, `cannot_repair`
- `ticket_events` (status، ملاحظة داخلية/مرئية للزبون، الفاعل)
- `quotes` (ticket_id، البنود، الإجمالي، status: sent|approved|rejected، approved_at عبر صفحة التتبع)
- `parts` (الاسم، متوافق مع موديلات، سعر الشراء، سعر البيع، الكمية) · `ticket_parts`
- `invoices` (ticket_id، أجرة اليد، القطع، الخصم، العربون، المتبقي، طريقة الدفع)
- `warranties` (ticket_id، المدة بالأيام، يغطي ماذا، ends_at)

## 3. قواعد العمل
- تسليم الجهاز يتطلب فاتورة مدفوعة بالكامل.
- عند تغيير الحالة إلى waiting_approval أو ready: زر wa.me برسالة جاهزة فيها رابط التتبع.
- **موافقة الزبون على السعر** من صفحة التتبع العامة (زر موافقة/رفض، يُسجل الوقت).
- جهاز جاء خلال فترة ضمان سابقة على نفس IMEI ← تنبيه "تحت الضمان".
- رمز القفل لا يظهر إلا للفني المسند وبعد ضغط "إظهار" (يُسجل في activity log)، ويُحذف تلقائياً بعد التسليم.

## 4. الـAPI `/api/v1`
auth · technician: `GET tech/tickets` · `GET tickets/{id}` · `POST tickets/{id}/status` · `POST tickets/{id}/photos` · `POST tickets/{id}/parts` · `POST tickets/{id}/reveal-lock` · public: `/s/{token}` (الحالة، الخط الزمني، العرض والموافقة، الضمان).

## 5. شاشات اللوحة
Dashboard (أجهزة بالمحل بالحالة، جاهزة لم تُستلم منذ +7 أيام، إيراد الشهر، أداء الفنيين) · **Intake Wizard** (زبون ← جهاز ← فحص بأزرار ← صور ← توقيع ← طباعة إيصال حراري 80mm بـQR) · **Tickets Kanban** · Customers · Devices · Parts · Invoices · Warranties · Reports.

## 6. شاشات التطبيق (الفني)
تذاكري حسب الأولوية · تفاصيل التذكرة · تغيير الحالة · صور قبل/بعد · إضافة قطع · ملاحظات صوتية تُحول لنص (اختياري لاحقاً) · مسح QR التذكرة لفتحها مباشرة.

## 7. بيانات تجريبية
3 فنيين، 120 زبوناً، 300 تذكرة بكل الحالات، 80 صنف قطع غيار لموديلات شائعة.

## 8. معايير القبول
- [ ] رمز القفل مخزن مشفراً ولا يظهر في API لغير الفني المسند (اختبار).
- [ ] الانتقال بين الحالات محكوم (state machine) مع اختبارات للانتقالات غير المسموحة.
- [ ] إيصال 80mm يطبع عربياً بشكل صحيح (عرض HTML للطباعة).

## 9. الهوية
**صيانتي** · شعار: مفك داخل إطار جوال · Primary `#334155` · Accent `#06B6D4` · Surface `#F8FAFC` · خط: IBM Plex Sans Arabic.
