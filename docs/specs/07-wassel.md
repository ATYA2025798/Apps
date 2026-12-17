# SPEC 07 — وصّل (Wassel)
> المرجع: `docs/research/07-wassel.md` · slug: `wassel` · package: `com.atya.wassel`

## 1. الأدوار
admin (شركة التوصيل) · dispatcher (لوحة: الطلبات والتعيين) · merchant (لوحة محدودة/بوابة: يضيف طلباته ويرى تسوياته) · driver (تطبيق) · customer (صفحة تتبع عامة).

## 2. الكيانات
- `merchants` (اسم المتجر، هاتف، عنوان الاستلام، نسبة/رسوم متفق عليها)
- `zones` (اسم المنطقة، رسوم التوصيل، polygon اختياري)
- `customers` (الاسم، الهاتف) · `addresses` (customer_id، zone_id، **وصف نصي** "قرب مسجد..."، lat/lng اختياري، عدد مرات الاستخدام)
- `drivers` (الاسم، الهاتف، نوع المركبة، status: offline|available|busy، آخر موقع، آخر تحديث)
- `orders` (رقم، merchant_id، customer_id، address_id، قيمة البضاعة، **المبلغ المطلوب تحصيله COD**، رسوم التوصيل، من يدفع الرسوم: customer|merchant، ملاحظات، status: new|assigned|picked_up|on_the_way|delivered|failed|returned، driver_id، `tracking_token`، timestamps لكل حالة)
- `order_events` (order_id، الحالة، الفاعل، lat/lng، ملاحظة، صورة)
- `proofs` (order_id، صورة، اسم المستلم، توقيع اختياري)
- `driver_settlements` (driver_id، التاريخ، المحصل الإجمالي، رسوم التوصيل، عمولة السائق، المسلم للشركة، الفرق، status: open|closed)
- `merchant_settlements` (merchant_id، الفترة، مستحق للمتجر = COD المحصل − الرسوم إذا على المتجر، status: pending|paid)

## 3. قواعد العمل
- **التسوية اليومية للسائق:** كل طلب delivered يضيف COD لعهدة السائق. عند إغلاق اليوم: السائق يسلم النقد، الموزع يدخل المبلغ المستلم، النظام يحسب الفرق.
- فشل التسليم يتطلب سبباً من قائمة + صورة اختياري؛ 2 محاولات ثم returned.
- تتبع موقع السائق كل 30 ثانية أثناء on_the_way فقط (لا تتبع خارج العمل — خصوصية).

## 4. الـAPI `/api/v1`
auth · driver: `GET driver/orders` · `POST orders/{id}/status` (مع صورة) · `POST driver/location` · `GET driver/settlement/today` · merchant: `POST merchant/orders` · `GET merchant/settlements` · public: `/t/{token}` صفحة تتبع (الحالة، اسم السائق الأول، زر اتصال، خريطة مبسطة عند on_the_way).
Real-time: Laravel Reverb لقناة الموزع.

## 5. شاشات اللوحة
Dashboard (طلبات اليوم بالحالات، نسبة النجاح، متوسط وقت التوصيل، نقد مع السائقين الآن) · **Dispatch Board** (أعمدة الحالات + قائمة السائقين المتاحين، تعيين بالسحب) · **Live Map** (Leaflet + OpenStreetMap) · Orders · Merchants · Drivers · Zones · Driver Settlements · Merchant Settlements · Reports.

## 6. شاشات التطبيق (السائق)
مفتاح "أنا متاح" · طلباتي مرتبة · تفاصيل الطلب (الوصف النصي بارز، زر اتصال، زر خرائط إن وُجد دبوس) · تغيير الحالة بخطوات · إثبات التسليم (كاميرا) · **عهدتي اليوم** (المحصل، المطلوب تسليمه) · سجل.

## 7. بيانات تجريبية
8 متاجر، 12 سائقاً، 10 مناطق، 1500 طلب لـ30 يوماً، تسويات مغلقة ومفتوحة.

## 8. معايير القبول
- [ ] حساب التسويات مغطى باختبارات (رسوم على الزبون/المتجر، فشل، إرجاع).
- [ ] صفحة التتبع لا تكشف هاتف الزبون أو عنوانه الكامل.
- [ ] تتبع الموقع يتوقف تلقائياً خارج حالة on_the_way.

## 9. الهوية
**وصّل** · شعار: سهم سريع يشكل حرف "و" · Primary `#FACC15` · Accent `#0A0A0A` · Surface `#FFFDF0` · خط: Cairo (عناوين ثقيلة).
