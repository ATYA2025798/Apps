<p align="center"><img src="brand/logo.svg" alt="دكاني" height="96"></p>

<h3 align="center">دكاني — بيعك ودفتر ديونك… في جيبك</h3>
<p align="center">نقطة بيع ودفتر ديون للبقالات والمحلات الصغيرة: <b>دفتر ديون كقيود محاسبية</b> لا يُمحى، <b>بيع بدون إنترنت</b> بالكامل مع مزامنة لا تكرر الفواتير، و<b>عملتان</b> (₪ و$) بسعر صرف يومي.</p>

<p align="center">
<img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20">
<img alt="Filament 5" src="https://img.shields.io/badge/Filament-5-F59E0B">
<img alt="Flutter 3.50" src="https://img.shields.io/badge/Flutter-3.50-02569B">
<img alt="Tests" src="https://img.shields.io/badge/tests-109%20backend%20%C2%B7%2035%20mobile-15803D">
<img alt="License MIT" src="https://img.shields.io/badge/license-MIT-EA580C">
</p>

> **[English version below ↓](#english)**

## المشكلة
البقالة تبيع بالدين وتكتبه في دفتر ورقي: يضيع الحساب، ويختلف صاحب المحل والزبون على الرصيد، ولا يعرف المالك ربحه الحقيقي ولا ما نفد من الرفوف. والإنترنت ضعيف ومتقطع، والتعامل بعملتين.

## الحل
تطبيق كاشير يعمل **بدون إنترنت** (كتالوج وزبائن وصندوق صادر على الجهاز)، يربط **كل بيع بالدين بالزبون كقيد** في دفتر لا يُعدّل ولا يُحذف، ويرفع كل شيء عند عودة الشبكة دون تكرار. ولوحة للمالك فيها الأرباح الحقيقية (سعر الشراء محفوظ في كل سطر بيع)، والمخزون، والمشتريات، وكشوف الحساب، والتقارير.

## لمن؟
| الدور | المنصة | ماذا يفعل |
|---|---|---|
| المالك (owner) | لوحة التحكم + التطبيق | كل شيء: الأصناف، المشتريات، الزبائن وحدود الائتمان، التسويات وعكس القيود، المبيعات ومراجعتها، التقارير والأرباح، المستخدمون، أسعار الصرف، رمز المالك |
| الكاشير (cashier) | التطبيق فقط | البيع (نقدي/دين/مختلط/تطبيق)، مسح الباركود، إضافة زبون، تسديد الديون، الوردية. **لا يرى الأرباح ولا أسعار الشراء** |
| الزبون | صفحة ويب برابط سري | كشف حسابه فقط: الرصيد والقيود |

## الميزات
**دفتر الديون أولاً (قلب النظام)**
- كل عملية مالية = قيد في `ledger_entries` (دين / تسديد / تسوية). **الرصيد = مجموع القيود دائماً** ولا يوجد عمود رصيد قابل للتعديل.
- لا حذف ولا تعديل (محمي في النموذج نفسه وفي الصلاحيات)؛ التصحيح بـ**قيد عكسي** يشير للقيد الأصلي ولا يُعكس مرتين.
- **حد ائتمان لكل زبون**: البيع بالدين فوقه يحتاج المالك نفسه أو **رمز المالك (PIN)**. متصل: يُتحقق من الرمز فوراً. غير متصل: الرمز يُرسل مع البيع ويتحقق منه الخادم؛ الخاطئ لا يُلغي بيعاً حدث فعلاً بل يعلّمه **«يحتاج مراجعة»** في لوحة المالك.
- **كشف حساب عام** برابط سري لكل زبون (يمكن تغييره)، و**زر واتساب** `wa.me` بنص «رصيدك لدى دكان X هو Y ₪» + الرابط.
- تسديد بالشيكل أو **بالدولار** بسعر صرف محفوظ في القيد.

**البيع بدون إنترنت**
- الكتالوج والزبائن في Drift على الجهاز؛ كل بيع يُكتب محلياً (إيصال + صندوق صادر + خصم المخزون المحلي) ثم يُرفع.
- `POST /sales/batch` **idempotent** بـ`client_uuid`: إعادة الإرسال تعيد «duplicate» ولا تنشئ فاتورة ثانية (اختبار قبول: 100 فاتورة × مرتين).
- زبون جديد يُضاف بدون إنترنت ويُربط به البيع والتسديد حتى يحصل على رقمه من الخادم.
- مؤشر مزامنة (عدد المعلّق)، شريط «غير متصل»، وشاشة تنبيهات المزامنة (المرفوض مع سبب الخادم، وما يحتاج مراجعة).

**نقطة البيع (التطبيق)**: بحث + **مسح باركود بالكاميرا** (EAN-13/8, UPC, Code128) + شبكة أصناف + سلة سفلية، **البيع بالوزن** (كغ بثلاث خانات عشرية)، خصم، أزرار دفع كبيرة (نقدي / دين / مختلط / تطبيق)، **الدفع بالدولار** مع حساب الباقي بالشيكل، **إيصال يُشارك كصورة**.

**المخزون والأرباح**: المشتريات تزيد المخزون وتحدّث **متوسط سعر الشراء المرجح**؛ سطر البيع يحفظ سعر الشراء وقتها، فـ**الربح = Σ (سعر البيع − سعر الشراء وقتها) × الكمية** لا يتغير بتغير الأسعار لاحقاً. كل حركة مخزون مسجلة (بيع، شراء، تسوية جرد، تالف).

**لوحة التحكم (Filament 5، عربية RTL)**
- الرئيسية: مبيعات اليوم، ربح اليوم، الديون المستحقة، أصناف قاربت النفاد، مبيعات تحتاج مراجعة، رسم 30 يوماً، أفضل 10 أصناف.
- الأصناف (استيراد CSV مع نموذج، **طباعة ملصقات باركود** EAN-13 بـSVG، توليد باركود داخلي)، التصنيفات، المشتريات (فاتورة بعدة أصناف)، الموردون، حركات المخزون.
- **الزبائن والديون**: الأرصدة، فلتر «عليهم ديون/تجاوزوا الحد»، صفحة الزبون بكشف القيود، تسديد (₪/$)، تسوية رصيد، عكس قيد، واتساب، رابط جديد.
- المبيعات (فلتر الفترة/الكاشير/طريقة الدفع/تحتاج مراجعة)، ورديات الصندوق (المتوقع/المعدود/الفرق)، **التقارير** (يومي/شهري) مع **PDF عربي** و**Excel**، المستخدمون، أسعار الصرف، إعدادات الدكان ورمز المالك.

**ورديات الصندوق**: فتح برصيد بداية، إغلاق بالمعدود؛ المتوقع = البداية + نقد المبيعات + التسديدات النقدية.

## لقطات الشاشة
| | |
|---|---|
| ![الرئيسية](screenshots/dashboard-dashboard.png) الرئيسية | ![كشف حساب زبون](screenshots/dashboard-customer-statement.png) زبون وكشف القيود |
| ![الزبائن والديون](screenshots/dashboard-customers.png) الزبائن والديون | ![التقارير](screenshots/dashboard-reports.png) التقارير |
| ![الأصناف](screenshots/dashboard-products.png) الأصناف | ![فاتورة مشتريات](screenshots/dashboard-purchase-create.png) فاتورة مشتريات |
| ![المبيعات](screenshots/dashboard-sales.png) المبيعات | ![كشف الحساب العام](screenshots/public-statement.png) صفحة كشف الحساب للزبون |

لقطات اللوحة والصفحة العامة مأخوذة بمتصفح (Playwright) من الخادم المحلي مع البيانات التجريبية. **لا توجد لقطات للتطبيق من جهاز** (لا يوجد Android SDK في بيئة البناء)؛ واجهات التطبيق مغطاة باختبارات الواجهة (widget tests).

## البنية التقنية
| الطبقة | التقنية |
|---|---|
| الخادم | Laravel 13 · Sanctum · spatie/permission · activitylog · mPDF · Scramble (OpenAPI) |
| اللوحة | Filament 5 (Livewire 4) |
| التطبيق | Flutter 3.50 · Riverpod 3 · go_router · dio · **Drift** · mobile_scanner · share_plus · flutter_secure_storage |
| قاعدة البيانات | MySQL 8 (SQLite للاختبارات) |

```mermaid
flowchart LR
  C[تطبيق الكاشير/المالك] -- Drift: كتالوج + زبائن + صندوق صادر --> C
  C -- "POST sales/batch (client_uuid)" --> API
  C -- "GET sync/catalog?since · customers?since" --> API
  subgraph Laravel
    API[/api/v1/] --> A[Actions: RecordSale · RecordPayment · ReverseEntry · RecordPurchase · CashSession]
    F[Filament] --> A
    A --> L[(ledger_entries)]
    A --> S[(sales · stock_movements)]
  end
  Z[الزبون] -- "/s/{token}" --> W[كشف الحساب]
  W --> L
  F -- wa.me --> Z
```

## التشغيل السريع
```bash
cd backend && cp .env.example .env && composer install && php artisan key:generate
# SQLite: DB_CONNECTION=sqlite و DB_DATABASE=مسار مطلق لـ database/database.sqlite
php artisan migrate --seed && php artisan filament:assets && php artisan storage:link
php artisan serve        # اللوحة http://localhost:8000/admin
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
مع Docker: `docker compose up` (Laravel + MySQL + Mailpit) — لم يُجرب في بيئة البناء. التفاصيل في [docs/SETUP.md](docs/SETUP.md).

### حسابات التجربة (كلمة المرور `password`)
| الدور | الجوال | ملاحظة |
|---|---|---|
| المالك | 0590000001 | اللوحة + التطبيق |
| كاشير المساء | 0590000002 | التطبيق |
| كاشير الصباح | 0590000003 | التطبيق |

**رمز المالك (PIN) التجريبي: `1234`** (يُغيّر من «إعدادات الدكان»). البيانات: بقالة واحدة، 250 صنفاً بباركودات EAN-13 صالحة (بادئة GS1 الداخلية 20/21 فلا تتعارض مع منتجات حقيقية)، 60 زبوناً منهم 35 عليهم ديون، 90 يوم مبيعات بذروة مسائية، مشتريات، أسعار صرف يومية، ورديات. **كل الأسماء والأرقام وهمية.**

## الاختبارات
- الخادم: `php artisan test` → **111 اختباراً / 622 تأكيداً**: قواعد الدفتر (اختبار خصائص عشوائي 150 عملية: الرصيد = مجموع القيود)، البيع (الإجماليات، الربح، المخزون، الخصم، التقسيم، حد الائتمان بالـPIN متصلاً وغير متصل)، المشتريات والمتوسط المرجح، استيراد CSV، الورديات، كل نقاط الـAPI، الصلاحيات، صفحات اللوحة وإجراءاتها، الصفحة العامة، PDF وExcel وملصقات الباركود، البيانات التجريبية، و**معايير القبول الأربعة**. `vendor/bin/pint --test` نظيف.
- التطبيق: `flutter test` → **35 اختباراً** (المال والسلة والتقسيم وقاعدة الحد، المزامنة والصندوق الصادر، تدفق الدخول، البيع offline، الوزن، PIN متصلاً وغير متصل، الديون والتسديد، التبويبات حسب الدور، تقرير المالك)، `flutter analyze` → 0 ملاحظات.

## خارطة الطريق
- طباعة إيصال بلوتوث ESC/POS (المواصفة تعتبرها اختيارية؛ حالياً مشاركة صورة).
- تذكير واتساب آلي بالديون المتأخرة عبر WhatsApp Cloud API (الواجهة `MessagingChannel` جاهزة).
- مرتجعات المبيعات (حالياً التصحيح بقيد عكسي على الدين وتسوية مخزون).
- عدة دكاكين لمالك واحد (كل الجداول تحمل `shop_id` بالفعل).
- قراءة باركود الميزان (بادئة 21 مع الوزن داخل الرمز).

## الإسناد
- الخط: Tajawal — SIL Open Font License 1.1 (`brand/fonts/OFL-Tajawal.txt`)، من حزمة npm `@fontsource/tajawal`.
- الشعار والأيقونات مصممة لهذا المشروع.

---

<a id="english"></a>
# Dukkani — your sales and your credit book, in your pocket

Point of sale and credit book for small grocery shops: a **ledger-based credit book** that is never edited, a **fully offline till** whose sync never duplicates a receipt, and **two currencies** (₪ and $) at a daily rate.

## Problem
Neighbourhood shops sell on credit and write it in a paper notebook: entries get lost, owner and customer disagree on the balance, the owner does not know his real profit or what ran out. Internet is weak and intermittent, and two currencies circulate.

## Solution
A cashier app that works **offline** (catalogue, customers and an outbox on the phone), posts **every credit sale as a ledger entry** of an append-only book, and uploads everything when the network returns — without duplicates. An owner dashboard with real profit (purchase cost is stored on every sale line), stock, purchases, statements and reports.

## Who
| Role | Platform | Does |
|---|---|---|
| Owner | Dashboard + app | Everything: products, purchases, customers and credit limits, adjustments and reversals, sales review, reports and profit, users, exchange rates, owner PIN |
| Cashier | App only | Sell (cash/credit/mixed/app), scan barcodes, add customers, take debt payments, cash drawer. **Never sees profit or purchase cost** |
| Customer | Public web page by secret link | Own statement only |

## Features
- **Credit book as a ledger**: balance = Σ entries, always; no edits or deletes (enforced in the model and policies); corrections are reversing entries (once). Per-customer **credit limit**; going over needs the owner or the **owner PIN** — checked live when online, carried with the sale and checked by the server when offline (a wrong PIN flags the sale **"needs review"** instead of losing a real sale). Public **statement link** + **WhatsApp** message. Payments in ILS or **USD** with the rate snapshot.
- **Offline till**: Drift mirror + outbox; `POST /sales/batch` is idempotent on `client_uuid` (acceptance test: 100 receipts sent twice → stored once). Customers created offline are linked to their sales/payments until they get a server id. Sync badge, offline banner, sync-alerts screen.
- **POS**: search, **camera barcode scanning**, product grid, bottom cart, **sold by weight**, discount, big payment buttons, **pay in dollars** with change in shekels, **receipt shared as an image**.
- **Stock & profit**: purchases add stock and update the **weighted average cost**; each sale line keeps the cost at sale time, so profit never changes afterwards. Every stock movement is logged.
- **Dashboard (Filament 5, Arabic RTL)**: today's sales/profit/outstanding debt/low stock/needs-review, 30-day chart, top 10; products (**CSV import**, **barcode label printing**), purchases, suppliers, stock movements; **customers & debts** (statement, payment, adjustment, reversal, WhatsApp, new link); sales; cash sessions; **reports with Arabic PDF and Excel**; users; exchange rates; shop settings and owner PIN.
- **Cash drawer**: open with a float, close with the counted cash → difference vs expected.

## Screenshots
See the table above (dashboard and the public statement page, captured with Playwright from the local server). No device screenshots of the app (no Android SDK in the build environment); the app screens are covered by widget tests.

## Tech
Laravel 13 · Filament 5 · Sanctum · spatie/permission · activitylog · mPDF · Scramble — Flutter 3.50 · Riverpod 3 · go_router · dio · Drift · mobile_scanner · share_plus — MySQL 8 (SQLite in tests).

## Quick start
```bash
cd backend && cp .env.example .env && composer install && php artisan key:generate
php artisan migrate --seed && php artisan filament:assets && php artisan storage:link
php artisan serve
cd ../mobile && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
Demo logins (password `password`): owner 0590000001 · cashiers 0590000002 / 0590000003. **Owner PIN `1234`.** One fictional shop, 250 products with valid EAN-13 (in-store GS1 prefixes 20/21), 60 customers (35 in debt), 90 days of sales with an evening peak. All names and numbers are fictional.

## Tests
Backend: **111 Pest tests / 622 assertions** (incl. a randomised property test of balance = Σ ledger and the four spec acceptance criteria), Pint clean. Mobile: **35 Flutter tests**, `flutter analyze` 0 issues.

## Roadmap
Bluetooth ESC/POS receipts · automatic WhatsApp reminders (Cloud API) · sales returns · several shops per owner · scale barcodes with embedded weight.

## Credits
Tajawal font — SIL OFL 1.1. Logo and icons made for this project. License: MIT.
