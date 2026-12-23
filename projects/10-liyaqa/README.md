<p align="center"><img src="brand/logo.svg" alt="لياقة" height="96"></p>

<h3 align="center">لياقة — ناديك منظّم… من الباب إلى التمرين</h3>
<p align="center">نظام عربي لإدارة الأندية الرياضية الصغيرة والمتوسطة: <b>بطاقة عضوية QR</b> و<b>ماسح دخول يعمل بدون إنترنت</b>، <b>تجميد محسوب</b> للاشتراك، <b>تذكير تجديد بواتساب</b>، حجز الحصص الجماعية، ومتابعة المدرب لتقدم متدربيه.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-172%20backend%20%C2%B7%2051%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-15803D">
</p>

> **[English version below ↓](#english)**

## المشكلة
الأندية الصغيرة تدير الاشتراكات بدفتر أو إكسل: عضو انتهى اشتراكه يدخل لأن موظف الاستقبال لا يعرف، والتجديدات تضيع بلا تذكير، والحصص الجماعية تمتلئ بلا ضبط للسعة، والمدرب لا يملك سجلاً لتقدم المتدرب. البرامج العالمية بالإنجليزية وبالدولار وتفترض دفعاً إلكترونياً واتصالاً دائماً.

## الحل
لوحة تحكم عربية للنادي + تطبيق واحد بثلاث واجهات (عضو، استقبال، مدرب). على الباب: موظف الاستقبال يمسح بطاقة العضو من جواله فيظهر فوراً **أخضر «مرحباً — متبقٍ 12 يوماً»** أو **أحمر بالسبب** (منتهٍ، مجمّد، خارج أوقات القسم، قسم آخر…) — حتى بلا إنترنت، ثم تُرفع المحاولات تلقائياً.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| مدير النادي (admin) | لوحة التحكم (+ ماسح التطبيق) | كل شيء: الأقسام وأوقاتها، الباقات، المدربون والحصص، المستخدمون، التقارير، الإعدادات |
| الاستقبال (reception) | لوحة التحكم + التطبيق | الأعضاء، الاشتراك والتجديد والتجميد والإلغاء، الدفعات والإيصالات، ماسح الدخول، البحث اليدوي |
| المدرب (trainer) | التطبيق | متدربوه فقط: القياسات والرسم، برنامج التمارين، حصصه وتسجيل الحضور |
| العضو (member) | التطبيق | بطاقته QR، حالة اشتراكه والأيام المتبقية، جدول الحصص والحجز، حجوزاته، تقدمه وبرنامجه |

## الميزات
**الدخول (زاويتنا الأولى):**
- قاعدة واحدة معلنة (`AccessRules` في PHP و`access_rules.dart` في Flutter، بنفس حالات الاختبار): اشتراك غير ملغى يغطي اليوم وغير مجمّد + القسم يطابق قسم العضو (المختلط يقبل الجميع) + القسم مفتوح الآن. وإلا رفض بالسبب.
- **بدون إنترنت:** التطبيق يحمّل نسخة من الأعضاء (بالفروقات `updated_since`) وأوقات الأقسام، يقرر محلياً، ويحفظ كل محاولة في طابور (Drift outbox) يُرفع دفعات idempotent بـ`client_uuid`. **السيرفر يعيد التقييم ويبقى المرجع**، ويعلّم المحاولات التي اختلف فيها قرار الجهاز (مثلاً جدّد العضو بعد آخر مزامنة).
- دخول واحد محسوب لكل عضو في اليوم (بتوقيت غزة)؛ المسح الثاني يُسجَّل ولا يُحتسب زيارة.
- بحث يدوي لمن نسي بطاقته بنفس القاعدة، وصورة العضو على بطاقة النتيجة.

**الاشتراكات والدفع:**
- التجديد يبدأ من اليوم التالي لانتهاء الاشتراك الساري (أو المجدول بعده)، وإلا من اليوم.
- **التجميد:** من اليوم أو لاحقاً، داخل فترة الاشتراك، بلا تداخل، ومجموعه لا يتجاوز حد الباقة؛ الأيام تُضاف لتاريخ النهاية وتُزاح التجديدات المجدولة بنفس العدد. لا يُجمَّد منتهٍ أو ملغى.
- دفعات نقدية/تحويل/محفظة بالشيكل أو الدولار أو الدينار مع **سعر صرف محفوظ** في كل دفعة، رقم إيصال متسلسل، و**إيصال PDF عربي**؛ المتبقي للدفع لكل اشتراك.
- مهمة يومية: إنهاء المنتهي، تفعيل/فك التجميد، توليد جلسات أسبوعين، و**تذكير قبل 3 أيام** (رابط `wa.me` برسالة عربية جاهزة؛ القناة خلف واجهة `MessagingChannel` لإضافة WhatsApp Cloud API لاحقاً).

**الحصص:** حصص أسبوعية تتولد منها جلسات مؤرخة؛ الحجز لا يتجاوز السعة ولا رصيد الباقة المحدود ويتطلب اشتراكاً صالحاً في يوم الحصة وقسماً مطابقاً؛ الإلغاء قبل ساعتين يعيد الرصيد (بعدها مسموح حتى البدء بلا استرداد)؛ بعد البدء يصبح `no_show` تلقائياً ويصحح المدرب الحضور.

**لوحة التحكم (Filament 5، عربية RTL، داكن/فاتح):** الرئيسية (أعضاء نشطون، دخول اليوم بالساعة، إيرادات الشهر، **تنتهي خلال 7 أيام** بزر واتساب وتجديد، حصص اليوم) · الأعضاء (بطاقات PDF بـQR، إعادة إصدار QR، حساب تطبيق) · الاشتراكات (تجديد، تجميد، دفعة، إلغاء) · الدفعات (إيصال PDF) · سجل الدخول بالأسباب · **جدول الحصص الأسبوعي** (إلغاء/إعادة جلسة) · الحصص والمدربون · **التقارير** (إيرادات حسب الباقة والشهر، معدل التجديد، ساعات الذروة) · الأقسام وأوقاتها (فترتان في اليوم) · المستخدمون · الإعدادات. سجل تدقيق لكل تعديل.

**التطبيق (Flutter، عربي RTL أولاً + English):** العضو: بطاقتي (QR كبير، تعمل من النسخة المحفوظة بدون إنترنت) · الحصص والحجز · حجوزاتي · تقدمي (رسم الوزن والدهون) · برنامجي. الاستقبال: ماسح بملء الشاشة، بحث يدوي، عدّاد اليوم، طابور المزامنة، شريط عدم الاتصال. المدرب: متدربيّ، إضافة قياس، تعديل البرنامج، حصصي وتسجيل الحضور.

## لقطات الشاشة
| | |
|---|---|
| ![الرئيسية](screenshots/dashboard-home.png) | ![جدول الحصص](screenshots/dashboard-weekly-schedule.png) |
| الرئيسية: الأرقام، الدخول بالساعة، تنتهي خلال 7 أيام | جدول الحصص الأسبوعي بالمقاعد |
| ![العضو](screenshots/dashboard-member.png) | ![التقارير](screenshots/dashboard-reports.png) |
| صفحة العضو: الاشتراكات والإجراءات | التقارير |
| ![بطاقتي](screenshots/app-member-card.png) | ![الماسح](screenshots/app-scan-verdicts.png) |
| تطبيق العضو: بطاقتي | نتيجة المسح: أخضر/أحمر |

بقية اللقطات في `screenshots/` (لقطات التطبيق مولّدة باختبارات Flutter: `flutter test test_screens --update-goldens`).

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخلفية | Laravel 13 · PHP 8.3 · Sanctum · spatie/permission · spatie/activitylog · mPDF (عربي) · Scramble (OpenAPI) |
| اللوحة | Filament 5 (Livewire 4) بخط Cairo وألوان الهوية |
| قاعدة البيانات | MySQL 8 (Docker) · SQLite للاختبارات |
| الجوال | Flutter 3.50 · Riverpod · go_router · dio · Drift · mobile_scanner · qr_flutter · fl_chart |

```mermaid
flowchart LR
  M[تطبيق العضو] -- REST /api/v1 --> API
  R[تطبيق الاستقبال<br/>Drift: أعضاء + أقسام + outbox] -- delta pull / batch push --> API
  T[تطبيق المدرب] -- REST --> API
  A[لوحة Filament] --> L
  API[Laravel API + Sanctum] --> L[Actions: قواعد العمل]
  L --> DB[(MySQL)]
  S[Scheduler: liyaqa:daily + no-shows + phone reminders] --> L
```

## التشغيل السريع
```bash
cd backend && cp .env.example .env   # ثم DB_CONNECTION=sqlite (انظر docs/SETUP.md)
composer install && php artisan key:generate
php artisan migrate --seed && php artisan filament:assets
php artisan serve                     # http://localhost:8000/admin
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

| الدور | الجوال | كلمة المرور |
|---|---|---|
| مدير | 0590000001 | password |
| استقبال | 0590000002 | password |
| مدرب (كابتن سامي) | 0590000003 | password |
| عضو (يوسف — قسم الرجال) | 0590000004 | password |
| عضوة (سلمى — قسم النساء، باقة 8 حصص) | 0590000005 | password |

البيانات التجريبية خيالية بالكامل: قسمان، 4 باقات، 250 عضواً، اشتراكات بكل الحالات، ~3 أشهر دخول، 6 مدربين، 12 حصة أسبوعية، قياسات لـ40 عضواً.

## الاختبارات
- `cd backend && php artisan test` → **172 اختبار / 751 تأكيد** (قواعد العمل، كل endpoint، الصلاحيات، صفحات اللوحة وإجراءاتها، ومعايير القبول الستة في `tests/Feature/Acceptance`).
- `vendor/bin/pint --test` نظيف.
- `cd mobile && flutter analyze` (0 ملاحظات) و`flutter test` → **51 اختبار** (قاعدة الباب، المستودع بدون اتصال، المزامنة، وتدفقات الأدوار الثلاثة).

## خارطة الطريق
- دفع إلكتروني (محافظ محلية) وتجديد ذاتي من التطبيق.
- تشغيل إشعارات جوال العضو (التجديد والحصص): الكود جاهز وينتظر حساب Firebase، انظر `docs/PUSH.ar.md`.
- WhatsApp Cloud API كقناة بديلة لـ`wa.me` (مدفوعة لكل رسالة).
- قارئ QR ثابت على الباب/بوابة دوّارة، وفروع متعددة.
- قوائم انتظار للحصص الممتلئة.

## الإسناد
- خط **Cairo** — SIL Open Font License 1.1 (`brand/fonts/OFL-Cairo.txt`)، الملفات من حزم `@fontsource/cairo`.
- أيقونات Heroicons (MIT) وMaterial Icons (Apache 2.0).
- الترخيص: MIT (`LICENSE`).

---

<a id="english"></a>
## English

**Liyaqa** — gym management for small and mid-size clubs in Arabic-speaking markets: a **QR membership card**, a **reception scanner that works offline**, **counted subscription freezes**, **WhatsApp renewal reminders**, group-class booking with credits, and trainer progress tracking.

### Problem
Small gyms run memberships on paper or Excel: expired members walk in, renewals are forgotten, classes overflow, trainers keep no records. Global products are English, USD-priced and assume card payments and permanent connectivity.

### Solution
An Arabic (RTL) dashboard plus one Flutter app with three role shells (member, reception, trainer). At the door, reception scans the member's QR and instantly sees **green "Welcome — 12 days left"** or **red with the reason** (expired, frozen, outside section hours, wrong section…) — even offline; attempts are uploaded later.

### Who
| Role | Where | What |
|---|---|---|
| admin | dashboard (+ app scanner) | everything: sections & hours, plans, trainers & classes, users, reports, settings |
| reception | dashboard + app | members, subscribe/renew/freeze/cancel, payments & receipts, door scanner, manual search |
| trainer | app | own trainees only: measurements & charts, workout plan, sessions & attendance |
| member | app | QR card, subscription & days left, class schedule & booking, bookings, progress & plan |

### Features
- **Door rule** (same in PHP `AccessRules` and Dart `access_rules.dart`, mirrored tests): a non-cancelled, non-frozen subscription covering today + matching section (mixed accepts all) + section open now. **Offline**: member mirror via `updated_since` deltas, local decision, Drift outbox pushed in idempotent batches; the **server re-evaluates and is the source of truth**, flagging device/server mismatches. One counted visit per member per Gaza day.
- **Subscriptions**: renewals start the day after the running one; **freezes** start today or later, inside the period, no overlap, total ≤ plan limit, added to the end date and shifting queued renewals. Cash-first payments in ILS/USD/JOD with an **exchange-rate snapshot**, sequential receipt numbers and an **Arabic PDF receipt**. Daily job: expiry, freeze/unfreeze, session generation, 3-day reminders (`wa.me` behind a `MessagingChannel` interface).
- **Classes**: capacity, limited credits, subscription on the class day, section; cancel ≥ 2 h before refunds the credit; started sessions turn `booked` into `no_show`, trainers correct attendance.
- **Dashboard** (Filament 5): KPIs, check-ins by hour, ending-within-7-days with WhatsApp, today's sessions, members (QR card PDFs), subscriptions, payments, check-in log, weekly schedule, reports (revenue by plan/month, renewal rate, peak hours), sections & hours, users, settings, audit log.
- **App**: member card (cached for offline), classes, bookings, progress charts, plan; reception scanner, manual search, counters, sync queue; trainer trainees, measurements, plan editor, attendance. The member's phone rings before the subscription ends, before a booked class and when it is cancelled, once the owner adds a Firebase account (`docs/PUSH.ar.md`).

### Screenshots
See the table above and `screenshots/`.

### Stack
Laravel 13 · Filament 5 · Sanctum · spatie/permission · activitylog · mPDF · Scramble · MySQL 8 / SQLite · Flutter 3.50 · Riverpod · go_router · dio · Drift · mobile_scanner · qr_flutter · fl_chart.

### Quick start
See the commands above and `docs/SETUP.md`. Demo accounts: 0590000001 admin · 0590000002 reception · 0590000003 trainer · 0590000004 / 0590000005 members — password `password`. All seed data is fictional.

### Tests
Backend **172 tests / 751 assertions** (rules, every endpoint, policies, dashboard pages and actions, the six spec acceptance criteria), Pint clean. Mobile `flutter analyze` 0 issues, **51 tests**.

### Roadmap
Online payments, WhatsApp Cloud API driver, fixed door reader/turnstile, multiple branches, class wait-lists.

### Credits
Cairo font (SIL OFL 1.1), Heroicons (MIT), Material Icons (Apache 2.0). License: MIT.
