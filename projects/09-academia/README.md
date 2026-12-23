<p align="center"><img src="brand/logo.svg" alt="أكاديمية" height="96"></p>

<h3 align="center">أكاديمية — حضورٌ موثّق وشهادةٌ تُصدَّق</h3>
<p align="center">إدارة مراكز التدريب: الدورات والمجموعات والتسجيل والأقساط، <b>حضور برمز QR متغير</b> يُعرض على شاشة القاعة ويتجدد كل 30 ثانية، و<b>شهادات قابلة للتحقق</b> برقم تسلسلي وصفحة تحقق عامة.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-183%20backend%20%C2%B7%2037%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-3730A3">
</p>

> **[English version below ↓](#english)**

## المشكلة
مراكز الدورات الصغيرة والمتوسطة تسجّل الطلاب والرسوم والحضور في دفاتر وجداول، وتتابع الأقساط بالذاكرة ومجموعات واتساب، وتصدر شهادات ورقية يسهل تزويرها. كشف الحضور الورقي يُوقَّع عن الغائب، وصورة رمز QR ثابت تُرسل للزملاء في البيت.

## الحل
نظام واحد خفيف بالعربية: لوحة تحكم للإدارة والتسجيل والمدربين، تطبيق Android للطالب والمدرب، وصفحات عامة للكتالوج والتحقق من الشهادات.
- **الحضور:** المدرب يفتح الجلسة ← شاشة القاعة تعرض QR موقّعاً بـHMAC يتجدد كل 30 ثانية ← الطالب يمسحه من تطبيقه ← السيرفر يتحقق من التوقيع والصلاحية والتسجيل ← حضور واحد فقط لكل جلسة.
- **الشهادات:** إصدار جماعي للمؤهلين فقط (حضور ≥ الحد، درجة ≥ الحد، الأقساط مسددة) مع سبب الاستبعاد لكل طالب، PDF أفقي بخط Amiri وQR يفتح `/verify/{token}`، والإلغاء يظهر فوراً.
- **الأقساط:** خطط دفع كامل/أقساط شهرية، إيصالات متسلسلة، وقائمة «مستحقة خلال 3 أيام + متأخرة» بأزرار واتساب.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| المدير (admin) | لوحة التحكم | كل شيء: الدورات، المجموعات، المدربون، القاعات، المستخدمون، إلغاء الشهادات |
| المسجّل (registrar) | لوحة التحكم | الطلاب وتفعيل حساب التطبيق، التسجيلات، الأقساط والتحصيل والتذكير، طلبات التسجيل المبدئي، إصدار الشهادات |
| المدرب (trainer) | لوحة التحكم + التطبيق | مجموعاته فقط: فتح الجلسة، شاشة QR، الحضور اليدوي، التقييمات والدرجات |
| الطالب (student) | التطبيق | الجلسة القادمة وزر المسح، جدولي، دوراتي ونسبة حضوري، مدفوعاتي، شهاداتي، الكتالوج |
| الزائر | صفحات عامة | كتالوج الدورات + تسجيل مبدئي، التحقق من شهادة |

## الميزات
**حضور QR متغير (زاويتنا الأولى)** — `ACA1.<session>.<exp>.<nonce>.<HMAC-SHA256>`:
- شاشة القاعة (`/live/{session}`) تطلب حمولة جديدة كل 30 ثانية، وكل حمولة صالحة 45 ثانية (30 + سماح 15 ث للشبكات الضعيفة)، مع عداد الحاضرين وآخر الواصلين لحظياً.
- السيرفر يرفض: الحمولة المعدّلة أو المزوّرة، المنتهية، الجلسة غير المفتوحة، الطالب غير المسجل أو المنسحب. قيد فريد `(session, student)` يمنع الحضور المزدوج حتى مع مسحين متزامنين.
- مسح بعد 15 دقيقة من البداية = «متأخر». إغلاق الجلسة يسجّل الغائبين تلقائياً. المدرب يصحّح يدوياً (حاضر/متأخر/غائب/معذور).

**شهادات قابلة للتحقق (زاويتنا الثانية):**
- رقم تسلسلي سنوي `ACA-2026-000123` ورمز تحقق عشوائي (40 حرفاً).
- PDF أفقي A4 بخط **Amiri** (نسخة متوافقة مع mPDF، انظر الإسناد) وخط IBM Plex Sans Arabic، مع QR للتحقق؛ الشهادة الملغاة تُطبع بختم «ملغاة».
- صفحة تحقق عامة: الاسم، الدورة، الساعات، تاريخ الإصدار، الحالة (صالحة/ملغاة مع تاريخ الإلغاء).

**الأقساط والتذكير (زاويتنا الثالثة):** تقسيم السعر بعد الخصم إلى 2–12 قسطاً شهرياً (الباقي على القسط الأول، تواريخ لا تتجاوز آخر الشهر)، إيصال `RC-2026-000045`، سعر صرف إلى الشيكل محفوظ لحظة الدفع (ILS/USD/JOD)، وقائمة تذكير بشارة عدد في القائمة الجانبية وزر `wa.me` برسالة عربية جاهزة (خلف واجهة `MessagingChannel` لإضافة WhatsApp Cloud API لاحقاً).

**لوحة التحكم (Filament 5، عربية RTL):**
- الرئيسية: طلاب نشطون، إيراد الشهر بالشيكل، أقساط متأخرة، جلسات اليوم، **نسبة الحضور لكل مجموعة جارية**، مجموعات تبدأ قريباً، أقساط تحتاج تذكيراً (مع أزرار التذكير والدفع).
- الدورات (شروط الشهادة لكل دورة)، المجموعات (الجدول الأسبوعي ← توليد الجلسات تلقائياً، الجلسات، قائمة الطلاب بنسبهم وأهليتهم، التقييمات، إصدار جماعي)، **التقويم الأسبوعي** (السبت ← الجمعة)، **الحضور المباشر**، صفحة حضور الجلسة، **دفتر الدرجات** (شبكة طلاب × تقييمات، الدرجة النهائية الموزونة)، الطلاب (تفعيل حساب التطبيق بكلمة مرور مؤقتة عبر واتساب)، التسجيلات، الأقساط، الشهادات (PDF، صفحة التحقق، إلغاء بسبب)، طلبات التسجيل المبدئي (تحويل إلى تسجيل)، المدربون، القاعات، المستخدمون.
- صلاحيات لكل دور، والمدرب يرى مجموعاته فقط في كل مكان. سجل تدقيق (activitylog) لكل تعديل.

**صفحات عامة:** `/courses` (كتالوج بتصنيفات) · `/courses/{slug}` (تفاصيل + نموذج تسجيل مبدئي مع honeypot وحد للطلبات) · `/verify/{token}`. خفيفة (CSS داخلي، بلا JavaScript).

**التطبيق (Flutter):** دخول بالهاتف وكلمة المرور. الطالب: الجلسة القادمة + زر مسح كبير (يرفض أي QR غريب على الجهاز قبل الإرسال)، جدولي، دوراتي (شريطا الحضور والدرجة مقابل الحد، وأسباب عدم الأهلية)، مدفوعاتي، شهاداتي (صفحة التحقق، مشاركة الرابط، PDF)، الكتالوج. المدرب: مجموعاتي ← الجلسات والطلاب ← فتح/إغلاق، QR متجدد بملء الشاشة، حضور يدوي. نسخة محفوظة تُعرض عند الانقطاع؛ المسح يحتاج اتصالاً عمداً.

**إشعارات جوال الطالب:** قبل الجلسة بساعة، وعند إلغائها أو تغيير مواعيد المجموعة، وتذكير بموعد القسط بلا مبلغ. تعمل بعد إضافة ملفي Firebase ([docs/PUSH.ar.md](docs/PUSH.ar.md))، ولم يُجرَّب وصولها على جوال حقيقي بعد.

## لقطات الشاشة
| | | |
|---|---|---|
| ![لوحة التحكم](screenshots/dashboard.png) | ![شاشة QR للقاعة](screenshots/qr-display.png) | ![الشهادة](screenshots/certificate.png) |
| لوحة التحكم | شاشة QR للقاعة | الشهادة PDF |
| ![التقويم الأسبوعي](screenshots/calendar.png) | ![الأقساط](screenshots/installments.png) | ![الكتالوج](screenshots/public-catalog.png) |
| التقويم الأسبوعي | الأقساط والتذكير | الكتالوج العام (جوال) |

لقطات أخرى في `screenshots/` (المجموعة، الحضور المباشر، دفتر الدرجات، الشهادات، طلبات التسجيل، شهادة ملغاة). لقطات تطبيق Android لم تُلتقط (لا محاكي في بيئة البناء).

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخادم | Laravel 13 · PHP 8.3 · Sanctum · spatie/permission · spatie/activitylog · Scramble (OpenAPI) |
| اللوحة | Filament 5 (Livewire 4) بهوية أكاديمية |
| PDF | mPDF 8 (تشكيل عربي OTL) + chillerlan/php-qrcode |
| قاعدة البيانات | MySQL 8 (Docker) · SQLite للاختبارات |
| التطبيق | Flutter 3.50 · Riverpod 3 · go_router · dio · mobile_scanner · qr_flutter |

```mermaid
flowchart LR
  T[تطبيق المدرب / اللوحة] -- فتح الجلسة --> API[(Laravel API)]
  S[شاشة القاعة /live] -- كل 30 ث: حمولة موقّعة --> API
  ST[تطبيق الطالب] -- مسح QR --> API
  API -- تحقق HMAC + صلاحية + تسجيل --> DB[(MySQL)]
  V[زائر] -- /verify/token --> API
```

## التشغيل السريع
```bash
cd backend && cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
اللوحة: http://localhost:8000/admin · الكتالوج: http://localhost:8000/courses · التفاصيل في [docs/SETUP.md](docs/SETUP.md).

| الدور | الجوال | كلمة المرور |
|---|---|---|
| المدير | 0590000001 | password |
| المسجّل | 0590000002 | password |
| المدرب (له جلسة اليوم) | 0590000003 | password |
| الطالب (مسجّل في مجموعة جارية، وله شهادة وقسط مستحق خلال يومين) | 0590000004 | password |

البيانات التجريبية خيالية بالكامل: 12 دورة، 6 مدربين، 3 قاعات، 15 مجموعة (6 منتهية، 5 جارية، 4 قادمة)، 250 طالباً، 236 تسجيلاً، ~2,450 سجل حضور، 80 شهادة (2 ملغاة)، 12 طلب تسجيل مبدئي.

## الاختبارات
```bash
cd backend && php artisan test        # 183 اختباراً · 770 تأكيداً
./vendor/bin/pint --test               # نظيف
cd ../mobile && flutter analyze && flutter test   # 0 ملاحظات · 37 اختباراً
```
معايير القبول الأربعة في المواصفة لها اختبارات باسمها في `backend/tests/Feature/AcceptanceCriteriaTest.php` (رفض QR المنتهي والمعدّل، لا حضور مزدوج، «ملغاة» في صفحة التحقق، PDF عربي سليم بخطوط مضمّنة).

## خارطة الطريق
- اختبارات قصيرة داخل التطبيق تُصحَّح آلياً وتدخل في الدرجة.
- إعلانات للمجموعة واستبيان رضا بعد الدورة.
- شارة رقمية (Open Badges) ومشاركة مباشرة على LinkedIn.
- دفع إلكتروني محلي (محافظ فلسطينية) عند توفر واجهات برمجية.
- إرسال التذكير عبر WhatsApp Cloud API بدل الروابط.

## الإسناد
- **Amiri** (The Amiri Project Authors) و**IBM Plex Sans Arabic** (IBM) — رخصة SIL OFL 1.1 (`brand/fonts/OFL-*.txt`). للـPDF نستخدم نسخة معدّلة من Amiri باسم «Amiri PDF» (`brand/scripts/amiri_for_mpdf.py`): تحويل جداول السياق في GSUB إلى صيغة يدعمها mPDF وحذف التنضيد السياقي في GPOS، دون المساس بالتشكيل.
- الأيقونات: Heroicons (اللوحة) و Material Symbols Rounded (التطبيق).

---

<a id="english"></a>
## English

**Academia — verified attendance, verifiable certificates.** A training-center system for Arabic-speaking users: courses and groups, enrollment and installments, **rotating HMAC-signed attendance QR** shown on the hall screen (new payload every 30 s), and **verifiable certificates** with a serial number and a public verification page.

### Problem
Small training centers track enrollment, fees and attendance on paper and spreadsheets, chase installments by memory and WhatsApp groups, and issue paper certificates that are easy to forge. Paper sign-in sheets get signed for absent friends; a static QR can be photographed and shared.

### Solution & audience
One lightweight Arabic-first system: a Filament dashboard (admin, registrar, trainer), an Android app (student, trainer) and public pages (catalog, certificate verification).

| Role | Platform | Does |
|---|---|---|
| admin | dashboard | everything, incl. users, rooms, certificate revocation |
| registrar | dashboard | students and app accounts, enrollments, installments and WhatsApp reminders, pre-registrations, certificate issuing |
| trainer | dashboard + app | own groups only: open/close sessions, QR screen, manual attendance, assessments and grades |
| student | app | next session + big scan button, schedule, my courses and attendance %, payments, certificates, catalog |
| visitor | public pages | course catalog + pre-registration, certificate verification |

### Features
- **Rotating QR attendance:** payload `ACA1.<session>.<exp>.<nonce>.<HMAC-SHA256>`, refreshed every 30 s, valid 45 s. The server rejects tampered/forged, expired, not-open-session and not-enrolled scans; a unique `(session, student)` index prevents double attendance even for concurrent scans. Scans 15+ min after start are "late"; closing a session records absentees; trainers can correct manually.
- **Verifiable certificates:** yearly serial `ACA-2026-000123`, random 40-char token, landscape A4 PDF (Amiri + IBM Plex Sans Arabic, QR to `/verify/{token}`), bulk issuing for eligible students only (attendance ≥ min, grade ≥ min, fees paid) with the reason for every skipped student, revocation with reason shown immediately on the verify page and stamped on the PDF.
- **Installments & reminders:** 2–12 monthly installments, sequential receipts, ILS rate snapshot per payment (ILS/USD/JOD), "due within 3 days + overdue" list with `wa.me` buttons behind a `MessagingChannel` interface.
- **Dashboard:** KPIs (active students, month revenue in ILS, overdue installments, today's sessions), attendance % per running group, groups starting soon, installments to remind; courses, groups (auto-generated sessions), **weekly calendar**, **live attendance**, session roster, **gradebook** (weighted final grade), students, enrollments, installments, certificates, pre-registrations, trainers, rooms, users. Role policies everywhere; audit log.
- **Public pages:** catalog, course page with pre-registration form (honeypot + rate limit), certificate verification. No JavaScript, inline CSS.
- **App (Flutter):** phone + password login; student home with next session and scan button (foreign QR codes are rejected on the device), schedule, courses with attendance/grade meters and certificate blockers, payments, certificates (verify, share, PDF), catalog; trainer groups → sessions/students → open/close, full-screen rotating QR, manual attendance. Read screens keep an offline copy; scanning is online-only by design.
- **Phone notifications (students):** an hour before a session, when it is cancelled or the group's times change, and a reminder of an installment date (never the amount). Off until the owner adds the Firebase files ([docs/PUSH.ar.md](docs/PUSH.ar.md)); delivery to a real phone is not tested yet.

### Screenshots
See the table above and `screenshots/`. Android screenshots were not captured (no emulator in the build environment).

### Stack
Laravel 13 · Filament 5 · Sanctum · spatie/permission · spatie/activitylog · mPDF 8 · chillerlan/php-qrcode · Scramble · MySQL 8 / SQLite · Flutter 3.50 · Riverpod 3 · go_router · dio · mobile_scanner · qr_flutter.

### Quick start
See the commands above (Docker for the backend, `flutter run` for the app) and [docs/SETUP.md](docs/SETUP.md). Demo logins (password `password`): admin `0590000001`, registrar `0590000002`, trainer `0590000003`, student `0590000004`. All seeded people are fictional.

### Tests
Backend: **183 Pest tests, 770 assertions**, Pint clean. Mobile: **37 tests**, `flutter analyze` 0 issues. Each spec acceptance criterion has a named test in `backend/tests/Feature/AcceptanceCriteriaTest.php`.

### Roadmap
In-app quizzes, group announcements and surveys, Open Badges / LinkedIn sharing, local e-wallet payments, WhatsApp Cloud API reminders.

### Attribution
Amiri and IBM Plex Sans Arabic under SIL OFL 1.1. PDFs use "Amiri PDF", a modified Amiri (`brand/scripts/amiri_for_mpdf.py`) whose GSUB context lookups are rewritten in a form mPDF supports and whose GPOS contextual kerning is dropped; shaping is unchanged. Icons: Heroicons, Material Symbols Rounded.

### License
MIT — see [LICENSE](LICENSE).
