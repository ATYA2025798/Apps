# SPEC 01 — كفالة (Kafala)
> المرجع البحثي: `docs/research/01-kafala.md` · slug: `kafala` · package: `com.atya.kafala`

## 1. الأدوار
| الدور | المنصة | الصلاحيات |
|------|--------|-----------|
| مدير الجمعية (admin) | لوحة | كل شيء + الإعدادات وأسعار الصرف |
| موظف الكفالات (officer) | لوحة | الأيتام، الكفلاء، الكفالات، الدفعات، المراجعة |
| الوسيط الميداني (agent) | تطبيق | جلسات التسليم، تصوير الفيديو، التوقيع، تحديثات اليتيم — للأيتام المسندين له فقط |
| الكافل (sponsor) | تطبيق + صفحة ويب | كفالاته، الفيديوهات، الإيصالات، التقارير — بياناته فقط |

## 2. الكيانات (Data Model)
- `guardians` (ولي الأمر: اسم، صلة القرابة، هاتف محلي 05XXXXXXXX، عنوان، منطقة)
- `orphans` (اسم كامل، اسم عرض مختصر، تاريخ ميلاد، جنس، guardian_id، حالة الأب/الأم، مرحلة دراسية، الحالة الصحية العامة نصاً، صورة، `privacy_level`: full | initials | hidden_face، status: waiting|sponsored|suspended|graduated)
- `orphan_documents` (نوع: شهادة وفاة/ميلاد/دراسة، ملف)
- `sponsors` (اسم، دولة، هاتف دولي +XXXXXXXX، بريد، العملة المفضلة، طريقة التواصل)
- `sponsorships` (orphan_id، sponsor_id، المبلغ، العملة USD|ILS|JOD، التكرار monthly|quarterly|yearly، start/end، status: active|paused|ended، `share_percent` للكفالة المشتركة)
- `payments` (sponsorship_id، المبلغ، العملة، سعر الصرف لحظة الإدخال، المبلغ بالشيكل، الفترة المغطاة period_month، طريقة الدفع، إيصال PDF مولد)
- `exchange_rates` (from، to، rate، date)
- `delivery_sessions` (agent_id، التاريخ، المنطقة، status: open|submitted|reviewed)
- `deliveries` (session_id، sponsorship_id، payment_id، period_month، المبلغ المسلّم بالشيكل، `video_id`، صورة، توقيع PNG، lat/lng اختياري، delivered_at، status: pending_upload|uploaded|approved|rejected، سبب الرفض)
- `videos` (tus upload id، المسار، المدة، الحجم، thumbnail، `processing_status`)
- `share_links` (delivery_id، token عشوائي 32 حرف، expires_at، first_viewed_at، views_count)
- `orphan_updates` (orphan_id، نوع: دراسي/صحي/عام، نص، صور، visible_to_sponsor)
- `quarterly_reports` (orphan_id، الفترة، PDF)
- `activity_log` (spatie/laravel-activitylog)

## 3. التدفقات الأساسية
1. **تسجيل يتيم** ← مراجعة الوثائق ← حالة waiting ← يظهر في "أيتام بانتظار كفالة".
2. **مطابقة:** إنشاء كفالة لكافل (أو عدة كفلاء بنسب) ← تحديث حالة اليتيم sponsored.
3. **الدفعة:** تسجيل دفعة بالدولار ← تحويل للشيكل بسعر اليوم ← إيصال PDF ← تُصبح "مستحقة التسليم" للشهر.
4. **جلسة التسليم (الوسيط، يعمل بدون إنترنت):** يفتح جلسة ← يختار اليتيم من قائمة المستحقات ← يصوّر فيديو (حد أقصى 3 دقائق) ← توقيع ولي الأمر ← حفظ محلي ← رفع في الخلفية: ضغط الفيديو (720p) ← tus بقطع 2MB تكمل بعد الانقطاع.
5. **المراجعة:** الموظف يشاهد الفيديو ← يعتمد/يرفض بسبب ← عند الاعتماد: إنشاء `share_link` ← زر "إرسال واتساب" يفتح wa.me برسالة جاهزة فيها الرابط.
6. **الكافل:** يفتح الرابط (صفحة ويب RTL خفيفة) أو التطبيق ← يشاهد الفيديو ← نسجل `first_viewed_at`.
7. **تقرير فصلي** PDF تلقائي (Job مجدول) يجمع الدفعات والتسليمات والتحديثات.

