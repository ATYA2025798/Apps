# SPEC 04 — عيادتي (Eyadati)
> المرجع: `docs/research/04-eyadati.md` · slug: `eyadati` · package: `com.atya.eyadati`
> **تنبيه:** لا سجلات طبية ولا تشخيصات — مواعيد وطابور وبيانات تواصل فقط.

## 1. الأدوار
clinic_admin · receptionist (لوحة: الطابور) · doctor (لوحة/تطبيق: زر "التالي") · patient (تطبيق + رابط حجز ويب بدون حساب).

## 2. الكيانات
- `clinics` (اسم، عنوان، هاتف، ساعات العمل، `avg_visit_minutes`)
- `doctors` (clinic_id، الاسم، التخصص، رسوم الكشف)
- `schedules` (doctor_id، يوم الأسبوع، من، إلى، طول الموعد بالدقائق، سعة الحضور المباشر)
- `schedule_exceptions` (إجازة/تأخير لتاريخ معين)
- `patients` (الاسم، الهاتف، سنة الميلاد اختيارياً)
- `appointments` (doctor_id، patient_id، التاريخ، الوقت، source: app|web|phone|walk_in، status: booked|checked_in|in_progress|done|no_show|cancelled)
- `queue_tickets` (clinic_id، doctor_id، التاريخ، الرقم، appointment_id nullable، status: waiting|called|serving|done|skipped، checked_in_at، called_at، served_at)

## 3. قواعد العمل
- **الطابور الموحد:** صاحب الموعد يدخل الطابور عند تسجيل حضوره؛ ترتيبه = وقت موعده. الحضور المباشر يُدرج في الفراغات. خوارزمية: كل N مواعيد يُدخل مريض حضور مباشر (N قابل للضبط، افتراضي 2).
- **الوقت التقديري** = (عدد من قبلك) × متوسط آخر 10 زيارات فعلية لهذا الطبيب.
- عدم الحضور بعد 10 دقائق من النداء ← skipped مع إمكانية الإرجاع.
- تذكير قبل الموعد (رابط wa.me من اللوحة أو إشعار push للتطبيق).

## 4. الـAPI `/api/v1`
auth (OTP وهمي في البيئة التجريبية + كلمة مرور) · `GET clinics/{id}/doctors` · `GET doctors/{id}/slots?date=` · `POST appointments` · `DELETE appointments/{id}` · `GET me/queue` (رقمي، الحالي، تقدير الوقت) · `POST doctor/queue/next` · Real-time: **Laravel Reverb** (WebSockets) قناة `queue.{doctor}.{date}` + fallback polling كل 15 ثانية.

## 5. شاشات اللوحة
Dashboard (مرضى اليوم، متوسط الانتظار، نسبة عدم الحضور، أوقات الذروة) · **Queue Board** (أعمدة لكل طبيب: انتظار/الحالي/منتهٍ، سحب وإفلات، زر نداء) · Appointments (تقويم) · Doctors & Schedules · Patients · **TV Display** `/display/{clinic}` صفحة بملء الشاشة بخط كبير + نطق عربي (Web Speech API `ar-SA`) "الرقم 23 إلى عيادة د. أحمد".
صفحة حجز عامة `/book/{clinic}` بدون حساب.

## 6. شاشات التطبيق
اختيار العيادة/الطبيب · المواعيد المتاحة · تأكيد · **تذكرتي** (رقم كبير، الحالي، الوقت التقديري، شريط تقدم، إشعار عند بقاء 3 قبلك) · مواعيدي · للطبيب: شاشة بزر "التالي" كبير.

## 7. بيانات تجريبية
عيادة واحدة بـ3 أطباء، جداول أسبوع، 200 مريض، 30 يوم مواعيد وتذاكر بأوقات واقعية.

## 8. معايير القبول
- [ ] خوارزمية الدمج مغطاة باختبارات (مواعيد + حضور مباشر + تأخير).
- [ ] لا حجز مزدوج لنفس الموعد (قفل قاعدة بيانات/unique index + اختبار تزامن).
- [ ] شاشة العرض تتحدث لحظياً عبر Reverb وتعمل بالـpolling عند انقطاعه.

## 9. الهوية
**عيادتي** · شعار: صليب طبي داخل فقاعة كلام · Primary `#0369A1` · Accent `#14B8A6` · Surface `#F0F9FF` · خط: IBM Plex Sans Arabic.
