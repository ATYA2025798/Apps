<p align="center"><img src="brand/logo.svg" alt="تكية" height="96"></p>

<h3 align="center">تكية — وجبة لكل بيت… بلا تكرار ولا انتظار</h3>
<p align="center">نظام لإدارة المطابخ الخيرية: دفعات الطبخ، توزيع الوجبات ببطاقات QR بدون إنترنت، المخزون، وتقارير شفافة للمانحين.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-117%20backend%20%C2%B7%2034%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-C2410C">
</p>

> **[English version below ↓](#english)**

## المشكلة
التكايا توزع آلاف الوجبات يومياً من قوائم ورقية: أسر تستلم مرتين وأخرى لا تستلم، لا أحد يعرف كم طُبخ وكم وُزّع وكم تبقى، المخزون الخام مجهول، والمانح لا يرى دليلاً على أين ذهب تبرعه.

## الحل
دفعة طبخ يومية تُوزَّع حصصها على نقاط التوزيع ← الموزّع يمسح بطاقة الأسرة فيظهر **أخضر «استلم 2 حصة»** أو **أحمر «استلم سابقاً 10:42»** — **بدون إنترنت** ← مزامنة لاحقة لا تكرر شيئاً، وإن سجّل جهازان الأسرة نفسها يظهر **تعارض** للمراجعة ولا يُحذف ← إغلاق الدفعة يحسب المطبوخ والموزّع والمتبقي وتكلفة الحصة ← تقرير عام برابط للمانحين **بلا أي بيانات شخصية**.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| المدير | لوحة التحكم | كل شيء + المستخدمون والإعدادات (قاعدة الحصص، أسعار الصرف) |
| مدير المطبخ | لوحة التحكم | الدفعات، الأسر والبطاقات، النقاط، المخزون، المانحون، التعارضات، التقارير |
| الموزّع | تطبيق Android | مسح البطاقات وبحث يدوي في نقطته فقط، يعمل بدون إنترنت |
| المانح | تطبيق Android + صفحة ويب | مجموع تبرعاته والتقارير المنشورة |

## الميزات
**لوحة التحكم (Filament 5، عربية RTL):**
- الرئيسية: مطبوخ/موزّع/متبقٍ اليوم، **حصص اليوم لكل نقطة**، رسم 30 يوماً، تكلفة الحصة، تعارضات وأصناف تحت حد التنبيه.
- **الحصة حسب حجم الأسرة** بقاعدة قابلة للضبط (`3:1,6:2,*:3` = 1–3 أفراد ← حصة، 4–6 ← حصتان، 7+ ← 3).
- **طباعة بطاقات QR** بالجملة PDF A4 (8 بطاقات في الصفحة) بعربية سليمة؛ إعادة إصدار رمز البطاقة الضائعة.
- دفعات الطبخ: تخصيص الحصص على النقاط (لا يتجاوز المطبوخ)، صرف مواد من المخزون، انتقال الحالة planned → cooking → distributing → closed.
- **صفحة التعارضات:** الاستلام الأول والثاني (الوقت، النقطة، الموزع، الجهاز) مع اعتماد/إبطال بملاحظة.
- مخزون كدفتر حركات (شراء، تبرع عيني، استخدام في دفعة، تسوية) مع حد تنبيه.
- تبرعات نقدية بثلاث عملات مع لقطة سعر الصرف، وعينية تدخل المخزون تلقائياً.
- سجل تدقيق لكل تعديل (activitylog).

**تطبيق الموزّع (يعمل بدون إنترنت):** اختيار النقطة، ماسح بملء الشاشة، بحث يدوي، عدّاد الجلسة، طابور المزامنة، شريط عدم الاتصال.

**المانح:** تطبيق بالمجاميع والتقارير + صفحة `/r/{token}` خفيفة للجوال.

## لقطات الشاشة
| | |
|---|---|
| ![الرئيسية](screenshots/dashboard-home.png) الرئيسية | ![الدفعة](screenshots/dashboard-batch-view.png) صفحة الدفعة |
| ![الأسر](screenshots/dashboard-households.png) الأسر وبطاقات QR | ![التعارضات](screenshots/dashboard-conflicts.png) التعارضات |
| ![المخزون](screenshots/dashboard-inventory.png) المخزون | ![التقرير العام](screenshots/public-report-mobile.png) التقرير العام (جوال) |

لقطات تطبيق الجوال: لم تُلتقط (لا يوجد Android SDK في بيئة البناء) — راجع `docs/PLAY_STORE.md`.

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخادم | Laravel 13 · Sanctum · spatie/permission · activitylog · mPDF + php-qrcode |
| اللوحة | Filament 5 (Livewire 4) |
| التطبيق | Flutter 3.50 · Riverpod · go_router · dio · Drift · mobile_scanner |
| الاختبارات | Pest 4 · flutter_test · mocktail |

```mermaid
flowchart LR
  App[تطبيق الموزّع<br/>Drift + مسح QR] -- مزامنة idempotent --> API[/api/v1/]
  API --> Actions[Actions: قواعد العمل]
  Dash[لوحة Filament] --> Actions
  Actions --> DB[(MySQL)]
  Public[/r/token/] --> DB
```
التفاصيل: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) · الـAPI: [`docs/API.md`](docs/API.md).

