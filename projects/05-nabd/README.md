<p align="center"><img src="brand/logo.svg" alt="نبض" height="96"></p>

<h3 align="center">نبض — نبضك ينقذ حياة</h3>
<p align="center">شبكة متبرعين بالدم وطلبات طوارئ: <b>طلبات موثّقة</b> من مستشفيات معتمدة فقط، <b>محرك توافق</b> حقيقي للفصائل والمكوّنات، <b>أهلية</b> حسب آخر تبرع، إشعار <b>على دفعات</b>، و<b>إغلاق تلقائي</b> عند اكتمال الوحدات.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-301%20backend%20%C2%B7%2027%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-B91C1C">
</p>

> **[English version below ↓](#english)**
>
> **تنبيه:** نبض أداة تنسيق فقط. كل شروط الأهلية «استرشادية» والقرار النهائي لبنك الدم بعد الفحص. هذا مكتوب في التطبيق واللوحة.

## المشكلة
عند الحاجة لدم تنتشر المناشدات عشوائياً في مجموعات واتساب وفيسبوك: لا أحد يعرف من يستطيع التبرع فعلاً (هل فصيلته متوافقة؟ هل مضت فترة انتظاره؟)، ولا هل لُبّي الطلب، فتستمر المناشدة بعد اكتمالها، وتكثر المناشدات القديمة أو الوهمية.

## الحل
المستشفى أو بنك الدم **الموثّق** ينشر الطلب من لوحة التحكم. يختار النظام المتبرعين **المتوافقين والمؤهلين والقريبين**، ويرسل لأقرب 20 أولاً ثم 20 آخرين كل 15 دقيقة حتى تكتمل الوحدات. يقبل المتبرع من التطبيق، ويتصل ببنك الدم أو يفتح الخريطة. يؤكد المستشفى التبرع، فيُغلق الطلب تلقائياً عند اكتمال الوحدات، ويُبلَّغ من كان في الطريق بأن الحاجة انتهت.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| المشرف (admin) | لوحة التحكم | توثيق المستشفيات، كل الطلبات، المتبرعون، فترات الانتظار وإعدادات الدفعات، المستخدمون |
| موظف المستشفى (hospital_staff) | لوحة التحكم (+ API) | طلبات مستشفاه فقط: إنشاء، متابعة الردود لحظياً، وصل / تأكيد التبرع / لم يحضر، إلغاء، تسجيل تبرع مباشر |
| المتبرع (donor) | تطبيق Android | التسجيل بالجوال ورمز OTP، فصيلته ومدينته، مفتاح «متاح»، عدّاد الأهلية، الطلبات القريبة المتوافقة، قبول/اعتذار، سجل تبرعاته |

## الميزات
**طلبات موثّقة فقط** — لا يستطيع إنشاء طلب إلا موظف مستشفى وثّقه المشرف (`verified_at`)؛ الطلب من مستشفى غير موثق يُرفض في اللوحة والـAPI والسياسات.

**محرك التوافق** (`BloodCompatibility`):
- الدم الكامل/كريات الحمراء: جدول المواصفة حرفياً (O- يعطي الجميع … AB+ يستقبل من الجميع) — **64 حالة** مختبرة واحدة واحدة.
- البلازما: الجدول العكسي لـABO (AB يعطي الجميع، O يعطي O فقط) وRh غير مؤثر — 64 حالة.
- الصفائح: تطابق ABO، والمستقبل سالب Rh يحتاج متبرعاً سالباً (خيار محافظ) — 64 حالة.

**الأهلية** (`Eligibility`): التاريخ القادم = أقصى (تاريخ كل تبرع مؤكد + فترة انتظار نوعه)، مع تاريخ آخر تبرع يُدخله المتبرع عند التسجيل كنقطة بداية. الفترات **قابلة للتعديل** من الإعدادات (افتراضياً 56 / 7 / 28 يوماً) لأن المعايير تختلف بين الدول.

**المطابقة** (`DonorMatcher`): متوافق + متاح + حساب فعّال + انتهت فترة انتظاره + ضمن نطاقه بالكيلومترات (أو في المدينة نفسها إن لم يشارك موقعاً) — مرتبين **بالمسافة ثم الأقدم تبرعاً**. لا يُشعر المتبرع مرتين بالطلب نفسه (`request_notifications`).

**الدفعات** (`NotifyNextBatch` + أمر `nabd:tick` كل دقيقة): أول 20 فوراً، ثم 20 بعد كل 15 دقيقة ما دامت الوحدات ناقصة (الحجم والفاصل من الإعدادات)، وإنهاء الطلبات المنتهية الصلاحية تلقائياً.

**الإغلاق التلقائي** (`RecordDonation` + `CloseRequest`): كل تأكيد تبرع يضيف وحدة؛ عند الاكتمال يصبح الطلب «مكتمل» ويُرسل لمن قبل ولم يصل إشعار شكر بأن الحاجة انتهت. الأمر نفسه عند الإلغاء أو انتهاء الصلاحية.

**الخصوصية:** لا بيانات صحية سوى الفصيلة وتواريخ التبرع (اختبار يتحقق من أعمدة الجداول)؛ المريض بحرفين فقط؛ موقع المتبرع مقرّب لنحو 1 كم ولا يظهر لأحد؛ رقم المتبرع لا يظهر للمستشفى إلا بعد قبوله الطلب، ويُخفى إن اعتذر.

**لوحة التحكم (Filament 5، عربية RTL):**
- الرئيسية: طلبات مفتوحة (الحرجة والوحدات الناقصة)، متوسط زمن التلبية (90 يوماً)، المتبرعون المتاحون والمؤهلون، تبرعات آخر 30 يوماً، رسم **الطلبات المفتوحة حسب الفصيلة** ورسم **المتبرعين المؤهلين حسب الفصيلة**.
- طلبات الدم: قائمة بفلاتر، نموذج طلب جديد (حرفا المريض فقط)، وصفحة **متابعة الردود** تتحدث كل 10 ثوانٍ مع أزرار وصل / تأكيد التبرع / لم يحضر، و«إشعار الدفعة التالية الآن» و«إلغاء الطلب».
- المتبرعون (مع حالة الأهلية)، المستشفيات (زر توثيق)، التبرعات (وتسجيل تبرع مباشر)، الإعدادات، المستخدمون.

**تطبيق المتبرع (Flutter):** دخول بالجوال ورمز OTP (`123456` في التجريبي) · تسجيل بشبكة 8 أزرار للفصيلة · الرئيسية: **دائرة عد تنازلي** لأيام الانتظار + مفتاح «متاح» + أقرب الطلبات · الطلبات القريبة المتوافقة (المستشفى، الفصيلة، الإلحاح بأيقونة ونص، الوحدات المتبقية، المسافة) · تفاصيل الطلب: سأتبرع / لا أستطيع الآن، اتصل ببنك الدم، الخريطة · تبرعاتي مع شارة «حتى N أرواح» · الإشعارات (polling) · عربي/إنجليزي، فاتح/داكن.

## لقطات الشاشة
| | |
|---|---|
| ![الرئيسية](screenshots/dashboard-home.png) لوحة التحكم | ![متابعة الردود](screenshots/dashboard-request-live.png) متابعة ردود طلب |
| ![الطلبات](screenshots/dashboard-requests.png) طلبات الدم | ![طلب جديد](screenshots/dashboard-new-request.png) طلب جديد |
| ![المستشفيات](screenshots/dashboard-hospitals.png) المستشفيات والتوثيق | ![الإعدادات](screenshots/dashboard-settings.png) فترات الانتظار |

| | | | | |
|---|---|---|---|---|
| ![](screenshots/app-home.png) الرئيسية | ![](screenshots/app-requests.png) الطلبات | ![](screenshots/app-request-detail.png) التفاصيل | ![](screenshots/app-register.png) التسجيل | ![](screenshots/app-donations.png) تبرعاتي |

لقطات اللوحة مأخوذة بمتصفح (Playwright) من الخادم المحلي مع البيانات التجريبية. لقطات التطبيق مرسومة بمحرك Flutter نفسه داخل اختبار (`test/screenshots`) بخط Cairo وبيانات وهمية — ليست من جهاز حقيقي (لا يوجد Android SDK في بيئة البناء).

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخادم | Laravel 13 · Sanctum · spatie/permission · activitylog · Scramble (OpenAPI) |
| اللوحة | Filament 5 (Livewire 4) |
| التطبيق | Flutter 3.50 · Riverpod 3 · go_router · dio · flutter_secure_storage · geolocator · url_launcher |
| قاعدة البيانات | MySQL 8 (SQLite للاختبارات) |

```mermaid
flowchart LR
  H[موظف مستشفى موثّق] -- Filament / API --> C[CreateBloodRequest]
  C --> M[DonorMatcher: توافق + أهلية + نطاق]
  M --> N[NotifyNextBatch: 20 ثم 20 كل 15 د]
  N --> DBN[(إشعارات قاعدة البيانات)]
  N -. queue .-> FCM[(Firebase)]
  FCM -.-> APP
  DBN -. polling .-> APP[تطبيق المتبرع]
  APP -- قبول --> R[RespondToRequest]
  H -- وصل / تأكيد --> D[RecordDonation]
  D -- اكتملت الوحدات --> X[CloseRequest: fulfilled + شكر لمن في الطريق]
  T[nabd:tick كل دقيقة] --> N
  T --> E[انتهاء الصلاحية]
```

## التشغيل السريع
```bash
cd backend && cp .env.example .env && composer install && php artisan key:generate
# SQLite: DB_CONNECTION=sqlite و DB_DATABASE=مسار مطلق لملف موجود
php artisan migrate --seed && php artisan filament:assets
php artisan serve            # اللوحة http://localhost:8000/admin  ·  php artisan schedule:work للدفعات
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
مع Docker: `docker compose up` (Laravel + MySQL + الطابور + المجدول + Mailpit) — لم يُجرب في بيئة البناء. التفاصيل في [docs/SETUP.md](docs/SETUP.md).

### حسابات التجربة (كلمة المرور `password`)
| الدور | الجوال | ملاحظة |
|---|---|---|
| مشرف | 0590000001 | كل شيء |
| موظف مستشفى | 0590000002 | «مستشفى الأمل التجريبي» (موثّق) |
| موظفو المستشفيات الأخرى | 0590000003 – 0590000005 | موثّقة |
| موظف مستشفى غير موثّق | 0590000006 | لا يستطيع نشر طلبات |
| متبرع (التطبيق) | 0599000001 | رمز OTP `123456` · فصيلة O+ في غزة، مؤهل الآن، له تبرعان |

البيانات التجريبية خيالية بالكامل: 5 مستشفيات (4 موثّقة)، 300 متبرع بتوزيع فصائل واقعي وتاريخ تبرعات، 40 طلباً (14 مفتوحاً أُرسلت دفعاتها فعلياً، 16 مكتملاً، 6 منتهياً، 4 ملغى).

## الاختبارات
```bash
cd backend && php artisan test        # 301 اختبار Pest · 593 تحققاً
vendor/bin/pint --test                # نمط الكود
cd ../mobile && flutter analyze && flutter test   # 0 مشاكل · 27 اختباراً
```
تشمل: 3 × 64 حالة توافق، الأهلية وفترات الانتظار، المطابقة (النطاق، المدينة، الترتيب، الإتاحة)، الدفعات عبر `nabd:tick`، الإغلاق التلقائي والإلغاء والانتهاء، كل نقاط الـAPI مع الصلاحيات والتحقق والـidempotency، سياسات كل دور، صفحات اللوحة وإجراءاتها، ومعايير القبول الأربعة.

## خارطة الطريق
- رسائل SMS حقيقية لرمز OTP. (إشعارات الجوال جاهزة وتنتظر حساب Firebase: `docs/PUSH.ar.md`)
- حملات تبرع مجدولة (أيام تبرع جماعي) وتذكير المتبرع عند انتهاء فترة انتظاره.
- تقارير لوزارة الصحة/بنوك الدم (تصدير CSV)، ومخزون الوحدات لكل بنك دم.
- شارات وإنجازات للمتبرعين المنتظمين، ودعوة الأصدقاء.

## الإسناد
- خط Cairo — SIL Open Font License 1.1 (`brand/fonts/OFL-Cairo.txt`)، من حزمة `@fontsource/cairo`.
- أيقونات Heroicons (MIT) في اللوحة وMaterial Symbols (Apache 2.0) في التطبيق.

---

<a id="english"></a>
## English

**Nabd — your pulse saves a life.** A blood-donor network for emergency requests: **verified** requests from approved hospitals only, a real **compatibility engine** for blood types and components, **eligibility** from the last donation, **batched** notifications and **automatic closing** when the units are in.

> Nabd is a coordination tool. Eligibility rules are guidance; the blood bank decides after screening.

### Problem
Appeals for blood spread randomly across WhatsApp and Facebook groups. Nobody knows who can actually donate (compatible type? waiting period over?) or whether the need was met, so appeals keep circulating after they are filled, and stale or fake appeals are common.

### Solution
A **verified** hospital or blood bank publishes the request from the dashboard. Nabd selects **compatible, eligible, nearby** donors and notifies the nearest 20, then 20 more every 15 minutes until the units are complete. Donors accept in the app, call the blood bank or open the map. The hospital confirms each donation; when the units are complete the request closes automatically and donors still on their way are told the need is over.

### Who
| Role | Where | What |
|---|---|---|
| admin | Dashboard | Verify hospitals, all requests, donors, waiting periods and batch settings, users |
| hospital_staff | Dashboard (+ API) | Their hospital's requests: create, live response board, arrived / confirm donation / no-show, cancel, walk-in donations |
| donor | Android app | Phone + OTP sign-in, blood type and city, "available" switch, eligibility countdown, nearby compatible requests, accept/decline, donation history |

### Features
- **Verified requests only** (`verified_at`), enforced by the action, the policy and the API.
- **Compatibility**: whole blood follows the spec's red-cell table (64 cases tested one by one); plasma uses the reversed ABO table; platelets require ABO-identical and Rh-negative recipients need Rh-negative donors — 3 × 64 tested cases.
- **Eligibility**: next date = latest (confirmed donation date + waiting days of its component), with the self-reported last donation as a baseline. Waiting days are **editable** (default 56 / 7 / 28).
- **Matching**: compatible + available + active account + waiting period over + within the donor's radius (or the same city without a location), ordered by distance then the oldest last donation; never notified twice.
- **Batches**: first 20 immediately, next 20 every 15 minutes while units are missing (`nabd:tick` every minute also expires overdue requests).
- **Auto-close**: each confirmed donation adds a unit; at completion the request is fulfilled and pending donors get a thank-you "no longer needed" notice (same on cancel/expiry).
- **Privacy**: no health data beyond the blood type and donation dates (a test checks the table columns); patient initials only; donor location rounded to ~1 km and never shown; the donor's phone is visible to the hospital only after they accept.
- **Dashboard** (Filament 5, Arabic RTL): stats, open requests by blood type, eligible donors by blood type, average time to fulfil; requests with a **live response board** (10 s polling); donors, hospitals (verify), donations (walk-in), settings, users.
- **Donor app** (Flutter): OTP sign-in, 8-button blood type grid, **countdown circle**, availability switch, nearby requests, accept / call / map, donation history with an "up to N lives" badge, polled in-app notifications, Arabic/English, light/dark.

### Quick start
```bash
cd backend && cp .env.example .env && composer install && php artisan key:generate
php artisan migrate --seed && php artisan filament:assets && php artisan serve
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
Demo accounts (password `password`): admin 0590000001 · hospital staff 0590000002 (verified) · staff of the unverified hospital 0590000006 · donor 0599000001 (OTP `123456`). All seed data is fictional.

### Tests
Backend: **301 Pest tests / 593 assertions**, Pint clean. Mobile: `flutter analyze` 0 issues, **27 tests**.

### Roadmap
A real SMS gateway for OTP (phone push is built and waits for the owner's Firebase account, see `docs/PUSH.ar.md`), scheduled donation drives and "you can donate again" reminders, CSV reports for health authorities, per-blood-bank unit stock, donor achievements.

### Credits
Cairo font (SIL OFL 1.1), Heroicons (MIT), Material Symbols (Apache 2.0). License: MIT.
