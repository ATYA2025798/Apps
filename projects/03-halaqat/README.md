<p align="center"><img src="brand/logo.svg" alt="حلقات" height="96"></p>

<h3 align="center">حلقات — حفظٌ يُرى… ومراجعةٌ لا تُنسى</h3>
<p align="center">نظام لإدارة حلقات ومراكز تحفيظ القرآن: حضور بلمسة، تسجيل التسميع بحساب الصفحات تلقائياً، <b>خريطة المصحف</b> لكل طالب، و<b>محرك مراجعة</b> يقترح ورد اليوم.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-120%20backend%20%C2%B7%2030%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-14532D">
</p>

> **[English version below ↓](#english)**

## المشكلة
المحفّظ يسجّل الحضور والتسميع في دفتر. لا أحد يعرف بدقة أي صفحات يحفظها الطالب فعلاً وأيها ضعفت، والمراجعة عشوائية، وولي الأمر لا يعرف بالغياب إلا متأخراً، والإدارة لا ترى مقارنة بين الحلقات.

## الحل
المعلم يسجّل الحضور بلمسة، ويسجّل التسميع: يختار مثلاً «البقرة 1 – البقرة 141»، فيعرف النظام أنها **الصفحات 2–21** ويحدّث حالة كل صفحة حسب التقدير. الحالة تظهر في **خريطة المصحف** (604 مربعات)، و**ورد المراجعة** اليومي يقترح أقدم الصفحات المستحقة. ولي الأمر يرى الخريطة والسجل، ويصله إشعار عند الغياب. الإدارة ترى مقارنة الحلقات وأكثر الطلاب تقدماً.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| مدير النظام (admin) | لوحة التحكم | كل المراكز والمستخدمين |
| مدير المركز | لوحة التحكم | مركزه: الحلقات والمعلمون والطلاب والتسميع والحضور والتقارير |
| المشرف | لوحة التحكم | يتابع حلقات مركزه ويسجّل الاختبارات |
| المعلم | تطبيق Android | حلقته فقط: حضور، تسميع، ورد المراجعة، ملف الطالب — يعمل بدون إنترنت |
| ولي الأمر | تطبيق Android | أبناؤه فقط: الخريطة، ورد اليوم، السجل، الحضور، الإشعارات |

## الميزات
**محرك المراجعة (قلب النظام):** لكل صفحة محفوظة تاريخ استحقاق = تاريخ آخر تسميع + فترة حسب التقدير: **5 ← 14 يوماً، 4 ← 7، 3 ← 3، 2 فأقل ← يوم واحد وتُعلَّم «ضعيفة»**. ورد اليوم = أقدم الصفحات المستحقة حتى حد خطة الطالب، والضعيفة أولاً عند التساوي. تسميع قديم يصل متأخراً (من جهاز كان بلا إنترنت) لا يطغى على نتيجة أحدث.

**لوحة التحكم (Filament 5، عربية RTL):**
- الرئيسية: حضور اليوم، صفحات محفوظة هذا الشهر، تسميعات اليوم، الطلاب النشطون، **مقارنة الحلقات** (صفحات جديدة، متوسط التقدير، نسبة الحضور)، **أكثر الطلاب تقدماً**، ورسم الصفحات الجديدة يومياً.
- الطلاب: صفحة الطالب فيها **خريطة المصحف** (604 مربعات مرتبة في 30 صفاً بعدد الأجزاء) وسجل التسميع؛ الخطة (حفظ يومي بالأسطر، مراجعة يومية بالصفحات، الاتجاه).
- المحفوظ السابق عند الالتحاق يُعلَّم محفوظاً حسب اتجاه الخطة، مع توزيع تواريخ المراجعة على أسبوعين.
- التسميع: مدى بالسور والآيات مع تحقق فوري من صحة المدى؛ حذف تسميع يعيد بناء الخريطة.
- الحضور مع زر واتساب لولي الأمر عند الغياب، الاختبارات، **تقرير الحلقة** لفترة مع تنزيل PDF عربي.
- صلاحيات حسب المركز، وسجل تدقيق لكل تعديل.

**تطبيق المعلم:** حلقته مع أزرار حضور سريعة و«تسجيل الباقين حاضرين»، شاشة تسميع (نوع، محدد سور بالبحث، أزرار الآيات، «السورة كاملة»، معاينة الصفحات المشمولة، نجوم التقدير، عدّاد الأخطاء)، ورد المراجعة، ملف الطالب، طابور المزامنة. **كل شيء يُحفظ على الجهاز أولاً** ثم يُرفع بدون تكرار.

**تطبيق ولي الأمر:** أبنائي (نسبة المحفوظ من 604)، الخريطة بـ30 جزءاً قابلة للتوسيع، ورد اليوم، السجل، الحضور، إشعارات الغياب.

## لقطات الشاشة
| | |
|---|---|
| ![الرئيسية](screenshots/dashboard-home.png) الرئيسية | ![خريطة المصحف](screenshots/dashboard-student-map.png) صفحة الطالب وخريطة المصحف |
| ![التسميع](screenshots/dashboard-recitations.png) التسميع | ![تقرير الحلقة](screenshots/dashboard-reports.png) تقرير الحلقة |
| ![الطلاب](screenshots/dashboard-students.png) الطلاب | ![تطبيق المعلم](screenshots/app-teacher-circle.png) تطبيق المعلم: الحلقة |

لقطة التطبيق مولَّدة باختبار golden (`mobile/test_screenshots`) وليست من جهاز حقيقي.

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخادم | Laravel 13 · Sanctum · spatie/permission · activitylog · mPDF · Scramble (OpenAPI) |
| اللوحة | Filament 5 (Livewire 4) |
| التطبيق | Flutter 3.50 · Riverpod 3 · go_router · dio · Drift · url_launcher |
| الاختبارات | Pest 4 · flutter_test · mocktail |

```mermaid
flowchart LR
  T[تطبيق المعلم<br/>Drift outbox] -- batch idempotent --> API[/api/v1/]
  P[تطبيق ولي الأمر] --> API
  API --> A[Actions + محرك المراجعة]
  D[لوحة Filament] --> A
  A --> DB[(MySQL)]
  Q[(بيانات Tanzil<br/>114 سورة · 604 صفحة)] --> A
```
التفاصيل: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) · الـAPI: [`docs/API.md`](docs/API.md) · التحليل: [`docs/ANALYSIS.md`](docs/ANALYSIS.md).

