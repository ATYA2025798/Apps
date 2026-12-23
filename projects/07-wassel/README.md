<p align="center"><img src="brand/logo.svg" alt="وصّل" height="96"></p>

<h3 align="center">وصّل — الطلب يوصل، والحساب يطابق</h3>
<p align="center">إدارة التوصيل المحلي لشركات التوصيل الصغيرة: <b>لوحة توزيع بالسحب والإفلات</b>، <b>تطبيق سائق يعمل بلا إنترنت</b>، <b>رابط تتبع للزبون بلا تطبيق</b>، و<b>تسوية النقد اليومية</b> مع كل سائق وكل متجر.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Reverb" src="https://img.shields.io/badge/Reverb-WebSockets-0A0A0A">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-186%20backend%20%C2%B7%2052%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-FACC15">
</p>

> **[English version below ↓](#english)**

## المشكلة
المطاعم والمتاجر وشركات التوصيل الصغيرة توزّع الطلبات على السائقين بالهاتف وواتساب. العناوين وصفية ("قرب مسجد…")
والخرائط غير دقيقة، والدفع نقدي عند الاستلام. نهاية اليوم يُحسب في دفتر: كم جمع كل سائق؟ كم عليه أن يسلّم؟ كم يستحق كل متجر؟
— وتنتهي الحسبة غالباً بخلاف.

## الحل
- الموزّع يرى كل الطلبات في **أعمدة حسب الحالة** ويسحب الطلب على سائق متاح.
- السائق يحرّك الطلب **خطوة بخطوة** من تطبيقه (استلمت ← انطلقت ← سلّمت/تعذّر)، مع **صورة إثبات** واسم المستلم والمبلغ المحصّل.
- كل طلب مُسلَّم يدخل **عهدة السائق** تلقائياً؛ عند الاستلام يُدخل الموزّع المبلغ المستلم ويحسب النظام **الفرق**.
- **تسوية المتجر** تُحسب فقط من نقد وصل الشركة فعلاً.
- الزبون يفتح **رابط التتبع** ويرى الحالة والاسم الأول للسائق وزر اتصال، وخريطة مبسطة فقط أثناء "في الطريق".

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| مدير الشركة (admin) | لوحة التحكم | كل شيء + المناطق والأسعار، المتاجر، السائقون، المستخدمون، **تسويات المتاجر والدفع** |
| الموزّع (dispatcher) | لوحة التحكم | لوحة التوزيع، الخريطة الحية، الطلبات، الزبائن، **استلام النقد وإغلاق تسويات السائقين**، التقارير |
| التاجر (merchant) | بوابة داخل اللوحة + API | يضيف طلباته (يختار عناوين زبائنه المحفوظة)، يتابعها، يرسل رابط التتبع، يرى تسوياته فقط |
| السائق (driver) | تطبيق Flutter | "أنا متاح"، طلباتي، الخطوات، إثبات التسليم، تعذّر التسليم، عهدتي اليوم، السجل |
| الزبون | صفحة ويب عامة `/t/{token}` | تتبع بلا حساب ولا تطبيق |

## الميزات
**زاويتنا (من البحث):**
1. **عنوان وصفي أولاً + دبوس اختياري**، وحفظ عناوين الزبون مع عدّاد الاستخدام: يكفي كتابة جوال الزبون لتظهر عناوينه.
2. **تسوية النقد اليومية:** المحصّل − عمولة السائق = المطلوب تسليمه؛ المستلم − المطلوب = الفرق (عجز/زيادة). ما لا يُغلق يبقى عهدة لليوم التالي.
3. **رابط تتبع بلا تطبيق** لا يكشف هاتف الزبون ولا عنوانه الكامل (حقول مُدرجة صراحةً في `App\Support\Tracking`).

**قواعد العمل (مختبرة):**
- المطلوب من الزبون = COD + رسوم التوصيل إذا كانت على الزبون. الرسوم = رسوم المنطقة أو رسوم متفق عليها مع المتجر.
- فشل التسليم يتطلب سبباً من قائمة (+ ملاحظة لـ"سبب آخر") وصورة اختيارية؛ **المحاولة الثانية الفاشلة ← مرتجع تلقائياً**.
- المرتجع: رسم إرجاع = 50% من رسوم التوصيل (قابل للضبط) يُخصم من المتجر، وللسائق عمولته عليه.
- **تتبع الموقع كل 30 ثانية أثناء "في الطريق" فقط:** الخادم يرفض أي موقع خارجها (409) ويمسح آخر موقع، والتطبيق يتوقف تلقائياً. نقاط الموقع تُحذف بعد 7 أيام.
- المبلغ المحصّل المختلف عن المطلوب يحتاج ملاحظة. لا يمكن للسائق إيقاف "أنا متاح" ومعه طلبات.
- تسوية المتجر = Σ COD المسلَّم − Σ الرسوم على المتجر − Σ رسوم الإرجاع، للطلبات التي **أُغلقت تسوية سائقها** ولم تدخل تسوية سابقة.

**لوحة التحكم (Filament 5، عربية RTL):** الرئيسية (طلبات اليوم بالحالات، نسبة النجاح، متوسط وقت التوصيل، النقد مع السائقين الآن،
رسم 30 يوماً، "تحتاج قراراً") · **لوحة التوزيع** (5 أعمدة + السائقون المتصلون بحمولتهم وعهدتهم، سحب وإفلات أو قائمة، سحب من السائق، إرجاع) ·
**الخريطة الحية** (Leaflet + OpenStreetMap، السائقون في الطريق فقط) · الطلبات (سجل كامل، صورة الإثبات، إرسال رابط التتبع بواتساب) ·
الزبائن وعناوينهم · المتاجر · السائقون (مع حساب التطبيق) · المناطق والأسعار (مضلع اختياري) · تسويات السائقين (استلام النقد) ·
تسويات المتاجر (إنشاء لفترة، تسجيل الدفع) · التقارير (حسب السائق/المتجر/المنطقة) · المستخدمون. صلاحيات لكل دور وسجل تدقيق.

**لحظياً:** Laravel Reverb على قناة خاصة `dispatch` للموظفين وقناة عامة `track.{token}` بلا بيانات شخصية؛ كل الصفحات تعود لـpolling عند الانقطاع.

**تطبيق السائق (Flutter):** دخول بالجوال وكلمة المرور، مفتاح "أنا متاح"، طلباتي (في الطريق أولاً)، تفاصيل الطلب (الوصف بخط كبير، اتصال بالزبون
والمتجر، فتح الدبوس في الخرائط إن وُجد)، زر واحد كبير للخطوة التالية، إثبات التسليم بالكاميرا، تعذّر التسليم بسبب، عهدتي اليوم، السجل،
العربية/الإنجليزية والوضع الداكن. **يعمل بلا إنترنت** (Drift + صندوق صادر مرتب، `client_uuid`)، ويُظهر التغييرات التي رفضها الخادم.

## لقطات الشاشة
| لوحة التوزيع | الرئيسية | صفحة تتبع الزبون |
|---|---|---|
| ![](screenshots/dispatch-board.png) | ![](screenshots/dashboard-home.png) | ![](screenshots/tracking-page.png) |
| الطلب وسجله | تسويات السائقين | التقارير |
| ![](screenshots/order-view.png) | ![](screenshots/driver-settlements.png) | ![](screenshots/reports.png) |

لقطات تطبيق السائق: لم تُلتقط (لا يوجد Android SDK/محاكي في بيئة البناء) — الشاشات مغطاة باختبارات الواجهة.

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخادم | Laravel 13 (PHP 8.3)، Sanctum، spatie/permission، spatie/activitylog، Scramble (OpenAPI) |
| اللوحة | Filament 5 (Livewire 4)، خط Cairo محلي، Leaflet محلي |
| لحظي | Laravel Reverb + عميل Pusher-protocol صغير مكتوب يدوياً، مع polling احتياطي |
| التطبيق | Flutter 3.50: Riverpod، go_router، dio، Drift، geolocator، image_picker |
| قاعدة البيانات | MySQL 8 (Docker) · SQLite للاختبارات |

```mermaid
flowchart LR
  M[التاجر: بوابة/API] -->|طلب جديد| API[(Laravel API + Filament)]
  D[الموزّع: لوحة التوزيع] -->|تعيين| API
  API -->|طلباتي| APP[تطبيق السائق]
  APP -->|خطوات + صورة + موقع أثناء في الطريق| API
  API -->|Reverb: dispatch| D
  API -->|Reverb: track.token| C[الزبون: /t/token]
  API --> S[(التسويات: سائق ← متجر)]
```

## التشغيل السريع
```bash
cd projects/07-wassel/backend && cp .env.example .env
docker compose up -d --build          # التطبيق :8000 · Reverb :8080 · MySQL · Mailpit
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
# التطبيق: cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
بيانات تجريبية خيالية: 8 متاجر، 12 سائقاً، 10 مناطق، 420 زبوناً، 1500 طلب على 30 يوماً، تسويات سائقين مغلقة ومفتوحة، تسويات متاجر مدفوعة ومعلقة.

| الدور | الجوال | كلمة المرور | أين |
|---|---|---|---|
| مدير الشركة | `0590000001` | `password` | `/admin` |
| الموزّع | `0590000002` | `password` | `/admin` |
| التاجر (مطعم السنبلة) | `0590000003` | `password` | `/admin` + API |
| السائق | `0590000004` | `password` | تطبيق Flutter |

## الاختبارات
```bash
cd backend && php artisan test         # 186 اختباراً / 708 تأكيدات — ناجحة
./vendor/bin/pint --test               # نظيف
cd ../mobile && flutter analyze        # 0 مشاكل
flutter test                           # 52 اختباراً — ناجحة
```
كل معيار قبول في المواصفة له اختبار باسمه في `backend/tests/Feature/AcceptanceCriteriaTest.php`.

## خارطة الطريق
- ETA محسوب عند توفر دبابيس كافية · تحسين ترتيب التوصيل لعدة طلبات مع السائق.
- توقيع المستلم على الشاشة (الحقل موجود في `proofs.signature_path`).
- قناة واتساب Cloud API بدل `wa.me` (الواجهة `MessagingChannel` جاهزة). (إشعارات جوال السائق جاهزة وتنتظر حساب Firebase: `docs/PUSH.ar.md`)
- تكامل مع منصات المتاجر (Webhook لإنشاء الطلبات) · تعدد العملات.

## الإسناد
خط Cairo (SIL OFL 1.1) · Leaflet (BSD-2) · خرائط © OpenStreetMap contributors · أيقونات Heroicons (MIT) و Material Symbols (Apache 2.0).
كل الأسماء والأرقام في البيانات التجريبية خيالية. أسماء المناطق أسماء أحياء (أماكن) فقط.

---

<a id="english"></a>
## English

**Wassel — local delivery management** for small delivery companies, shops and restaurants: a drag-and-drop **dispatch board**,
an **offline-first driver app**, an **app-less tracking link** for customers and **daily cash settlement** with every driver and every merchant.

**Problem.** Orders are dispatched by phone, addresses are descriptive ("near the X mosque"), payment is cash on delivery, and the end-of-day
cash count (who collected what, who owes what, what each shop is owed) is done on paper.

**Roles.** Admin (everything + zones/fees, merchants, drivers, users, merchant payouts) · Dispatcher (board, live map, orders, receiving cash) ·
Merchant (portal + API: own orders and settlements only) · Driver (Flutter app) · Customer (public tracking page).

**Key rules (tested).** Collect from customer = COD + fee when the customer pays it · second failed attempt → returned automatically, merchant
charged a 50 % return fee (configurable), driver earns commission on it · location accepted **only while on_the_way** (409 otherwise, last position
cleared, points pruned after 7 days) · driver hand-over = collected − commission; difference = received − expected · a merchant settlement only
includes orders whose driver cash has been received.

**Dashboard.** Filament 5 (Arabic RTL): KPIs (today by status, success rate, avg delivery time, cash with drivers), dispatch board, live map
(Leaflet + OSM), orders with history and proof photo, customers and saved addresses, merchants, drivers, zones, driver settlements, merchant
settlements, reports, users. Realtime via Reverb (private `dispatch`, public `track.{token}` with no personal data) with polling fallback.

**Driver app.** Availability switch, my orders, one big next-step button, camera proof, failure reasons, today's custody, history; Arabic/English,
dark mode; Drift outbox (ordered, idempotent by `client_uuid`); location shared every 30 s only while an order is on the way, with a visible
foreground notification. The phone rings when an order is assigned, taken back or cancelled, once the owner adds a Firebase account (`docs/PUSH.ar.md`).

**Quick start** — see the commands and demo accounts above (password `password`). **Tests:** 186 Pest tests / 708 assertions, Pint clean,
`flutter analyze` 0 issues, 52 Flutter tests. **Docs:** [`docs/`](docs/) — USER_GUIDE.ar, ARCHITECTURE, API (+ openapi.json), SETUP, DEPLOYMENT,
PLAY_STORE, PRIVACY_POLICY.ar, CHANGELOG. **License:** MIT. Fonts: Cairo (OFL). Map data © OpenStreetMap contributors.