## التشغيل السريع
```bash
cd backend && cp .env.example .env   # اضبط DB_CONNECTION=sqlite
composer install && php artisan key:generate && touch database/database.sqlite
php artisan migrate --seed && php artisan filament:assets && php artisan serve
cd ../mobile && flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
| الدور | الجوال | كلمة المرور |
|---|---|---|
| المدير | `0590000001` | `password` |
| مدير المطبخ | `0590000002` | `password` |
| موزّع | `0590000003` | `password` |
| موزّع 2 | `0590000005` | `password` |
| مانح | `0590000004` | `password` |

التفاصيل وDocker: [`docs/SETUP.md`](docs/SETUP.md) · النشر: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) · دليل الاستخدام: [`docs/USER_GUIDE.ar.md`](docs/USER_GUIDE.ar.md).

## الاختبارات
- الخادم: `php artisan test` ← **117 اختباراً / 415 تحقق ✔** (قواعد العمل، كل نقطة API، الصلاحيات، صفحات اللوحة، ومعايير القبول الخمسة بأسمائها). `pint --test` نظيف.
- التطبيق: `flutter analyze` ← 0 مشاكل · `flutter test` ← **34 اختباراً ✔** (منطق المسح بدون إنترنت، المزامنة، الشاشات).

## خارطة الطريق
- توزيع الوجبات بالتوصيل لكبار السن وذوي الإعاقة (قائمة توصيل لكل موزع).
- رسائل واتساب للأسر عند بدء التوزيع في نقطتها.
- توقع الكميات من بيانات الحضور (كم نطبخ غداً).
- تقرير PDF للمانح مع الصور، وتعدد المطابخ تحت جهة واحدة.

## الإسناد
خط Tajawal — رخصة SIL Open Font License (`brand/fonts/OFL.txt`). كل البيانات التجريبية خيالية.

---

<a id="english"></a>
# Takiya — A meal for every home, no duplicates, no queues

## Problem
Charity kitchens ("takiya") hand out thousands of meals a day from paper lists: some households receive twice, others not at all; nobody knows how much was cooked, distributed or left; raw stock is unknown; donors see no proof.

## Solution
A daily cooking batch is allocated to distribution points → the distributor scans the household's card and instantly sees **green "gets 2 portions"** or **red "already received 10:42"** — **offline** → idempotent sync later; if two devices served the same household a **conflict** is stored for review, never deleted → closing a batch computes cooked / distributed / remaining / cost per portion → a public link report for donors with **no personal data**.

## Who
| Role | Platform | Does |
|---|---|---|
| Admin | dashboard | everything + users and settings (portion rule, FX rates) |
| Kitchen manager | dashboard | batches, households & cards, points, stock, donors, conflicts, reports |
| Distributor | Android app | scan / manual search at assigned points only, offline |
| Donor | Android app + web page | donation totals and published reports |

## Features
- Dashboard: today's portions per point, 30-day chart, cost per portion, conflicts, low stock.
- **Portions by family size** with a configurable rule; **bulk QR card PDF** (A4, 8 per page, correct Arabic shaping); card reissue.
- Batches: allocations (≤ cooked), stock usage, status flow, closing snapshot; late offline claims accepted and flagged.
- **Conflicts page** comparing both claims (time, point, distributor, device) with approve/void + note.
- Stock ledger with alert thresholds; cash donations in USD/ILS/JOD with rate snapshot; in-kind donations go into stock.
- Distributor app: point picker, full-screen scanner, manual search, session counter, sync queue, offline banner. Donor app: totals and reports.

## Stack
Laravel 13 · Filament 5 · Sanctum · Pest 4 · mPDF · Flutter 3.50 · Riverpod · go_router · dio · Drift · mobile_scanner. See [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) and [`docs/API.md`](docs/API.md).

## Quick start
See the commands above and [`docs/SETUP.md`](docs/SETUP.md). Demo accounts: admin `0590000001`, kitchen manager `0590000002`, distributors `0590000003` / `0590000005`, donor `0590000004` — password `password`.

## Tests
Backend: **117 Pest tests / 415 assertions** passing, Pint clean. Mobile: `flutter analyze` 0 issues, **34 tests** passing. Not run in the build environment: Docker, `flutter build apk` (no Android SDK), the camera scanner on a real device, Larastan.

## Roadmap
Home delivery lists for elderly/disabled households · WhatsApp notice when distribution starts · cooking forecast from attendance · donor PDF with photos · multi-kitchen organisations.

## Credits
Tajawal font — SIL OFL. All seed data is fictional. License: MIT.
