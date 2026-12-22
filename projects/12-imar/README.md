<p align="center"><img src="brand/logo.svg" alt="إعمار" height="96"></p>

<h3 align="center">إعمار: من حصر الضرر حتى تسليم البيت، في مسار واحد</h3>

> **الحالة:** لوحة التحكم والخادم مبنيان. **تطبيق الجوال غير مبني**: واجهات المهندس وصاحب البيت جاهزة في الخادم، لكن لا يوجد تطبيق يُحمَّل.

التعريف الكامل والتصور المستقبلي والكلام الترويجي: [`docs/ABOUT.ar.md`](docs/ABOUT.ar.md)

## المشكلة
البيت المتضرر يُحصر أكثر من مرة من جهات مختلفة، ولا مسار واحد يربط الحصر بالتدقيق والتمويل والتنفيذ، وصاحب البيت لا يعرف أين وصل ملفه.

## لمن؟
| الدور | أين | ماذا يفعل |
|---|---|---|
| مدير البرنامج (admin) | لوحة التحكم | المناطق، الملفات، التمويل، الشركاء، المستخدمون |
| المراجع (reviewer) | لوحة التحكم | مراجعة الاستمارات بالصور، وحل التكرار |
| الجهة الشريكة (partner) | لوحة التحكم | الملفات المخصصة لها |
| المهندس (engineer) | الخادم فقط حتى الآن | رفع الاستمارات والصور |
| صاحب البيت | الخادم فقط حتى الآن | مرحلة ملفه، وتقديم اعتراض |

## ما هو مبني
- ملف لكل وحدة سكنية داخل مبنى له موقع على خريطة الأضرار.
- مراجعة الاستمارات: إعادة بملاحظة أو اعتماد.
- كشف التكرار ومقارنة الملفين، ولا اعتماد قبل حله.
- تقدير تكلفة ببنود وكميات وأسعار.
- مراحل متتابعة لا يُقفز عنها، وسجل لكل خطوة.
- تخصيص التمويل للشركاء، والاعتراضات، والتقارير، وتصدير يخفي الهوية والجوال، لكنه يُظهر اسم صاحب البيت والموقع.

## التقنية
Laravel 13 · PHP 8.3 · Filament 5 · Sanctum · spatie/permission · spatie/activitylog · mPDF · Scramble. قاعدة البيانات MySQL 8، وSQLite للتطوير والاختبار.

## التشغيل
```bash
cd backend && cp .env.example .env    # للتجربة المحلية: DB_CONNECTION=sqlite واحذف باقي أسطر DB_
composer install && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed && php artisan filament:assets
php artisan serve                      # http://localhost:8000/admin
```
على خادم حقيقي يجب تشغيل المجدول (`php artisan schedule:run` كل دقيقة)، فهو يحذف الصور غير المكتملة.

حسابات التجربة وكلمة مرورها في [`DemoUsersSeeder.php`](backend/database/seeders/DemoUsersSeeder.php): ‏0590000001 مدير، 0590000002 مراجع، 0590000003 شريك، 0590000004 مهندس. البيانات التجريبية خيالية، ولا تُستعمل هذه الحسابات على خادم حقيقي.

## الاختبارات
```bash
cd backend && php artisan test && vendor/bin/pint --test
```

## مستندات أخرى
[التحليل](docs/ANALYSIS.md) · [التصميم](docs/DESIGN.md) · [واجهات الخادم](docs/openapi.json) · [الهوية](brand/BRAND.md)

---

## English
**Imar** tracks each damaged home from damage assessment to handover: review with photos, duplicate detection, itemised cost estimates, stages that cannot be skipped, funding allocation and appeals. **The admin dashboard and the API are built; the mobile app for engineers and owners is not.** Laravel 13, Filament 5, MySQL 8 / SQLite. Setup commands are above; demo data is fictional.
