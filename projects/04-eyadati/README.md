<p align="center"><img src="brand/logo.svg" alt="عيادتي" height="96"></p>

<h3 align="center">عيادتي — موعدك ودورك… أمام عينيك</h3>
<p align="center">مواعيد وطابور مباشر للعيادات الصغيرة: <b>طابور موحّد</b> يدمج أصحاب المواعيد والحضور المباشر بعدل، <b>شاشة تلفاز</b> تنادي الأرقام بصوت عربي، و<b>حجز بلا تطبيق</b> عبر رابط.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Reverb" src="https://img.shields.io/badge/Reverb-WebSockets-0369A1">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-105%20backend%20%C2%B7%2023%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-0369A1">
</p>

> **[English version below ↓](#english)**
>
> **لا سجلات طبية:** النظام يخزّن المواعيد والطابور وبيانات التواصل فقط (الاسم، الجوال، سنة الميلاد اختيارياً).

## المشكلة
العيادة الخاصة الصغيرة تعمل غالباً بالحضور المباشر: المريض ينتظر ساعات لا يعرف كم بقي قبله، والسكرتيرة ترد على الهاتف طوال اليوم لتجيب «متى دوري؟». ومن حجز موعداً يتفاجأ بأن الحضور المباشر سبقه، أو العكس.

## الحل
طابور واحد لكل طبيب يجمع أصحاب المواعيد (بترتيب وقت الموعد) والحضور المباشر (بترتيب الوصول) بخوارزمية معلنة. الطبيب يضغط **«التالي»** فيُنادى الرقم على **شاشة الصالة** بصوت عربي، ويتحدث **تطبيق المريض** و**رابط الحجز** لحظياً: رقمك، الرقم الحالي، كم قبلك، والوقت التقديري.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| مدير العيادة (clinic_admin) | لوحة التحكم | الأطباء والجداول، قواعد الطابور، المستخدمون، كل ما يفعله الاستقبال |
| الاستقبال (receptionist) | لوحة التحكم | لوحة الطابور، تسجيل الحضور، الحضور المباشر، الحجز الهاتفي، الإلغاء، تذكير واتساب، الإجازات والتأخير |
| الطبيب (doctor) | التطبيق + لوحة الطابور (عموده فقط) | زر «التالي» كبير، بدء الكشف، لم يحضر، إعادة النداء |
| المريض (patient) | التطبيق (دخول OTP) أو رابط ويب بلا حساب | حجز، إلغاء، تذكرتي، مواعيدي |

## الميزات
**الطابور الموحّد (قلب النظام)** — دالة نقية `QueueOrder` يُعاد حسابها عند كل تغيير:
1. من قدّمه الاستقبال («تقديم للدور التالي») أولاً.
2. أصحاب المواعيد بترتيب **وقت الموعد**؛ من وصل متأخراً أكثر من مهلة التأخير (افتراضي 15 د) يُرتَّب **كحضور مباشر** بوقت وصوله.
3. الحضور المباشر بترتيب الوصول، ويدخل **بعد كل N مواعيد** (افتراضي 2، قابل للضبط)، ويملأ **الفراغ** إذا كان الموعد التالي لم يحن بعد (ساعة محاكاة: الآن + k × متوسط الزيارة).
4. قاعدة N عادلة عبر النداءات (يُحسب كم موعداً نودي منذ آخر حضور مباشر).

**الوقت التقديري** = عدد من قبلك (والحالي يُعدّ واحداً) × متوسط آخر 10 زيارات فعلية لهذا الطبيب (من بدء الكشف حتى انتهائه)، وإلا القيمة الافتراضية للعيادة.

**حالات التذكرة:** بالانتظار → منادى → في الكشف → انتهى. النداء بلا بدء خلال 10 دقائق ← **تخطّي تلقائي** (أمر مجدول كل دقيقة) مع إمكانية **الإرجاع** إلى أول الطابور.

**لا حجز مزدوج:** قفل صف الطبيب أثناء الحجز + عمود `slot_key` فريد (طبيب:تاريخ:وقت) يُفرَّغ عند الإلغاء. سباق خاسر يتحول إلى رسالة «سبقك أحد إلى هذا الموعد». الحجز من التطبيق idempotent بـ`client_uuid`.

**لوحة التحكم (Filament 5، عربية RTL):**
- الرئيسية: مرضى اليوم، متوسط الانتظار اليوم، نسبة عدم الحضور (30 يوماً)، مواعيد اليوم، **أوقات الذروة**، الزيارات يومياً (موعد/مباشر).
- **لوحة الطابور:** عمود لكل طبيب (الحالي، بالانتظار بالترتيب المدموج مع الوقت التقديري ووسوم «متأخر/مباشر/مُقدَّم»، تم تخطيهم مع «إرجاع»، المنتهون)، أزرار التالي/بدء/لم يحضر/إعادة النداء/إنهاء، تسجيل حضور، حضور مباشر. تتحدث كل 5 ثوانٍ.
- المواعيد (اليوم افتراضياً، فلاتر الطبيب والحالة والمصدر والفترة): حجز هاتفي بخانات حقيقية، تسجيل حضور، إلغاء بسبب، **تذكير واتساب** (`wa.me` بنص عربي جاهز ورابط المتابعة).
- الأطباء والجداول: الجدول الأسبوعي (يوم، من، إلى، طول الموعد، سعة الحضور المباشر) والاستثناءات (إجازة، تأخير بالدقائق، ساعات خاصة).
- المرضى، المستخدمون، إعدادات العيادة (N، مهلة التأخير، مهلة عدم الحضور، نافذة الحجز، رابط الحجز، رابط شاشة التلفاز وتغيير مفتاحها).
- صلاحيات لكل دور وعزل كامل بين العيادات، وسجل تدقيق لكل تعديل.

**صفحات عامة بلا دخول:**
- `/display/{clinic}?key=…` **شاشة التلفاز:** بطاقة لكل طبيب بخط ضخم، الأرقام التالية، نداء بصوت عربي (Web Speech API `ar-SA`) + نغمة: «الرقم 23 إلى عيادة د. …». لحظية عبر **Reverb** (عميل Pusher-protocol مكتوب يدوياً، بلا مكتبات)، وتعود لـ**polling كل 15 ثانية** تلقائياً عند الانقطاع. لا أسماء مرضى إطلاقاً.
- `/book/{clinic}` **الحجز:** الطبيب، التاريخ، الخانات المتاحة، الاسم والجوال (مع honeypot ضد البوتات وحد للطلبات).
- `/b/{code}` **متابعة الحجز:** الحالة، رقمك والحالي وكم قبلك والوقت التقديري (تحديث كل 15 ثانية)، وإلغاء.

**تطبيق المريض (Flutter):** دخول برقم الجوال ورمز OTP (وهمي `123456` في التجريبي)، اختيار العيادة والطبيب، الخانات لـ14 يوماً، تأكيد، **دوري** (رقم كبير، الحالي، قبلك، الوقت التقديري، شريط تقدم، تنبيه «اقترب دورك» عند بقاء 3 أو أقل مع اهتزاز، و«جاء دورك» عند النداء)، مواعيدي (قادمة/سابقة، إلغاء). نسخة محفوظة تُعرض عند انقطاع الإنترنت.

**تطبيق الطبيب:** زر «التالي» كبير؛ عند وجود منادى لم يدخل يصبح الزر «دخل المريض — بدء الكشف» مع «لم يحضر» و«إعادة النداء»، وقائمة الانتظار بالترتيب.

## لقطات الشاشة
| | |
|---|---|
| ![لوحة الطابور](screenshots/dashboard-queue-board.png) لوحة الطابور | ![شاشة التلفاز](screenshots/tv-display.png) شاشة التلفاز |
| ![الرئيسية](screenshots/dashboard-home.png) الرئيسية | ![المواعيد](screenshots/dashboard-appointments.png) المواعيد |
| ![الطبيب والجدول](screenshots/dashboard-doctor-schedule.png) الطبيب والجدول | ![الحجز من الجوال](screenshots/web-booking.png) صفحة الحجز العامة |

لقطات اللوحة والصفحات العامة مأخوذة بمتصفح (Playwright) من الخادم المحلي مع البيانات التجريبية. لا توجد لقطات للتطبيق من جهاز حقيقي (لا يوجد Android SDK في بيئة البناء).

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخادم | Laravel 13 · Sanctum · Reverb · spatie/permission · activitylog · Scramble (OpenAPI) |
| اللوحة | Filament 5 (Livewire 4) |
| التطبيق | Flutter 3.50 · Riverpod 3 · go_router · dio · web_socket_channel · flutter_secure_storage |
| قاعدة البيانات | MySQL 8 (SQLite للاختبارات) |

```mermaid
flowchart LR
  P[تطبيق المريض] -- REST --> API
  D[تطبيق الطبيب] -- REST --> API
  W[رابط الحجز /book] --> WEB
  subgraph Laravel
    API[/api/v1/] --> A[Actions: Book · CheckIn · CallNext · Transitions]
    WEB[Blade العامة] --> A
    F[Filament: لوحة الطابور] --> A
    A --> Q[QueueOrder + WaitEstimator]
    A -- QueueChanged --> R[(Reverb)]
  end
  A --> DB[(MySQL)]
  R -- queue.{doctor}.{date} --> P
  R -- clinic.{id}.display --> TV[شاشة التلفاز]
  TV -. polling 15s .-> WEB
  P -. polling 15s .-> API
```

## التشغيل السريع
```bash
cd backend && cp .env.example .env && composer install && php artisan key:generate
# SQLite: DB_CONNECTION=sqlite و DB_DATABASE=مسار مطلق، و BROADCAST_CONNECTION=null للعمل بالـpolling فقط
php artisan migrate --seed && php artisan filament:assets
php artisan serve        # اللوحة http://localhost:8000/admin
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
مع Docker: `docker compose up` (Laravel + MySQL + Reverb + الطابور + المجدول + Mailpit) — لم يُجرب في بيئة البناء. التفاصيل في [docs/SETUP.md](docs/SETUP.md).

### حسابات التجربة (كلمة المرور `password`)
| الدور | الجوال | ملاحظة |
|---|---|---|
| مديرة العيادة | 0590000001 | اللوحة |
| الاستقبال | 0590000002 | اللوحة |
| الطبيب د. سامي الحلبي | 0590000003 | التطبيق (دخول طبيب) + لوحة الطابور |
| المريض التجريبي | 0590000004 | التطبيق: دخول OTP بالرمز `123456`؛ له تذكرة في طابور اليوم |

أطباء آخرون: 0590000011 (د. ريم النجار)، 0590000012 (د. خالد الشامي). شاشة التلفاز: `/display/shifa-demo?key=demo-display-key-change-me-000001` · الحجز: `/book/shifa-demo`.
كل الأسماء والأرقام وهمية.

## الاختبارات
- الخادم: `php artisan test` → **105 اختبارات / 442 تأكيداً** (خوارزمية الدمج، الخانات والاستثناءات، منع الحجز المزدوج مع اختبار سباق، انتقالات التذكرة، التخطي التلقائي، التنبيه عند بقاء 3، الـAPI، الصلاحيات، صفحات اللوحة، الصفحات العامة، معايير القبول). `vendor/bin/pint --test` نظيف.
- التطبيق: `flutter test` → **23 اختباراً**، `flutter analyze` → 0 ملاحظات.

## خارطة الطريق
- مزوّد SMS حقيقي لرمز OTP (الواجهة `OtpSender` جاهزة). (إشعارات الجوال جاهزة وتنتظر ملفي Firebase: `docs/PUSH.ar.md`)
- تذكير واتساب آلي عبر WhatsApp Cloud API (الواجهة `MessagingChannel` جاهزة).
- تسجيل حضور ذاتي بمسح QR عند باب العيادة.
- سحب وإفلات في لوحة الطابور (حالياً «تقديم للدور التالي»).
- عدة فروع لمالك واحد.

## الإسناد
- الخط: IBM Plex Sans Arabic — SIL Open Font License 1.1 (`brand/fonts/OFL-IBMPlexSansArabic.txt`).
- الشعار والأيقونات مصممة لهذا المشروع؛ علامة الزائد الطبية عامة وليست شارة الصليب/الهلال الأحمر.

---

<a id="english"></a>
# Eyadati — your appointment and your turn, in plain sight

Appointments and a live queue for small clinics: a **unified queue** that fairly merges appointment holders and walk-ins, a **TV display** that calls numbers out loud in Arabic, and **booking without an app** via a public link. **No medical records** — appointments, queue and contact data only.

## Problem
Small private clinics run mostly on walk-ins: patients wait for hours without knowing how many are ahead, reception answers "when is my turn?" all day, and booked patients and walk-ins feel the other side jumped the line.

## Solution
One queue per doctor merges appointment holders (by appointment time) and walk-ins (by arrival) with a published rule. The doctor taps **Next**; the number is announced on the **waiting-room TV** in Arabic, and the **patient app** and **booking link** update live: your number, the current number, people before you and the estimated wait.

## Who
| Role | Where | What |
|---|---|---|
| clinic_admin | dashboard | doctors & schedules, queue rules, users, plus everything reception does |
| receptionist | dashboard | queue board, check-in, walk-ins, phone bookings, cancellations, WhatsApp reminders, days off & delays |
| doctor | app + queue board (own column) | big **Next** button, start visit, no-show, call again |
| patient | app (OTP sign-in) or web link without an account | book, cancel, my turn, my appointments |

## Features
- **Unified queue** (`QueueOrder`, a pure function recomputed on every change): promoted tickets first; appointments by appointment time; arriving later than the grace period (default 15 min) turns an appointment into a walk-in by arrival; one walk-in after every **N** appointments (default 2) and walk-ins also fill **gaps** before the next appointment is due; N stays fair across calls.
- **Estimated wait** = people before you (the one in the room counts as one) × average of the doctor's last 10 real visits.
- **Ticket states** waiting → called → serving → done; a call not started within 10 minutes is **skipped automatically** (scheduled every minute) and can be **restored** to the front.
- **No double booking**: doctor-row lock + unique `slot_key` (cleared on cancel); a lost race becomes a clean "slot just taken" error; app bookings are idempotent by `client_uuid`.
- **Dashboard** (Filament 5, Arabic RTL): KPIs (patients today, average wait, 30-day no-show rate, peak hours, daily visits), **queue board**, appointments with phone booking / check-in / cancel / WhatsApp reminder, doctors with weekly schedule and exceptions (day off, delay, custom hours), patients, users, clinic settings.
- **Public pages**: TV display (`/display/{clinic}?key=…`, Reverb live + 15 s polling fallback, Arabic speech, numbers only), booking (`/book/{clinic}`), tracking & cancel (`/b/{code}`).
- **Patient app**: OTP sign-in, clinic → doctor → slot → confirm, **My turn** (big number, current, before you, ETA, progress, "3 before you" and "your turn" alerts), my appointments with cancel; last good copy shown offline.
- **Doctor app**: one big **Next** button; when a called patient hasn't come in it becomes **Start visit** with **No-show** / **Call again**.

## Screenshots
See the table above (`screenshots/`): queue board, TV display, home, appointments, doctor & schedule, public booking page. Taken with Playwright against the local seeded server; no device screenshots of the app (no Android SDK in the build environment).

## Stack
Laravel 13 · Sanctum · Reverb · spatie/permission · activitylog · Scramble · Filament 5 · Flutter 3.50 (Riverpod 3, go_router, dio, web_socket_channel) · MySQL 8 (SQLite for tests). Diagram above.

## Quick start
See the commands above and [docs/SETUP.md](docs/SETUP.md). Demo accounts (password `password`): 0590000001 clinic admin · 0590000002 reception · 0590000003 doctor · 0590000004 patient (OTP code `123456`). All names and numbers are fictional.

## Tests
Backend: **105 Pest tests / 442 assertions**, Pint clean. Mobile: **23 tests**, `flutter analyze` 0 issues.

## Roadmap
Real SMS OTP provider (phone push is built and waits for the Firebase files, see `docs/PUSH.ar.md`) · automatic WhatsApp Cloud API reminders · QR self check-in · drag-and-drop on the queue board · multi-branch owners.

## Attribution
IBM Plex Sans Arabic (SIL OFL 1.1). Logo and icons made for this project; the medical plus is a generic mark, not the Red Cross/Crescent emblem.

License: MIT.