## 4. الـAPI (Sanctum, prefix `/api/v1`)
- `POST auth/login` (phone + password) · `POST auth/logout` · `GET me`
- Agent: `GET agent/due-deliveries?month=` · `POST agent/sessions` · `POST agent/deliveries` (بيانات + توقيع base64، idempotency key UUID من الجوال) · `POST uploads/tus` (tus endpoint) · `PATCH agent/deliveries/{uuid}/video` · `POST agent/orphans/{id}/updates`
- Sponsor: `GET sponsor/sponsorships` · `GET sponsor/sponsorships/{id}/deliveries` · `GET sponsor/payments` · `GET sponsor/receipts/{id}.pdf` · `GET sponsor/orphans/{id}/updates`
- Public: `GET /v/{token}` (صفحة Blade للفيديو) — ليست جزءاً من API.
- مزامنة: `GET sync/changes?since=` يعيد التغييرات للوسيط.

## 5. شاشات اللوحة (Filament 5)
Dashboard (عدادات: أيتام بانتظار كفالة، كفالات نشطة، تسليمات هذا الشهر مكتمل/متبقي، فيديوهات بانتظار المراجعة، كفلاء لم يشاهدوا) · Orphans · Guardians · Sponsors · Sponsorships · Payments · Delivery Review (مشغل فيديو + اعتماد/رفض + زر واتساب) · Reports · Exchange Rates · Users & Roles · Settings.

## 6. شاشات التطبيق (Flutter)
مشتركة: Splash، Login، Profile، Settings (لغة، ثيم).
الوسيط: الرئيسية (مستحقات الشهر)، جلسة التسليم، كاميرا الفيديو بعداد وقت، التوقيع، **طابور الرفع** (نسبة لكل فيديو، إعادة المحاولة)، تحديث يتيم.
الكافل: كفالاتي، بطاقة اليتيم (حسب privacy_level)، خط زمني للتسليمات مع مشغل فيديو، الإيصالات، التقارير.

## 7. بيانات تجريبية (Seeder)
30 يتيماً، 20 ولي أمر، 15 كافلاً (دول مختلفة)، 25 كفالة (منها 3 مشتركة)، 3 أشهر دفعات، تسليمات بحالات مختلفة، فيديو عينة قصير مولد (ffmpeg testsrc) أو placeholder. أسماء عربية وهمية بالكامل.

## 8. معايير القبول
- [ ] رفع فيديو 50MB ينجح بعد قطع الشبكة وإعادتها (اختبار tus).
- [ ] الوسيط لا يرى إلا الأيتام المسندين له (Policy test).
- [ ] الكافل لا يصل لبيانات كافل آخر (Feature test).
- [ ] رابط المشاركة غير قابل للتخمين ويسجل المشاهدة.
- [ ] الإيصال والتقرير PDF يدعمان العربية (خط IBM Plex Sans Arabic، mpdf أو browsershot).
- [ ] privacy_level يُطبق في API والصفحة العامة.

## 9. الهوية
اسم: **كفالة** · شعار: يدان تحيطان بنجمة صغيرة · Primary `#0F766E` · Accent `#D4A72C` · Surface `#FFFBF2` · خط: IBM Plex Sans Arabic.

## 10. قرارات
- 2026-12-17: خادم tus 1.0 (core + creation + termination) مكتوب داخل التطبيق (`app/Http/Controllers/Api/TusController.php`) بدل حزمة خارجية: الحزم المتاحة صغيرة الانتشار، والبروتوكول الأساسي بسيط، وهذا يسمح باختبار "الرفع يكمل بعد الانقطاع" مباشرة في Pest.
- 2026-12-17: ضغط الفيديو إلى 720p يتم على الجوال (حزمة `video_compress`)، والخادم يولّد الصورة المصغرة والمدة عبر ffmpeg إن توفر (Job)، وإلا يُعلّم الفيديو `ready` بدونها.
