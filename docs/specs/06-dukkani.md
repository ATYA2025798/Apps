# SPEC 06 — دكاني (Dukkani)
> المرجع: `docs/research/06-dukkani.md` · slug: `dukkani` · package: `com.atya.dukkani`

## 1. الأدوار
owner (لوحة + تطبيق: كل شيء) · cashier (تطبيق: البيع وتسديد الديون فقط، لا يرى الأرباح) · customer (صفحة كشف حساب عامة برابط).

## 2. الكيانات
- `shops` (اسم، هاتف، عنوان، العملة الأساسية ILS، شعار) — تصميم multi-tenant بسيط بعمود `shop_id`
- `categories` · `products` (الاسم، الباركود، الوحدة: حبة/كيلو/علبة، سعر الشراء، سعر البيع، الكمية، حد التنبيه، صورة، يُباع بالوزن bool)
- `suppliers` · `purchases` + `purchase_items` (تزيد المخزون وتحدّث سعر الشراء المتوسط)
- `customers` (الاسم، الهاتف، `credit_limit`، `balance` مشتق، `statement_token`)
- `sales` (رقم، cashier_id، customer_id nullable، الإجمالي، الخصم، طريقة الدفع: cash|app|debt|mixed، المدفوع نقداً، المبلغ على الدين، العملة، سعر الصرف، `client_uuid`، created_offline bool)
- `sale_items` (product_id، الكمية، سعر البيع، سعر الشراء وقتها لحساب الربح)
- `ledger_entries` (customer_id، النوع: debt|payment|adjustment، المبلغ بالعملة الأساسية، sale_id nullable، ملاحظة) — **دفتر الديون مبني كـ ledger**، الرصيد = مجموع القيود (لا يُخزن رصيد قابل للتعديل يدوياً).
- `stock_movements` (product_id، الكمية ±، السبب: sale|purchase|adjust|damage)
- `exchange_rates` (USD→ILS لكل يوم يدخله المالك)
- `cash_sessions` (cashier_id، رصيد البداية، رصيد النهاية المعدود، الفرق)

## 3. قواعد العمل
- بيع بالدين يتجاوز `credit_limit` يطلب تأكيد المالك (PIN).
- كل عملية مالية = قيد، لا حذف؛ التصحيح بقيد عكسي.
- رسالة كشف الحساب: رابط wa.me بنص "رصيدك لدى دكان X هو Y ₪" + رابط الصفحة العامة.
- الربح اليومي = Σ (سعر البيع − سعر الشراء وقتها) × الكمية.

## 4. الـAPI `/api/v1`
auth · `GET sync/catalog?since=` · `POST sales/batch` (idempotent) · `GET customers?since=` · `POST customers/{id}/payments` · `GET reports/daily?date=` (owner) · `POST cash-sessions/open|close`.

## 5. شاشات اللوحة
Dashboard (مبيعات اليوم، الربح، إجمالي الديون المستحقة، أصناف قاربت النفاد، أفضل 10 أصناف) · Products (استيراد CSV، طباعة ملصقات باركود) · Purchases · Suppliers · **Customers & Debts** (كشف حساب لكل زبون بالقيود، زر واتساب) · Sales · Reports (يومي/شهري، PDF وExcel) · Cash Sessions · Users · Exchange Rates.

## 6. شاشات التطبيق (يعمل بالكامل بدون إنترنت — Drift)
**شاشة البيع:** بحث + مسح باركود بالكاميرا + شبكة أصناف بالصور، سلة جانبية/سفلية، أزرار دفع كبيرة (نقدي/دين/مختلط) · اختيار زبون سريع · إيصال (مشاركة صورة أو طباعة بلوتوث ESC/POS كميزة اختيارية) · **الديون:** قائمة الزبائن بالرصيد، تسديد، كشف حساب · المخزون · تقرير اليوم (للمالك) · مؤشر مزامنة.

## 7. بيانات تجريبية
بقالة واحدة، 250 صنفاً بباركودات EAN-13 صالحة، 60 زبوناً منهم 35 عليهم ديون، 90 يوم مبيعات واقعية (ذروة مساءً).

## 8. معايير القبول
- [ ] رصيد الزبون = مجموع القيود دائماً (اختبار خصائص/عشوائي).
- [ ] بيع 100 فاتورة offline ثم مزامنة دون تكرار.
- [ ] الكاشير لا يصل لتقارير الربح (Policy test).
- [ ] صفحة كشف الحساب العامة تعرض بيانات الزبون فقط عبر token.

## 9. الهوية
**دكاني** · شعار: مظلة دكان مخططة · Primary `#EA580C` · Accent `#1E293B` · Surface `#FFFAF5` · خط: Tajawal.
