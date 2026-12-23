<p align="center"><img src="brand/logo.svg" alt="كفالة" height="96"></p>

<h3 align="center">كفالة — كفالتك وصلت… وهذا هو الدليل</h3>
<p align="center">نظام لإدارة كفالات الأيتام يوثّق تسليم كل كفالة بفيديو يصل للكافل برابط خاص.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-169%20backend%20%C2%B7%2044%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-0F766E">
</p>

> **[English version below ↓](#english)**

## المشكلة
جمعيات كثيرة تدير كفالات الأيتام على إكسل وواتساب: الوسيط يصوّر الطفل وهو يستلم المبلغ، يرفع الفيديو على Google Drive بإنترنت ضعيف، ثم يُرسل الرابط للكافل يدوياً. الروابط متفرقة، لا شيء يربط الفيديو بالدفعة والشهر، ولا أحد يعرف إن كان الكافل شاهده.

## الحل
**كفالة** يجعل دورة الاستلام جزءاً من النظام:
دفعة من الكافل ← تحويل للشيكل بسعر اليوم وإيصال PDF ← الوسيط يصوّر التسليم ويأخذ توقيع ولي الأمر **بدون إنترنت** ← رفع الفيديو بقطع 2MB **يكمل من حيث انقطع** (tus) ← الموظف يراجع ويعتمد ← رابط خاص غير قابل للتخمين يُرسل للكافل عبر واتساب ← نسجّل أول مشاهدة.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| مدير الجمعية | لوحة التحكم | كل شيء + المستخدمون وأسعار الصرف والإعدادات |
| موظف الكفالات | لوحة التحكم | الأيتام والأولياء والكفلاء والكفالات والدفعات ومراجعة الفيديوهات |
| الوسيط الميداني | تطبيق Android | جلسات التسليم، الفيديو، التوقيع، تحديثات الأيتام المسندين له فقط |
| الكافل | تطبيق Android + صفحة ويب | كفالاته، فيديوهات التسليم، الإيصالات، التقارير الفصلية — بياناته فقط |

## الميزات
**لوحة التحكم (Filament 5، عربية RTL):**
- عدادات: أيتام بانتظار كفالة، كفالات نشطة، تسليمات الشهر (مكتمل/متبقٍ)، فيديوهات بانتظار المراجعة، كفلاء لم يشاهدوا.
- ملف اليتيم: وثائق، تحديثات، كفالات، **مستوى خصوصية** (كامل / الأحرف الأولى / إخفاء الوجه).
- كفالة مشتركة بالنسب (لا تتجاوز 100٪)، إيقاف/استئناف/إنهاء مع تحديث حالة اليتيم تلقائياً.
- دفعات بالدولار/الدينار/الشيكل مع **لقطة سعر الصرف** وإيصال PDF عربي.
- **مراجعة التسليم:** مشغّل فيديو، توقيع ولي الأمر، اعتماد/رفض بسبب، زر **إرسال واتساب** برسالة جاهزة (wa.me).
- تقارير فصلية PDF تلقائية (مجدولة) + سجل تدقيق لكل تعديل.

**تطبيق الوسيط (يعمل بدون إنترنت):**
- مستحقات الشهر من قاعدة محلية (Drift)، جلسة تسليم، تصوير بعداد وقت (حد 3 دقائق)، توقيع على الشاشة.
- **طابور الرفع:** ضغط 720p ← tus بقطع 2MB ← يستأنف بعد انقطاع الشبكة أو إعادة تشغيل التطبيق، مع نسبة التقدم وإعادة المحاولة.
- Outbox بترتيب صارم ومفاتيح idempotency من الجوال (`client_uuid`).

**تطبيق الكافل + الصفحة العامة:**
- بطاقة اليتيم حسب مستوى الخصوصية، خط زمني للتسليمات مع مشغّل فيديو، الإيصالات والتقارير PDF، آخر الأخبار.
- صفحة `/v/{token}` خفيفة بدون تسجيل دخول، تسجّل أول مشاهدة وعدد المشاهدات، وتنتهي صلاحيتها حسب الإعدادات.

## لقطات الشاشة
| | |
|---|---|
| ![الرئيسية](screenshots/dashboard-home.png) لوحة التحكم | ![مراجعة](screenshots/dashboard-delivery-review.png) مراجعة تسليم |
| ![طابور](screenshots/dashboard-review-queue.png) طابور المراجعة | ![الصفحة العامة](screenshots/share-page-mobile.png) صفحة الكافل |
| ![كفالة جديدة](screenshots/dashboard-new-sponsorship.png) كفالة جديدة | ![الدفعات](screenshots/dashboard-payments.png) الدفعات |

لقطات تطبيق Flutter لم تُلتقط في بيئة البناء (لا يوجد Android SDK/محاكٍ) — انظر `screenshots/README.md`.

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخادم | Laravel 13.48 · PHP 8.3 · Sanctum · spatie/permission · spatie/activitylog |
| اللوحة | Filament 5.12 (Livewire 4) بهوية كفالة وخط IBM Plex Sans Arabic محلي |
| PDF | mPDF 8 مع تشكيل عربي (OTL) |
| الرفع | خادم tus 1.0.0 مدمج (creation + termination) |
| الجوال | Flutter 3.50 · Riverpod 3 · go_router · dio · Drift · camera · signature · video_player · video_compress |
| الاختبارات | Pest 4 (169 اختباراً) · flutter_test (44 اختباراً) |

```mermaid
flowchart LR
  A[تطبيق الوسيط<br/>Drift + Outbox] -- JSON idempotent --> API[(Laravel API v1)]
  A -- tus 2MB chunks --> TUS[tus /uploads/tus] --> ST[(تخزين خاص)]
  API --> DB[(MySQL)]
  F[لوحة Filament] --> DB
  F -- wa.me --> W[واتساب الكافل]
  W --> P[/v/token صفحة عامة/] --> ST
  S[تطبيق الكافل] --> API
```

## التشغيل السريع
```bash
cd projects/01-kafala/backend
cp .env.example .env && composer install && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed   # أو: docker compose up --build
php artisan serve                                               # http://localhost:8000/admin
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # لم يُجرب في بيئة البناء (لا محاكٍ)
```
(لتشغيل SQLite محلياً اضبط `DB_CONNECTION=sqlite` واحذف سطر `DB_DATABASE` من `.env` ليُستخدم `database/database.sqlite`؛ التفاصيل في [docs/SETUP.md](docs/SETUP.md).)

**حسابات التجربة** (كلمة المرور لجميعها: `password`):
| الدور | الهاتف |
|---|---|
| مدير الجمعية | `0590000001` |
| موظفة الكفالات | `0590000002` |
| الوسيط الميداني | `0590000003` (ووسيط ثانٍ `0590000005`) |
| الكافل | `0590000004` |

البيانات التجريبية وهمية بالكامل: 30 يتيماً، 20 ولي أمر، 15 كافلاً، 25 كفالة (3 مشتركة)، دفعات 3 أشهر، تسليمات بكل الحالات، وفيديو عينة مولّد بـ ffmpeg.

## الاختبارات
```bash
cd backend && ./vendor/bin/pest          # 169 اختباراً، 1489 تأكيداً — منها اختبار رفع 50MB مع انقطاع واستئناف
cd mobile && flutter analyze && flutter test   # 0 مشاكل · 44 اختباراً
```
كل معيار قبول في المواصفة له اختبار باسمه في `backend/tests/Feature/Acceptance/AcceptanceCriteriaTest.php` (AC1–AC6).

## خارطة الطريق
- سائق WhatsApp Cloud API خلف واجهة `MessagingChannel` (إرسال تلقائي بدلاً من wa.me).
- تشغيل إشعارات جوال الكافل عند اعتماد فيديو جديد: جاهزة وتنتظر ملفات Firebase (`docs/PUSH.ar.md`).
- طمس الوجوه تلقائياً في الفيديو عند مستوى "إخفاء الوجه".
- بصمة الإبهام كبديل للتوقيع، وموقع GPS اختياري للتسليم.
- بوابة دفع إلكتروني للكافل.

## الإسناد والترخيص
- خط IBM Plex Sans Arabic — رخصة SIL OFL 1.1 (`brand/fonts/OFL.txt`).
- الكود مرخّص MIT (`LICENSE`).

---

<a id="english"></a>
## English

**Kafala** — *Your sponsorship arrived — here is the proof.* An orphan-sponsorship system for Arabic-speaking charities that documents every hand-over with a video the sponsor receives through a private link.

**Problem.** Charities run sponsorships on spreadsheets and WhatsApp. Field agents film the child receiving the money, struggle to upload over weak internet, then paste Google Drive links by hand. Nothing links the video to the payment and month, and nobody knows whether the sponsor watched it.

**Solution.** The delivery cycle lives inside the system: sponsor payment → converted to ILS with the day's rate + Arabic PDF receipt → the agent films the hand-over and captures the guardian's signature **offline** → the video uploads in 2MB chunks and **resumes after a drop** (tus) → an officer reviews and approves → an unguessable link is sent to the sponsor over WhatsApp → the first view is recorded.

**Who.** Admin and sponsorship officer (Filament dashboard), field agent (Android, offline-first, only assigned orphans), sponsor (Android + public page, only their own data).

**Features.** Dashboard counters; orphan profiles with documents, updates and a **privacy level** (full / initials / hide face); shared sponsorships by percentage; multi-currency payments with an exchange-rate snapshot; delivery review with video player, signature, approve/reject and a pre-filled WhatsApp button; scheduled quarterly PDF reports; audit log. Agent app: Drift-backed due list, in-app recorder with a 3-minute limit, signature pad, upload queue (720p compression → resumable tus → attach) and an ordered, idempotent outbox. Sponsor app: privacy-filtered orphan card, delivery timeline with video, receipts and reports; the phone rings when a new video is approved, once the owner adds a Firebase account (`docs/PUSH.ar.md`).

**Screenshots.** See the table above (`screenshots/`). Flutter screenshots were not captured (no Android SDK in the build environment).

**Stack.** Laravel 13 · Filament 5 · Sanctum · spatie permission/activitylog · mPDF · built-in tus 1.0.0 server · Flutter 3.50 · Riverpod 3 · go_router · dio · Drift.

**Quick start.** See the five commands above and [docs/SETUP.md](docs/SETUP.md). Demo accounts: admin `0590000001`, officer `0590000002`, agent `0590000003` / `0590000005`, sponsor `0590000004` — password `password`. All seed data is fictional.

**Tests.** Backend: `./vendor/bin/pest` → 169 tests, 1489 assertions (includes a 50MB upload interrupted mid-chunk and resumed). Mobile: `flutter analyze` → 0 issues, `flutter test` → 44 tests. Each acceptance criterion (AC1–AC6) has a named test.

**Roadmap.** WhatsApp Cloud API driver, automatic face blurring, thumbprint/GPS on delivery, online payments.

**Credits & license.** IBM Plex Sans Arabic (SIL OFL 1.1). Code under MIT.