## التشغيل السريع
```bash
cd backend && cp .env.example .env   # للتجربة السريعة: DB_CONNECTION=sqlite و DB_DATABASE=<المسار الكامل>/backend/database/database.sqlite
composer install && php artisan key:generate && touch database/database.sqlite
php artisan migrate --seed && php artisan filament:assets && php artisan serve   # البذر يستورد بيانات المصحف (~45 ثانية)
cd ../mobile && flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
| الدور | الجوال | كلمة المرور | أين |
|---|---|---|---|
| مدير النظام | 0590000001 | password | `/admin` |
| مدير مركز النور | 0590000002 | password | `/admin` |
| مشرف مركز النور | 0590000003 | password | `/admin` |
| معلم حلقة أبي بكر | 0590000004 | password | التطبيق |
| ولي أمر (طفلان في حلقة أبي بكر) | 0590000005 | password | التطبيق |

البيانات التجريبية خيالية بالكامل: مركزان، 6 حلقات، 6 معلمين، 90 طالباً بمستويات مختلفة، 60 يوماً من الحضور والتسميع.

## الاختبارات
```bash
cd backend && php artisan test     # 120 اختباراً، 450 تحققاً
cd mobile && flutter test          # 30 اختباراً
```
تغطي: حساب الصفحات (منها «البقرة 1–141 = الصفحات 2–21»)، كل فترات محرك المراجعة، ورد اليوم، الخريطة، الحضور وإشعار الغياب، كل نقاط الـAPI مع الصلاحيات وعدم التكرار، صفحات اللوحة، ومعايير القبول في المواصفة.

## خارطة الطريق
- تسجيل صوتي اختياري لمقاطع التسميع الضعيفة (مضغوط، يُرفع عند توفر الشبكة).
- تشغيل إشعارات الجوال: الكود جاهز وينتظر حساب Firebase (`docs/PUSH.ar.md`).
- لوحة شرف ونجوم تحفيزية للطلاب.
- تطبيق للطالب نفسه لمراجعة ورده.
- استيراد الطلاب من Excel.

## الإسناد
- **بيانات السور والصفحات:** [Tanzil Quran Metadata](https://tanzil.net/docs/Quran_Metadata) — CC BY 3.0، عبر حزمة [quran-meta](https://github.com/quran-center/quran-meta) (MIT). التفاصيل: `backend/database/data/ATTRIBUTION.md`. لا يتضمن المشروع نص القرآن.
- **الخطوط:** Amiri و IBM Plex Sans Arabic — رخصة SIL OFL 1.1 (`brand/fonts/`).
- الرخصة: MIT (`LICENSE`).

---

<a id="english"></a>
## English

**Halaqat — memorization you can see, review you never miss.** A system for Quran memorization circles and centers: one-tap attendance, recitation logging with automatic page calculation, a **mushaf map** per student and a **review engine** that suggests today's review.

### Problem
Teachers log attendance and recitations in paper notebooks. Nobody knows exactly which pages a student holds and which are fading, review is ad hoc, parents learn about absences late, and managers cannot compare circles.

### Solution
The teacher marks attendance with one tap and logs a recitation such as "Al-Baqarah 1 – 141"; the system knows that is **pages 2–21** and updates each page by grade. Status shows on a **604-cell mushaf map**; the daily **review wird** suggests the oldest due pages. Parents see the map and history and get an absence notification. Managers compare circles and see top students.

### Roles
| Role | Platform | Does |
|---|---|---|
| admin | Dashboard | All centers and users |
| center_manager | Dashboard | Own center: circles, teachers, students, recitations, attendance, reports |
| supervisor | Dashboard | Follows own center, records exams |
| teacher | Android app | Own circle only: attendance, recitations, review wird, student file — works offline |
| parent | Android app | Own children only: map, today's wird, history, attendance, notifications |

### Features
- **Review engine:** due = last recited + interval by grade — **5 → 14 days, 4 → 7, 3 → 3, ≤ 2 → 1 day and the page is marked weak**. Today's wird = oldest due pages up to the plan limit, weak first on ties. A late-synced older recitation never overrides a newer result.
- **Dashboard:** attendance today, pages memorized this month, circle comparison, top students, new-pages chart; student page with the 604-cell map; prior memorization seeding; validated ayah ranges; deleting a recitation rebuilds the map; attendance with WhatsApp link; exams; circle report with Arabic PDF; per-center permissions; audit log.
- **Teacher app:** quick attendance + "mark the rest present", recitation screen (type, searchable surah picker, ayah steppers, whole-surah shortcut, covered-pages preview, stars, mistakes counter), review wird, student file, sync queue — offline-first outbox.
- **Parent app:** children with % of 604 pages, expandable 30-juz map, today's wird, history, attendance, absence notifications.

### Stack
Laravel 13 · Filament 5 · Sanctum · spatie/permission · activitylog · mPDF · Scramble — Flutter 3.50 · Riverpod 3 · go_router · dio · Drift — Pest 4 · flutter_test.

### Quick start
See the commands above. Demo logins (password `password`): admin 0590000001, center manager 0590000002, supervisor 0590000003, teacher 0590000004, parent 0590000005. Seed data is fully fictional (2 centers, 6 circles, 6 teachers, 90 students, 60 days).

### Tests
`php artisan test` → 120 tests (450 assertions) · `flutter test` → 30 tests.

### Roadmap
Optional audio clips for weak passages · Firebase push (built, waits for the owner's account: `docs/PUSH.ar.md`) · honor board · student app · Excel import.

### Attribution
Surah/page data: Tanzil Quran Metadata (CC BY 3.0) via quran-meta (MIT); no Quran text is included. Fonts: Amiri, IBM Plex Sans Arabic (SIL OFL 1.1). License: MIT.
