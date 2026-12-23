<p align="center"><img src="brand/logo.svg" alt="دوائي" height="96"></p>

<h3 align="center">دوائي — دواؤك أقرب مما تظن</h3>
<p align="center">شبكة عربية للصيدليات الصغيرة: <b>مخزون بالتشغيلات وصرف FEFO تلقائي</b> يعمل بدون إنترنت، <b>تنبيهات قبل انتهاء الصلاحية</b>، <b>سوق تبادل</b> للقريب من الانتهاء بين الصيدليات، و<b>«وين ألاقي دوائي؟»</b> للمريض من مخزون حقيقي — بمؤشر فقط، بلا كميات ولا أسعار.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-172%20backend%20%C2%B7%2049%20mobile-0F766E">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-0F766E">
</p>

> **[English version below ↓](#english)**

## المشكلة
- **المريض** يلفّ على صيدليات كثيرة ليجد دواءً واحداً، خاصة أدوية الأمراض المزمنة وقت الشح.
- **الصيدلية الصغيرة** تخسر مالاً بأدوية تنتهي على الرف: المخزون بالدفتر أو ببرنامج لا يعرف التشغيلات ولا ينبّه قبل الانتهاء.
- **لا شبكة** تربط الصيدليات لتبادل الفائض أو القريب من الانتهاء بدل إتلافه.

## الحل
لوحة تحكم عربية (للشبكة ولكل صيدلية) + تطبيق Android بواجهتين. الصيدلي يمسح باركود العلبة فيُصرف تلقائياً من **الدفعة الأقرب انتهاءً** — حتى بلا إنترنت — والخادم يعيد التوزيع على مخزونه الحقيقي عند المزامنة. المريض يكتب اسم الدواء فيرى الصيدليات المتوفر بها مرتبة بالمسافة بمؤشر «متوفر / كمية محدودة»، والبدائل بنفس المادة الفعالة والتركيز، ويطلب تنبيهاً عند توفره قربه.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| مدير الشبكة (admin) | لوحة التحكم | كل الصيدليات، الكتالوج المشترك (استيراد CSV)، التقارير العامة، المستخدمون، الإعدادات |
| مالك الصيدلية (pharmacy_owner) | لوحة التحكم + التطبيق | صيدليته فقط: المخزون والأسعار، الموظفون، التبادل، التقارير، تعارضات المزامنة |
| الصيدلي (pharmacist) | التطبيق | الصرف بالباركود، استلام البضاعة، تنبيهات الصلاحية، التبادل لصيدليته |
| المريض (patient) | التطبيق (والبحث العام بلا حساب) | البحث، الصيدليات المتوفر بها، البدائل، تنبيهاته فقط |

## الميزات
**المخزون والصرف (زاويتنا الأولى):**
- مخزون **بالتشغيلة**: رقم التشغيلة، تاريخ الانتهاء، الكمية، سعر الشراء والبيع بالأغورة، المورد، وكمية محجوزة للتبادل.
- **FEFO:** الصرف يسحب من الأقرب انتهاءً ثم التالية، بنفس القاعدة في الخادم (`fefo()`) والتطبيق (`fefo.dart`). الدفعة المنتهية لا تُصرف أبداً، ولا الكمية المحجوزة لتحويل.
- **بدون إنترنت:** التطبيق يخزن الكتالوج ودفعات الصيدلية محلياً (Drift) ويسحب الفروقات بمؤشر keyset، وكل عملية صرف تُحفظ في طابور وتُرسل دفعات idempotent بـ`client_uuid`. الخادم **يقبل البيع دائماً** لأن العلبة خرجت فعلاً، ويقص المخزون حتى الصفر، ويسجل أي نقص أو دفعة انتهت في الأثناء كـ**«تعارض مخزون»** يراجعه المالك.
- **السعر من الخادم:** سعر كل سطر يؤخذ من سعر بيع الدفعة، لا من الجهاز. وتغيير الأسعار عند تعبئة تشغيلة موجودة للمالك فقط.
- استلام بضاعة (دواء + تشغيلة + انتهاء + كمية + أسعار)، تعديل كمية بسبب، وسجل حركات كامل (receive/dispense/adjust/expire/transfer_out/transfer_in/return).
- **مهمة يومية** 00:15 بتوقيت غزة: تصفير الدفعات المنتهية بحركة expire، وتنبيهات قبل 90 و30 يوماً. «اليوم» يُحسب بتقويم غزة لا UTC.

**المريض:**
- بحث بالاسم أو المادة الفعالة أو الباركود؛ النتائج تعرض الصيدليات المفعّل ظهورها فقط، بمؤشر **متوفر (≥ 5 علب) / كمية محدودة (1–4)** — بلا أرقام ولا أسعار — مرتبة بالمسافة، مع زر اتصال وخريطة.
- **البدائل** بنفس المادة الفعالة والتركيز، والشكل نفسه أولاً مع تمييز الشكل المختلف.
- **«نبّهني عند التوفر»:** عند استلام الدواء في صيدلية ضمن نطاق المريض يصله إشعار واحد ويُغلق التنبيه.

**سوق التبادل:** عرض الفائض أو القريب من الانتهاء (يبقى له 30 يوماً على الأقل) → طلب من صيدلية أخرى → قبول (يحجز الكمية) → شحن (transfer_out) → استلام (دفعة جديدة **بنفس رقم التشغيلة والانتهاء** + transfer_in). كل خطوة يقوم بها الطرف الصحيح فقط، والقبول والشحن يعيدان فحص الصلاحية.

**لوحة التحكم (Filament 5، عربية RTL):** الرئيسية (مبيعات اليوم، قيمة المخزون، **قيمة المعرّض للانتهاء خلال 90 يوماً بالشيكل**، الأكثر بحثاً وغير متوفر، طلبات التبادل المعلقة، مبيعات 30 يوماً) · الصيدليات · الأدوية والمواد الفعالة (استيراد CSV) · الدفعات (فلترة ولون حسب القرب من الانتهاء) · الحركات · عمليات الصرف (**فاتورة PDF عربية**) · تعارضات المخزون · عروض التبادل والتحويلات · تقرير الصلاحية · **تقرير الطلب غير الملبّى** · المستخدمون · الإعدادات.

## لقطات الشاشة
| | |
|---|---|
| ![نقطة الصرف](screenshots/app-dispense.png) | ![إتمام الصرف](screenshots/app-checkout-fefo.png) |
| نقطة الصرف بدون إنترنت | إتمام الصرف: الدفعات بترتيب FEFO |
| ![بحث المريض](screenshots/app-patient-search.png) | ![الصيدليات المتوفر بها](screenshots/app-patient-availability.png) |
| بحث المريض | الصيدليات بمؤشر التوفر فقط، والبدائل |

لقطات التطبيق مولّدة باختبارات Flutter (`flutter test test_screens --update-goldens`). لقطات لوحة التحكم لم تُلتقط في بيئة البناء (لا يتوفر متصفح فيها).

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخلفية | Laravel 13 · PHP 8.3 · Sanctum · spatie/permission · spatie/activitylog · mPDF (عربي) · Scramble (OpenAPI) |
| اللوحة | Filament 5 (Livewire 4) بخط IBM Plex Sans Arabic وألوان الهوية |
| قاعدة البيانات | MySQL 8 (Docker) · SQLite للاختبارات والتطوير |
| الجوال | Flutter 3.50 · Riverpod · go_router · dio · Drift · mobile_scanner · flutter_secure_storage |

```mermaid
flowchart LR
  P[تطبيق المريض] -- بحث عام / تنبيهات --> API
  S[تطبيق الصيدلي<br/>Drift: كتالوج + دفعات + outbox] -- سحب بمؤشر / دفعات صرف --> API
  A[لوحة Filament] --> L
  API[Laravel API /api/v1 + Sanctum] --> L[Actions: FEFO · تبادل · تنبيهات]
  L --> DB[(MySQL)]
  J[Scheduler: dawai:expire-batches 00:15 غزة] --> L
```

## التشغيل السريع
```bash
cd backend && cp .env.example .env   # ثم DB_CONNECTION=sqlite (انظر docs/SETUP.md)
composer install && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed && php artisan filament:assets
php artisan serve                     # http://localhost:8000/admin
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

| الدور | الجوال | كلمة المرور |
|---|---|---|
| مدير الشبكة | 0590000001 | password |
| مالك صيدلية (الصيدلية الأولى) | 0590000002 | password |
| صيدلي (الصيدلية الأولى) | 0590000003 | password |
| مريض | 0590000004 | password |

البيانات التجريبية خيالية بالكامل: 12 صيدلية في أحياء وهمية، 300 دواء، نحو 1,700 دفعة بانتهاءات متنوعة (بعضها منتهٍ وبعضها خلال 30/90 يوماً)، 3 أشهر صرف، 8 عروض تبادل، 40 مريضاً وتنبيهات.

## الاختبارات
- `cd backend && php artisan test` → **172 اختبار / 676 تأكيد** (قواعد العمل، كل endpoint، الصلاحيات، صفحات اللوحة وإجراءاتها، معايير القبول الستة في `tests/Feature/Acceptance`، واختبارات إصلاحات المراجعة في `tests/Feature/Rules/ReviewFixesTest.php`).
- `vendor/bin/pint --test` نظيف.
- `cd mobile && flutter analyze` (0 ملاحظات) و`flutter test` → **49 اختبار** (FEFO، السلة، طابور المزامنة، تدفقات الصرف والدخول والمريض).

## خارطة الطريق
- تجربة إشعارات الجوال (FCM) على جوال حقيقي — الكود جاهز ويعمل بعد وضع ملفي Firebase (انظر `docs/PUSH.ar.md`).
- خريطة داخل التطبيق بدل فتح تطبيق الخرائط.
- طباعة فاتورة حرارية من الجوال، وربط أجهزة باركود بلوتوث.
- تقارير ربحية لكل دواء وطلب شراء مقترح من الطلب غير الملبّى.
- WhatsApp Cloud API لإشعار المريض (مدفوعة لكل رسالة).

## الإسناد
- خط **IBM Plex Sans Arabic** — SIL Open Font License 1.1 (`brand/fonts/OFL-IBMPlexSansArabic.txt`).
- أيقونات Heroicons (MIT) وMaterial Icons (Apache 2.0).
- كل أسماء الأدوية والصيدليات والأشخاص في البيانات التجريبية خيالية.
- الترخيص: MIT (`LICENSE`).

---

<a id="english"></a>
## English

**Dawai** — a network for small pharmacies in Arabic-speaking markets: **batch-level stock with automatic FEFO dispensing** that works offline, **expiry warnings**, an **exchange board** for near-expiry and surplus stock between pharmacies, and **"where can I find my medicine?"** for patients from real stock — an indicator only, never quantities or prices.

### Problem
Patients go from pharmacy to pharmacy to find one medicine, especially chronic-care medicines during shortages. Small pharmacies lose money on stock that expires on the shelf because their tools don't track lots or warn before expiry. Nothing connects pharmacies to swap surplus instead of destroying it.

### Solution
An Arabic (RTL) dashboard for the network and each pharmacy, plus one Android app with two shells. The pharmacist scans a pack and it is taken from the **lot that expires first** — even offline — and the server re-applies FEFO on its real stock when it syncs. The patient types a medicine name and sees nearby pharmacies with an "available / limited" indicator, alternatives with the same active ingredient and strength, and can ask to be notified when it is in stock nearby.

### Who
| Role | Where | What |
|---|---|---|
| admin | dashboard | all pharmacies, shared catalog (CSV import), network reports, users, settings |
| pharmacy_owner | dashboard + app | own pharmacy only: stock & prices, staff, exchange, reports, sync conflicts |
| pharmacist | app | barcode dispensing, receiving, expiry alerts, exchange for own pharmacy |
| patient | app (public search needs no account) | search, availability, alternatives, own alerts only |

### Features
- **Stock & dispensing:** lots with batch number, expiry, quantity, purchase/sale price in minor units, supplier and reserved quantity. **FEFO** in both PHP and Dart; expired lots and reserved packs are never dispensed. **Offline:** catalog + own lots mirrored in Drift with a keyset cursor; every sale goes through an outbox, pushed in idempotent batches by `client_uuid`. The server **always records the sale** (the pack has left the counter), takes stock down to zero and turns any shortfall or lot that expired meanwhile into a **stock conflict** for the owner. Prices come from the lot on the server, never from the device; only the owner can change prices when topping up an existing lot. Daily job at 00:15 Gaza: write off expired lots and send 90/30-day warnings, using the Gaza calendar date.
- **Patient:** search by name, active ingredient or barcode; only pharmacies that opted into public listing, with **available (≥ 5) / limited (1–4)**, sorted by distance, call + map buttons. Alternatives share ingredient and strength (same form first). "Notify me" sends one notification when the medicine is received within range, then closes the alert.
- **Exchange:** offer surplus or near-expiry stock (≥ 30 days left) → request → accept (reserves) → ship (transfer_out) → receive (new lot with the **same batch number and expiry** + transfer_in). Each step only by the right side; accept and ship re-check expiry.
- **Dashboard (Filament 5):** home KPIs (today's sales, stock value, **value at risk of expiry within 90 days**, most-searched-but-unavailable, pending transfers, 30-day sales), pharmacies, medicines & ingredients (CSV import), lots (expiry filters and colours), movements, dispenses (**Arabic PDF invoice**), stock conflicts, exchange offers & transfers, expiry report, **unmet demand report**, users, settings.

### Screenshots
See the table above (app screens rendered by Flutter golden tests). Dashboard screenshots were not taken in the build environment (no browser available).

### Stack
Laravel 13 · PHP 8.3 · Filament 5 · Sanctum · spatie/permission · spatie/activitylog · mPDF · Scramble · MySQL 8 / SQLite · Flutter 3.50 · Riverpod · go_router · dio · Drift · mobile_scanner.

### Quick start
See the commands above and [`docs/SETUP.md`](docs/SETUP.md). Demo logins (password `password`): 0590000001 admin · 0590000002 owner · 0590000003 pharmacist · 0590000004 patient.

### Tests
Backend **172 Pest tests / 676 assertions** (rules, every endpoint, policies, dashboard pages and actions, the six acceptance criteria, review-fix regressions), Pint clean. Mobile `flutter analyze` 0 issues, **49 tests**.

### Roadmap
Phone push tried on a real phone (code ready, needs the owner's Firebase files, see `docs/PUSH.ar.md`) · in-app map · thermal receipt printing and Bluetooth scanners · per-medicine profit and suggested purchase orders from unmet demand · WhatsApp Cloud API.

### Credits
IBM Plex Sans Arabic (SIL OFL 1.1) · Heroicons (MIT) · Material Icons (Apache 2.0). All demo data is fictional. License: MIT.
