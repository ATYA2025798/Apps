<p align="center"><img src="brand/logo.svg" alt="صيانتي" height="96"></p>

<h3 align="center">صيانتي — جهازك بأمان… وحالته أمام عينيك</h3>
<p align="center">نظام لمحلات صيانة الجوالات: <b>إيصال حراري 80mm برمز QR</b> يفتح صفحة حالة الجهاز بلا تطبيق، <b>استلام موثّق</b> (فحص، صور، توقيع، رمز قفل مشفّر)، <b>موافقة الزبون على السعر من رابط</b>، و<b>ضمان</b> مرتبط بالـIMEI.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-114%20backend%20%C2%B7%2027%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-334155">
</p>

> **[English version below ↓](#english)**

## المشكلة
محل الصيانة يستلم عشرات الأجهزة؛ الزبون يتصل باستمرار «جهازي جاهز؟»، والإيصال ورقي يضيع، وملاحظات الفحص عند الاستلام غير موثقة فتقع الخلافات عند التسليم («الخدش لم يكن موجوداً!»)، ورمز قفل الجهاز يُكتب على ورقة لاصقة يراها الجميع، والضمان لا يُتابع.

## الحل
كل جهاز يدخل المحل يأخذ **تذكرة** برقم مقروء (`S-2026-00123`) عبر **معالج استلام** من 5 خطوات، ويُطبع للزبون **إيصال 80mm** فيه رمز QR. الزبون يمسح الرمز فيرى الحالة والخط الزمني، **ويوافق على عرض السعر أو يرفضه** من الصفحة نفسها. الفني يعمل من **تطبيق أندرويد**: تذاكره حسب الأولوية، يغيّر الحالة، يرسل العرض، يضيف القطع والصور، ويرى رمز القفل **فقط** عند الحاجة. التسليم لا يتم إلا بعد **دفع الفاتورة كاملة**، ويبدأ الضمان تلقائياً ويُمحى رمز القفل.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| المالك (owner) | لوحة التحكم | كل شيء: المستخدمون، قطع الغيار وأسعار الشراء، التقارير والإيراد، تعديل الضمانات |
| الاستقبال (receptionist) | لوحة التحكم | الاستلام، الإيصال، الفواتير والدفع، التسليم، رسائل واتساب، تسجيل رد الزبون هاتفياً |
| الفني (technician) | التطبيق + اللوحة (تذاكره فقط) | الحالة، عرض السعر، القطع، صور قبل/بعد، إظهار رمز القفل |
| الزبون | صفحة عامة `/s/{token}` بلا حساب | الحالة، الخط الزمني، الموافقة/الرفض على السعر، الفاتورة، الضمان |

## الميزات
**زاويتنا (من البحث):**
1. **إيصال QR بلا تطبيق للزبون** — صفحة تتبع خفيفة (HTML نحو 8KB بلا JavaScript ولا صور؛ الخط يُحمَّل مرة ويُخزَّن)، عربية RTL، بلا فهرسة، ولا تعرض رقم الجوال ولا اسم الفني ولا الملاحظات الداخلية.
2. **استلام موثّق** — فحص 8 نقاط بأزرار (سليم/معطوب/غير مفحوص)، الإكسسوارات، 4 صور، **توقيع الزبون بالإصبع**، التقدير والعربون.
3. **رمز القفل مشفّر** (Laravel `encrypted` cast، AES-256) — مخفي من كل JSON، يظهر **للفني المسند فقط** بعد «إظهار» مع تأكيد، يُسجَّل كل إظهار (ومحاولة مرفوضة) في سجل النشاط، يختفي من شاشة التطبيق بعد 30 ثانية ولا يُخزن على الجهاز، **ويُحذف تلقائياً عند التسليم**.
4. **ضمان مرتبط بالتذكرة** — يُنشأ عند تسليم جهاز تم إصلاحه (المدة ونص التغطية قابلان للتعديل)، وعند عودة **نفس الـIMEI أو الرقم التسلسلي** خلال الضمان — حتى مع زبون آخر — يظهر تنبيه «تحت الضمان» في المعالج والإيصال والتذكرة.

**آلة حالات صارمة:** `تم الاستلام → قيد الفحص → بانتظار موافقتك → تمت الموافقة → (بانتظار قطع ⇄) قيد الإصلاح → قيد الاختبار → جاهز → تم التسليم`، ومخرجان: `رفض الزبون السعر` و`تعذر الإصلاح` (ثم تسليم الجهاز). كل انتقال آخر مرفوض برسالة عربية، والفني لا يستطيع الموافقة نيابةً عن الزبون ولا التسليم.

**لوحة التحكم (Filament 5، عربية RTL، ألوان الهوية):**
- الرئيسية: أجهزة في المحل (والمتأخرة عن موعدها)، **جاهزة لم تُستلم منذ +7 أيام** مع زر واتساب، بانتظار موافقة الزبون، **إيراد الشهر**، الأجهزة حسب الحالة، الإيراد وربح القطع لـ6 أشهر، **أداء الفنيين**.
- **معالج الاستلام** ← حفظ ← إشعار بزر «طباعة الإيصال».
- **لوحة التذاكر (Kanban):** عمود لكل حالة، بحث، «تذاكري فقط»، أزرار الانتقالات المسموحة **وسحب وإفلات** — كلاهما عبر نفس آلة الحالات؛ الانتقالات التي تحتاج بيانات (عرض سعر، رد الزبون، التسليم) تفتح صفحة التذكرة. تحديث كل 20 ثانية.
- صفحة التذكرة: الحالة، الزبون والجهاز ورابط التتبع، الفحص، العرض والفاتورة والضمان، القطع، الصور والتوقيع، الخط الزمني (🔒 للملاحظات الداخلية)، وأزرار: تغيير الحالة، إرسال عرض سعر، تسجيل رد الزبون هاتفياً، إضافة قطعة (المتوافقة أولاً)، صورة، الفاتورة والدفع، التسليم مع مدة الضمان، واتساب، طباعة الإيصال، إظهار رمز القفل (للفني المسند).
- الزبائن، الأجهزة (مع مؤشر ضمان ساري)، قطع الغيار (تنبيه المخزون المنخفض، إضافة كمية، سعر الشراء للمالك فقط)، الفواتير (مدفوعة/غير مدفوعة، طريقة الدفع، الفترة)، الضمانات، **التقارير** (فترة مخصصة: الإيراد، أجرة اليد، مبيعات وتكلفة القطع، إجمالي الربح، نسبة الموافقة على العروض، متوسط مدة الإصلاح، عودات الضمان، أكثر الماركات والقطع، التحصيل حسب طريقة الدفع، الفنيون)، المستخدمون.

**الفاتورة:** أجرة اليد + القطع (بسعر لحظة الاستخدام) − الخصم − العربون = المتبقي. الدفع الكامل يقفل الفاتورة والقطع. المبالغ بالأغورة الصحيحة.

**واتساب:** عند «بانتظار موافقتك» و«جاهز» يظهر زر `wa.me` برسالة عربية جاهزة فيها رابط التتبع (مجاني؛ الواجهة `MessagingChannel` جاهزة لـWhatsApp Cloud API لاحقاً).

**تطبيق الفني (Flutter):** دخول بالجوال وكلمة المرور، تذاكري (مفتوحة/الكل) بالأولوية مع شريط لون الأولوية والموعد، **مسح QR الإيصال** لفتح التذكرة مباشرة، تفاصيل التذكرة، تغيير الحالة (المسموح فقط + ملاحظة داخلية أو ظاهرة للزبون)، عرض سعر بالشيكل (يحوَّل لأغورة)، إضافة/حذف قطع (idempotent بـ`client_uuid`)، صور قبل/بعد بالكاميرا، إظهار رمز القفل. نسخة محفوظة تُعرض عند انقطاع الإنترنت.

## لقطات الشاشة
| | |
|---|---|
| ![الرئيسية](screenshots/dashboard-home.png) الرئيسية | ![لوحة التذاكر](screenshots/dashboard-board.png) لوحة التذاكر (Kanban) |
| ![التذكرة](screenshots/dashboard-ticket.png) صفحة التذكرة | ![معالج الاستلام](screenshots/dashboard-wizard.png) معالج الاستلام |
| ![الإيصال](screenshots/receipt-80mm.png) إيصال 80mm | ![صفحة التتبع](screenshots/public-tracking-page.png) صفحة التتبع للزبون |
| ![تذاكري](screenshots/app-my-tickets.png) التطبيق: تذاكري | ![تفاصيل التذكرة](screenshots/app-ticket.png) التطبيق: التذكرة |

لقطات اللوحة والصفحات العامة مأخوذة بمتصفح (Playwright) من الخادم المحلي مع البيانات التجريبية. لقطات التطبيق مولّدة بعرض واجهات Flutter الحقيقية مع الخطوط (`mobile/tool/screenshots`) وبيانات وهمية، **وليست من جهاز حقيقي** (لا يوجد Android SDK في بيئة البناء).

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخادم | Laravel 13 · Sanctum · spatie/permission · spatie/activitylog · chillerlan/php-qrcode · Scramble (OpenAPI) |
| اللوحة | Filament 5 (Livewire 4) |
| التطبيق | Flutter 3.50 · Riverpod 3 · go_router · dio · mobile_scanner · image_picker · flutter_secure_storage |
| قاعدة البيانات | MySQL 8 (SQLite للاختبارات) |

```mermaid
flowchart LR
  T[تطبيق الفني] -- REST /api/v1 --> API
  C[الزبون: QR الإيصال] --> TR[/s/token صفحة التتبع/]
  subgraph Laravel
    API --> SM[ChangeStatus: آلة الحالات]
    F[Filament: استلام · Kanban · فواتير] --> SM
    TR --> DQ[DecideQuote] --> SM
    F --> CT[CreateTicket + FindActiveWarranty]
    F --> INV[IssueInvoice]
    API --> RL[RevealLockCode → activity log]
  end
  SM --> DB[(MySQL)]
  SM -. wa.me link .-> WA[واتساب الزبون]
```

## التشغيل السريع
```bash
cd backend && cp .env.example .env && composer install && php artisan key:generate
# SQLite: DB_CONNECTION=sqlite و DB_DATABASE=مسار مطلق للملف
php artisan migrate --seed && php artisan filament:assets && php artisan storage:link
php artisan serve        # اللوحة http://localhost:8000/admin
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
مع Docker: `docker compose up` (Laravel + MySQL + الطابور + Mailpit) — لم يُجرب في بيئة البناء. التفاصيل في [docs/SETUP.md](docs/SETUP.md).

### حسابات التجربة (كلمة المرور `password`)
| الدور | الجوال | ملاحظة |
|---|---|---|
| صاحب المحل | 0590000001 | اللوحة كاملة + التقارير |
| الاستقبال | 0590000002 | اللوحة: الاستلام والفواتير والتسليم |
| الفني سامي | 0590000003 | التطبيق + اللوحة (تذاكره فقط) |
| الفني رامي / الفني وسيم | 0590000004 / 0590000005 | التطبيق |

البيانات التجريبية: 3 فنيين، 120 زبوناً، 300 تذكرة بكل الحالات خلال 4 أشهر، 80 صنف قطع غيار لموديلات شائعة، 150 ضماناً (بعضها ساري) وعودات تحت الضمان. **كل الأسماء والأرقام والـIMEI وهمية.**

## الاختبارات
- الخادم: `php artisan test` → **114 اختباراً / 733 تأكيداً** (آلة الحالات: كل الانتقالات المسموحة والـ103 المرفوضة، الاستلام والترقيم والضمان، العروض والموافقة، القطع والمخزون والفواتير، تشفير رمز القفل وإخفاؤه في كل استجابة، الـAPI، الصفحات العامة والإيصال، الصلاحيات، صفحات اللوحة ومعالج الاستلام والـKanban). `vendor/bin/pint --test` نظيف.
- التطبيق: `flutter test` → **27 اختباراً**، `flutter analyze` → 0 ملاحظات.

## خارطة الطريق
- ملاحظات صوتية تُحوّل لنص (مؤجلة في المواصفة).
- رسائل واتساب آلية عبر WhatsApp Cloud API (الواجهة جاهزة).
- طباعة ملصق باركود للجهاز داخل المحل، وطباعة الفاتورة الحرارية.
- نقطة بيع للإكسسوارات، وطلبات شراء القطع من الموردين.
- عدة فروع لمالك واحد.
- تحقق IMEI من قوائم الأجهزة المسروقة (حيث تتوفر خدمة).

## الإسناد
- الخط: IBM Plex Sans Arabic — SIL Open Font License 1.1 (`brand/fonts/OFL-IBMPlexSansArabic.txt`).
- الشعار والأيقونات مصممة لهذا المشروع. أسماء الماركات والموديلات في البيانات التجريبية للوصف فقط.

---

<a id="english"></a>
# Siyanati — your device in safe hands, its status in plain sight

A system for phone repair shops: an **80 mm thermal receipt with a QR code** that opens the device's status page (no app for the customer), **documented intake** (inspection, photos, signature, encrypted lock code), **price approval from a link**, and a **warranty** tied to the IMEI.

## Problem
Repair shops take in dozens of devices. Customers keep calling "is my phone ready?", paper receipts get lost, the intake condition is not recorded (so disputes at pickup), the lock code sits on a sticky note for everyone to see, and warranties are not tracked.

## Solution
Every device gets a **ticket** (`S-2026-00123`) through a 5-step **intake wizard** and an **80 mm receipt** with a QR code. The customer scans it to see the status and timeline and **approves or rejects the quote** on the same page. Technicians work in an **Android app**: their tickets by priority, status changes, quotes, parts, before/after photos, and the lock code **only** when needed. Hand-over requires a **fully paid invoice**; the warranty starts automatically and the lock code is wiped.

## Who
| Role | Where | What |
|---|---|---|
| owner | dashboard | everything: users, parts and cost prices, reports and revenue, warranty corrections |
| receptionist | dashboard | intake, receipt, invoices and payment, hand-over, WhatsApp, recording a phone approval |
| technician | app + dashboard (own tickets) | status, quote, parts, before/after photos, show lock code |
| customer | public page `/s/{token}`, no account | status, timeline, approve/reject the quote, invoice, warranty |

## Features
- **QR receipt, no customer app** — light Arabic tracking page that never shows the phone number, technician or internal notes.
- **Documented intake** — 8-point inspection with buttons, accessories, 4 photos, **finger signature**, estimate and deposit.
- **Encrypted lock code** (`encrypted` cast) — hidden from every JSON, shown **only to the assigned technician** after "Show" + confirmation, every reveal (and refused attempt) logged, hidden again after 30 s in the app and never stored on the device, **wiped on delivery**.
- **Warranty** created on delivery of a repaired device; a device coming back with **the same IMEI/serial** during a warranty — even for another customer — is flagged "under warranty".
- **Strict state machine** — 11 statuses, 18 allowed moves, everything else refused with an Arabic message; technicians cannot approve for the customer or hand over.
- **Dashboard** — KPIs (devices in shop, overdue, ready & uncollected for 7+ days with WhatsApp button, waiting for approval, month revenue), status chart, 6-month revenue & parts profit, technician performance; intake wizard; **Kanban** with buttons and drag-and-drop through the same state machine; ticket page with all actions; customers, devices, parts (low-stock alerts), invoices, warranties, **reports** for any period, users.
- **Invoice** = labor + parts (price snapshot) − discount − deposit; paying in full locks invoice and parts. Integer agorot.
- **WhatsApp** `wa.me` links with a ready Arabic text and the tracking link at "waiting for approval" and "ready".
- **Technician app** — sign in, my tickets (open/all) by priority, **scan the receipt QR** to open a ticket, status change (allowed moves only, internal or public note), quote in shekels, parts (idempotent with `client_uuid`), camera photos, lock code; last good copy shown offline.

## Screenshots
See the table above (`screenshots/`). Dashboard and public pages were captured with Playwright against the local seeded server; app screenshots are rendered from the real Flutter widgets with fake data (`mobile/tool/screenshots`), **not from a device** (no Android SDK in the build environment).

## Stack
Laravel 13 · Sanctum · spatie/permission · activitylog · php-qrcode · Scramble · Filament 5 · Flutter 3.50 (Riverpod 3, go_router, dio, mobile_scanner, image_picker) · MySQL 8 (SQLite for tests). Diagram above.

## Quick start
See the commands above and [docs/SETUP.md](docs/SETUP.md). Demo accounts (password `password`): 0590000001 owner · 0590000002 reception · 0590000003 / 0590000004 / 0590000005 technicians. Demo data: 120 customers, 300 tickets in every status, 80 parts. All names, numbers and IMEIs are fictional.

## Tests
Backend: **114 Pest tests / 733 assertions**, Pint clean. Mobile: **27 tests**, `flutter analyze` 0 issues.

## Roadmap
Voice notes to text · automatic WhatsApp Cloud API messages · device barcode labels and thermal invoices · accessories POS and supplier orders · multi-branch · IMEI blacklist checks where a service exists.

## Attribution
IBM Plex Sans Arabic (SIL OFL 1.1). Logo and icons made for this project. Brand/model names in the demo data are descriptive only.

License: MIT.
