# SPEC 09 — أكاديمية (Academia)
> المرجع: `docs/research/09-academia.md` · slug: `academia` · package: `com.atya.academia`

## 1. الأدوار
admin · registrar (لوحة: التسجيل والأقساط) · trainer (لوحة/تطبيق: مجموعاته، عرض QR الحضور، الدرجات) · student (تطبيق) · public (صفحة التحقق من الشهادات + كتالوج الدورات).

## 2. الكيانات
- `courses` (العنوان، الوصف، المدة بالساعات، السعر، العملة، صورة، الحالة منشور/مسودة، شروط الشهادة: نسبة حضور دنيا + درجة دنيا)
- `trainers` · `rooms`
- `groups` (course_id، trainer_id، room_id، start/end، الأيام والأوقات، السعة، status: open|running|finished)
- `sessions` (group_id، التاريخ، الوقت، الموضوع) — تتولد تلقائياً من جدول المجموعة.
- `students` (الاسم، الهاتف، البريد، تاريخ الميلاد، المدينة)
- `enrollments` (student_id، group_id، السعر بعد الخصم، خطة الدفع: كامل|أقساط، status: pending|active|completed|dropped)
- `installments` (enrollment_id، المبلغ، due_date، paid_at، طريقة الدفع، إيصال)
- `attendance` (session_id، student_id، status، method: qr|manual، scanned_at)
- `assessments` (group_id، العنوان، الوزن) · `grades`
- `certificates` (enrollment_id، serial مثل ACA-2026-000123، `verify_token`، issued_at، PDF، revoked_at)

## 3. قواعد العمل
- **QR حضور متغير:** المدرب يفتح جلسة ← الشاشة تعرض QR يحتوي `session_id + nonce + exp` موقع بـHMAC ويتجدد كل 30 ثانية ← الطالب يمسح من تطبيقه (مسجّل دخول) ← السيرفر يتحقق من التوقيع والصلاحية وأن الطالب مسجل في المجموعة ← حضور مرة واحدة لكل جلسة.
- **أهلية الشهادة:** حضور ≥ الحد ودرجة ≥ الحد وأقساط مسددة ← زر إصدار جماعي.
- الشهادة PDF أفقية A4 بـQR يفتح `/verify/{token}`؛ صفحة التحقق تعرض: الاسم، الدورة، التاريخ، الحالة (صالحة/ملغاة).
- تذكير أقساط: قائمة "مستحقة خلال 3 أيام" مع أزرار wa.me.

## 4. الـAPI `/api/v1`
auth · `GET courses` (عام) · student: `GET me/enrollments` · `GET me/schedule` · `POST attendance/scan` (payload QR) · `GET me/installments` · `GET me/certificates` · trainer: `GET trainer/groups` · `POST sessions/{id}/open` · `GET sessions/{id}/qr` (يعيد payload جديد) · `POST sessions/{id}/attendance/manual`.

## 5. شاشات اللوحة
Dashboard (طلاب نشطون، إيراد الشهر، أقساط متأخرة، نسبة الحضور لكل مجموعة، مجموعات تبدأ قريباً) · Courses · Groups (تقويم أسبوعي) · Students · Enrollments · Installments · **Attendance Live** (شاشة QR بملء الشاشة للقاعة + عداد الحاضرين لحظياً) · Grades · Certificates (إصدار جماعي، إلغاء) · Trainers · Rooms.
صفحات عامة: `/courses` كتالوج + نموذج تسجيل مبدئي، `/verify/{token}`.

## 6. شاشات التطبيق (الطالب)
الرئيسية: الجلسة القادمة + زر مسح الحضور كبير · جدولي · دوراتي ونسبة حضوري · مدفوعاتي · شهاداتي (عرض + مشاركة) · كتالوج الدورات.

## 7. بيانات تجريبية
12 دورة، 6 مدربين، 3 قاعات، 15 مجموعة (منتهية/جارية/قادمة)، 250 طالباً، حضور ودرجات وأقساط واقعية، 80 شهادة.

## 8. معايير القبول
- [ ] QR منتهي الصلاحية أو معدّل يُرفض (اختبار HMAC).
- [ ] لا حضور مزدوج للجلسة.
- [ ] شهادة ملغاة تظهر "ملغاة" في صفحة التحقق.
- [ ] PDF الشهادة عربي سليم بالخطوط.

## 9. الهوية
**أكاديمية** · شعار: قبعة تخرج فوق كتاب مفتوح بشكل هندسي · Primary `#3730A3` · Accent `#F59E0B` · Surface `#F5F5FF` · خط: IBM Plex Sans Arabic + Amiri للشهادات.
