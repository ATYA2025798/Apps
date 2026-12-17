# SPEC 02 — تكية (Takiya)
> المرجع: `docs/research/02-takiya.md` · slug: `takiya` · package: `com.atya.takiya`

## 1. الأدوار
admin (لوحة) · kitchen_manager (لوحة: الدفعات، المخزون) · distributor (تطبيق: مسح QR وتسجيل الاستلام في نقطته) · donor (صفحة عامة + تطبيق اختياري: تقارير ما موّله).

## 2. الكيانات
- `distribution_points` (اسم، منطقة، lat/lng، مسؤول)
- `households` (رقم بطاقة، رب الأسرة، هاتف، عدد الأفراد، نقطة التوزيع الافتراضية، `qr_token`، حالة active|suspended، ملاحظات احتياج خاص)
- `cooking_batches` (التاريخ، الوجبة/الطبق، الكمية المطبوخة بالحصص، تكلفة إجمالية، صور، status: planned|cooking|distributing|closed)
- `batch_allocations` (batch_id، point_id، الحصص المخصصة)
- `meal_claims` (household_id، batch_id، point_id، distributor_id، الحصص المستلمة، claimed_at، `client_uuid`، `device_id`، synced_at، `conflict_flag`)
- `inventory_items` (اسم، وحدة، الكمية، حد التنبيه) · `inventory_movements` (in/out، المصدر: شراء/تبرع/استخدام في دفعة)
- `donors` · `donations` (نقدي/عيني، المبلغ/الكمية، العملة، مخصص لدفعة أو عام)
- `public_reports` (token، الفترة، منشور/غير منشور)

## 3. قواعد العمل
- **الحصة = f(عدد الأفراد)** قابلة للضبط من الإعدادات (مثال: 1–3 → 1، 4–6 → 2، 7+ → 3).
- **منع التكرار:** أسرة واحدة = استلام واحد لكل دفعة. على الجوال يُفحص محلياً؛ عند المزامنة إذا وُجد استلامان من جهازين يُعلّم الثاني `conflict_flag` ويظهر في لوحة التعارضات للمراجعة (لا يُحذف).
- إغلاق الدفعة يحسب: المطبوخ، الموزع، المتبقي، تكلفة الحصة.

## 4. الـAPI `/api/v1`
auth · `GET distributor/today` (الدفعة المفتوحة + تخصيص نقطتي) · `GET distributor/households?point=&updated_since=` (للتخزين المحلي) · `POST distributor/claims/batch` (مصفوفة استلامات مع client_uuid، idempotent) · `GET donor/reports` · public: `/r/{token}` صفحة تقرير.

## 5. شاشات اللوحة
Dashboard (حصص اليوم: مطبوخ/موزع/متبقي لكل نقطة، رسم 30 يوماً، تكلفة الحصة) · Households (طباعة بطاقات QR بالجملة PDF A4 8 بطاقات/صفحة) · Points · Cooking Batches · Inventory · Donors & Donations · Conflicts · Public Reports.

## 6. شاشات التطبيق
Login · اختيار النقطة · **الماسح** (كاميرا QR بملء الشاشة، نتيجة فورية خضراء "استلم 2 حصة" أو حمراء "استلم سابقاً 10:42") · بحث يدوي بالاسم/رقم البطاقة · عدّاد الجلسة · طابور المزامنة · وضع عدم الاتصال واضح في الأعلى.

## 7. بيانات تجريبية
3 نقاط، 400 أسرة، 14 يوم دفعات، مخزون 15 صنفاً، 10 متبرعين.

## 8. معايير القبول
- [ ] مسح QR يعمل بدون إنترنت ويمنع الاستلام المكرر محلياً.
- [ ] مزامنة دفعة من 200 استلام idempotent (إعادة الإرسال لا تكرر).
- [ ] تعارض جهازين يظهر في صفحة Conflicts.
- [ ] بطاقات QR تُطبع PDF عربية سليمة.
- [ ] التقرير العام لا يكشف أسماء أو هواتف المستفيدين.

## 9. الهوية
**تكية** · شعار: قِدر بخار على شكل قلب · Primary `#C2410C` · Accent `#92400E` · Surface `#FFF7ED` · خط: Tajawal.
