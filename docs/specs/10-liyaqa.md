# SPEC 10 — لياقة (Liyaqa)
> المرجع: `docs/research/10-liyaqa.md` · slug: `liyaqa` · package: `com.atya.liyaqa`

## 1. الأدوار
admin (لوحة: كل شيء) · reception (لوحة + تطبيق: الأعضاء، الدفعات، الدخول) · trainer (تطبيق: متدربيه، البرامج، القياسات، حصصه) · member (تطبيق: بطاقته، اشتراكه، الحجز، تقدمه).

## 2. الكيانات
- `branches_sections` (اسم القسم: رجال/نساء/مختلط، أوقات العمل لكل يوم)
- `members` (رقم العضوية، الاسم، الجوال، الجنس، تاريخ الميلاد، القسم، `qr_token`، صورة، ملاحظات صحية مختصرة، user_id)
- `plans` (اسم، المدة بالأيام، السعر minor + العملة، عدد الحصص الجماعية المسموحة أو غير محدود، أقصى أيام تجميد، نشط)
- `subscriptions` (member_id، plan_id، start_date، end_date، status: active|frozen|expired|cancelled، frozen_days_used، السعر المتفق، الخصم)
- `subscription_freezes` (subscription_id، من، إلى، السبب، created_by)
- `payments` (subscription_id، المبلغ minor، العملة، سعر الصرف، طريقة: نقد/تحويل/محفظة، paid_at، رقم إيصال)
- `check_ins` (member_id، section_id، checked_at، result: allowed|denied، reason، device_id، `client_uuid`، checked_by)
- `trainers` (user_id، التخصص، نبذة) · `trainer_member` (المتدربون المسندون)
- `classes` (الاسم، trainer_id، section_id، يوم/وقت متكرر، المدة، السعة) · `class_sessions` (class_id، starts_at، ملغاة؟)
- `bookings` (class_session_id، member_id، status: booked|cancelled|attended|no_show، `client_uuid`)
- `workout_plans` (member_id، trainer_id، العنوان، الأيام والتمارين JSON) · `measurements` (member_id، التاريخ، الوزن، نسبة الدهون، المحيطات JSON، by)

## 3. قواعد العمل
- **الدخول مسموح** فقط إذا: اشتراك active يغطي اليوم + القسم مفتوح الآن + القسم يطابق قسم العضو. وإلا denied مع السبب (منتهٍ/مجمّد/خارج الوقت/قسم خطأ). كل محاولة تُسجل.
- دخول واحد محسوب لكل عضو في اليوم (المسح الثاني يُسجل لكن لا يُحتسب زيارة جديدة).
- **التجميد:** لا يتجاوز مجموع أيام التجميد حدّ الباقة؛ أيام التجميد تُضاف إلى end_date؛ لا يُجمّد اشتراك منتهٍ.
- التجديد يبدأ من اليوم التالي لانتهاء الاشتراك الحالي إن كان سارياً، وإلا من اليوم.
- **الحجز:** لا يتجاوز السعة؛ يخصم من رصيد حصص الباقة إن كانت محدودة؛ الإلغاء قبل ساعتين يعيد الرصيد؛ بعد بدء الحصة يُعلَّم no_show.
- انتهاء الاشتراك يُحدَّث يومياً بمهمة مجدولة؛ تذكير واتساب قبل 3 أيام.

## 4. الـAPI `/api/v1`
auth · `GET me/membership` (البطاقة + الاشتراك + المتبقي) · `GET classes?from=&to=` · `POST bookings` / `DELETE bookings/{id}` (idempotent بـclient_uuid) · `GET me/progress` · reception: `GET reception/members?updated_since=` (للتخزين المحلي) · `POST reception/check-ins/batch` (idempotent) · trainer: `GET trainer/members` · `POST trainer/members/{id}/measurements` · `PUT trainer/members/{id}/workout-plan`.

## 5. شاشات اللوحة
Dashboard (أعضاء نشطون، دخول اليوم بالساعة، إيرادات الشهر، تنتهي خلال 7 أيام مع زر واتساب، حجوزات اليوم) · Members (بطاقة PDF) · Plans · Subscriptions (تجديد، تجميد، إلغاء) · Payments (إيصال PDF عربي) · Classes & Sessions (تقويم أسبوعي) · Check-ins (سجل + سبب الرفض) · Trainers · Reports (إيرادات حسب الباقة والشهر، معدل التجديد، ساعات الذروة) · Settings.

## 6. شاشات التطبيق
**العضو:** Login · بطاقتي (QR كبير + حالة الاشتراك + الأيام المتبقية) · جدول الحصص والحجز · حجوزاتي · تقدمي (قياسات برسم) · برنامجي.
**الاستقبال:** ماسح الدخول بملء الشاشة (أخضر/أحمر مع صورة العضو) · بحث يدوي · عدّاد اليوم · طابور المزامنة · وضع عدم الاتصال.
**المدرب:** متدربيّ · إضافة قياس · تعديل البرنامج · حصصي اليوم وتسجيل الحضور.

## 7. بيانات تجريبية
قسمان (رجال/نساء)، 4 باقات، 250 عضواً، اشتراكات بكل الحالات، 3 أشهر دخول، 6 مدربين، 12 حصة أسبوعية، قياسات لـ40 عضواً.

## 8. معايير القبول
- [ ] مسح بطاقة عضو منتهٍ أو مجمّد أو خارج وقت قسمه يُرفض بالسبب الصحيح، ويعمل المسح بدون إنترنت.
- [ ] مزامنة 200 دخول idempotent.
- [ ] التجميد يمدد تاريخ الانتهاء ولا يتجاوز حد الباقة.
- [ ] الحجز لا يتجاوز السعة ولا رصيد الحصص، والإلغاء المبكر يعيد الرصيد.
- [ ] قائمة «تنتهي خلال 7 أيام» صحيحة ورابط واتساب برسالة عربية جاهزة.
- [ ] العضو لا يرى بيانات عضو آخر، والمدرب لا يرى إلا متدربيه.

## 9. الهوية
**لياقة** · شعار: دمبل يشكّل حرف «ل» · Primary `#15803D` · Accent `#A3E635` · Ink `#111827` · Surface `#F7FEE7` · خط: Cairo.
