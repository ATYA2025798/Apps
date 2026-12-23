<p align="center"><img src="brand/logo.svg" alt="مولّدي" height="96"></p>

<h3 align="center">مولّدي: قراءة بالصورة، وفاتورة بلا خلاف</h3>

نظام لأصحاب المولدات والمنظومات الشمسية التي تبيع الكهرباء: قراءة، فاتورة، تحصيل، وتسوية آخر اليوم. لوحة تحكم للمالك والمحاسبة، وتطبيق للمحصّل والمشترك.

التعريف الكامل والتصور المستقبلي والكلام الترويجي: [`docs/ABOUT.ar.md`](docs/ABOUT.ar.md)

## المشكلة
مئات المشتركين في دفتر، وقراءة تُكتب باليد فيقع الخلاف، ونقد يصل بلا تسوية، ومالك لا يعرف كم يكلفه الكيلوواط بعد الوقود والزيت.

## لمن؟
| الدور | أين | ماذا يفعل |
|---|---|---|
| صاحب المولّد (admin) | لوحة التحكم | كل شيء: التعرفة، الدورات، الربح، المستخدمون |
| المحاسبة (accountant) | لوحة التحكم | الفواتير والدفعات والتسويات |
| المحصّل (collector) | التطبيق | خطه: قراءات بالصور، قبض، أوامر قطع ووصل، تسكير اليوم |
| المشترك (subscriber) | التطبيق | رصيده وفواتيره وقراءاته وجدول التشغيل |

## ما هو مبني
- المحصّل يعمل بلا إنترنت: القراءات والدفعات تُحفظ على الجهاز وتُرسل عند عودة الاتصال، ولا تتكرر إن أُرسلت مرتين.
- تنبيه على القراءة الشاذة قبل إصدار الفواتير.
- فوترة أسبوعية أو شهرية: بالكيلوواط، أو بالأمبير، أو بمبلغ ثابت.
- الدفعة تسدد أقدم فاتورة أولاً. والدفعة الخاطئة تُلغى بسبب مكتوب وتبقى في السجل.
- اقتراح القطع للمتأخرين، وقائمة بمن سدد وينتظر الوصل.
- تسوية يومية لكل محصّل، وتكلفة الكيلوواط الحقيقية وربح الفترة.
- إيصالات وكشف حساب PDF بالعربية.
- إشعارات على الجوال والتطبيق مغلق: للمشترك فاتورة جديدة ودفعة سُجّلت أو أُلغيت وفصل خطه أو عودته، وللمحصّل أمر قطع أو وصل. جاهزة في الكود وتعمل بعد إضافة حساب Firebase: [`docs/PUSH.ar.md`](docs/PUSH.ar.md).

## التقنية
الخادم: Laravel 13 · PHP 8.3 · Filament 5 · Sanctum · spatie/permission · spatie/activitylog · mPDF · Scramble. التطبيق: Flutter 3.50 · Riverpod · go_router · dio · Drift. قاعدة البيانات MySQL 8، وSQLite للتطوير والاختبار.

## التشغيل
```bash
cd backend && cp .env.example .env    # للتجربة المحلية: DB_CONNECTION=sqlite واحذف باقي أسطر DB_
composer install && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed && php artisan filament:assets
php artisan serve                      # http://localhost:8000/admin
cd ../mobile && flutter pub get && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
العنوان `10.0.2.2` لمحاكي أندرويد. على جوال حقيقي ضع عنوان الخادم.

حسابات التجربة وكلمة مرورها في [`DemoUsersSeeder.php`](backend/database/seeders/DemoUsersSeeder.php): ‏0590000001 المالك، 0590000002 المحاسبة، 0590000003 إلى 0590000005 المحصّلون، 0590000010 مشترك. البيانات التجريبية خيالية، ولا تُستعمل هذه الحسابات على خادم حقيقي.

## الاختبارات
```bash
cd backend && php artisan test && vendor/bin/pint --test
cd ../mobile && flutter analyze && flutter test
```

## مستندات أخرى
[المنتج](PRODUCT.md) · [التحليل](docs/ANALYSIS.md) · [التصميم](docs/DESIGN.md) · [واجهات الخادم](docs/openapi.json) · [إشعارات الجوال](docs/PUSH.ar.md) · [الهوية](brand/BRAND.md)

---

## English
**Muwalledi** runs a neighbourhood generator or solar supplier: meter readings with photos, billing by kWh, ampere or flat fee, cash collection that works offline, disconnection orders, daily collector reconciliation and the real cost per kWh. Admin dashboard in Laravel 13 and Filament 5; Flutter app for collectors and subscribers. Phones ring for new bills, payments, line cuts and collector orders once the owner adds a Firebase account ([`docs/PUSH.ar.md`](docs/PUSH.ar.md)). Setup commands are above; demo data is fictional.
