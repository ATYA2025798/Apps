# SPEC 11 — دوائي (Dawai)
> المرجع: `docs/research/11-dawai.md` · slug: `dawai` · package: `com.atya.dawai`

## 1. الأدوار
admin (لوحة الشبكة: كل الصيدليات، الكتالوج المشترك، التقارير العامة) · pharmacy_owner (لوحة + تطبيق: صيدليته فقط، المخزون، الأسعار، الموظفون، التبادل) · pharmacist (تطبيق: الصرف، الاستلام، التنبيهات لصيدليته) · patient (تطبيق: البحث، التنبيه عند التوفر).

## 2. الكيانات
- `pharmacies` (الاسم، العنوان، الحي، lat/lng، الهاتف، ساعات العمل، مناوبة ليلية؟، إظهار في البحث العام؟، نشطة)
- `medicines` (اسم تجاري ar/en، `active_ingredient_id`، التركيز، الشكل: أقراص/شراب/حقن…، حجم العبوة، الباركود، بوصفة فقط؟، مزمن؟) · `active_ingredients` (الاسم)
- `batches` (pharmacy_id، medicine_id، رقم التشغيلة، expiry_date، الكمية الحالية، سعر الشراء minor، سعر البيع minor، المورد)
- `stock_movements` (batch_id، type: receive|dispense|adjust|expire|transfer_out|transfer_in|return، الكمية ±، السبب، user_id، `client_uuid`)
- `dispenses` (pharmacy_id، رقم، الإجمالي minor، طريقة الدفع، وصفة؟ + صورة اختيارية، pharmacist_id، `client_uuid`، dispensed_at) · `dispense_items` (dispense_id، medicine_id، batch_id، الكمية، السعر)
- `exchange_offers` (batch_id، الكمية المعروضة، السعر المخفض، سبب: near_expiry|surplus، تنتهي في، status: open|reserved|closed)
- `transfer_requests` (offer_id، from_pharmacy، to_pharmacy، الكمية، status: requested|accepted|rejected|shipped|received|cancelled)
- `availability_alerts` (patient user_id، medicine_id أو active_ingredient_id، الحي/نصف القطر، notified_at)
- `search_logs` (medicine_id، الحي، found؟) — لقياس الطلب غير الملبّى

## 3. قواعد العمل
- **FEFO:** الصرف يسحب تلقائياً من الدفعة الأقرب انتهاءً ثم التالية؛ دفعة منتهية لا تُصرف أبداً (تُرفض في الخادم حتى لو أُرسلت من تطبيق غير متصل، وتُسجل كتعارض).
- الكمية لا تصبح سالبة؛ مزامنة صرف غير متصل تتجاوز المتاح تُقبل حتى الصفر وتنشئ «تعارض مخزون» للمراجعة.
- مهمة يومية: الدفعات المنتهية → حركة expire تلقائية؛ تنبيهات 90/30 يوماً.
- **الخصوصية:** البحث العام يعرض فقط الصيدليات المفعّل إظهارها، ومؤشر: متوفر (≥ 5 عبوات) / كمية محدودة (1–4) — بدون أرقام وبدون أسعار شراء.
- البدائل = نفس المادة الفعالة + نفس التركيز + نفس الشكل (أو أي شكل مع تمييز).
- **التبادل:** لا يُعرض إلا ما ينتهي بعد 30 يوماً على الأقل؛ قبول الطلب يحجز الكمية؛ الاستلام ينشئ دفعة جديدة لدى المستلم بنفس رقم التشغيلة والانتهاء، وحركتي transfer_out/transfer_in.
- توفر دواء جديد في صيدلية ضمن نطاق تنبيه مريض → إشعار واحد ثم يُغلق التنبيه.
- المبالغ بالـ minor units؛ العملة الافتراضية ₪.

## 4. الـAPI `/api/v1`
auth · public/patient: `GET medicines/search?q=` (اسم/مادة/باركود) · `GET medicines/{id}/availability?lat=&lng=&radius=` · `GET medicines/{id}/alternatives` · `POST availability-alerts` / `DELETE availability-alerts/{id}` · pharmacist: `GET pharmacy/catalog?updated_since=` (الكتالوج + دفعات صيدليته للتخزين المحلي) · `POST pharmacy/dispenses/batch` (idempotent بـclient_uuid) · `POST pharmacy/receipts` (استلام دفعة) · `GET pharmacy/expiry-alerts` · `GET exchange/offers?near=` · `POST exchange/offers` · `POST exchange/offers/{id}/requests` · `POST transfers/{id}/accept|ship|receive`.

## 5. شاشات اللوحة
Dashboard (مبيعات اليوم، قيمة المخزون، قيمة المعرّض للانتهاء خلال 90 يوماً بالشيكل، أكثر الأدوية بحثاً وغير متوفرة، طلبات تبادل معلقة) · Pharmacies · Medicines & Active ingredients (استيراد CSV) · Batches (فلترة بالانتهاء، لون حسب القرب) · Stock movements · Dispenses (فاتورة PDF عربية) · Exchange offers & Transfers · Expiry report · Unmet demand report (من search_logs) · Users · Settings.

## 6. شاشات التطبيق
**المريض:** بحث (نص/مسح باركود العلبة) · نتيجة: الصيدليات المتوفر بها مرتبة بالمسافة + مؤشر التوفر + اتصال/خريطة · البدائل · تنبيهاتي.
**الصيدلي:** نقطة صرف بمسح الباركود (سلة، FEFO تلقائي، يعمل بدون إنترنت) · استلام بضاعة (دواء + تشغيلة + انتهاء + كمية + أسعار) · تنبيهات الصلاحية · عروض التبادل وطلباتي · طابور المزامنة.

## 7. بيانات تجريبية
12 صيدلية وهمية في أحياء وهمية، 300 دواء وهمي/عام بمواد فعالة شائعة (باراسيتامول، أموكسيسيلين، ميتفورمين…)، دفعات بانتهاءات متنوعة (بعضها منتهٍ وبعضها خلال 30/90 يوماً)، 3 أشهر صرف، 8 عروض تبادل، 40 مريضاً وهمياً وتنبيهات.

## 8. معايير القبول
- [ ] صرف كمية تغطي دفعتين يسحب من الأقرب انتهاءً أولاً، ودفعة منتهية لا تُصرف.
- [ ] 200 عملية صرف غير متصلة تُزامن idempotent دون كميات سالبة، والتجاوز يظهر كتعارض.
- [ ] البحث العام لا يكشف كميات أو صيدليات مخفية، ويعيد البدائل بنفس المادة والتركيز.
- [ ] دورة التبادل كاملة تنقل الكمية بين صيدليتين مع حفظ رقم التشغيلة والانتهاء.
- [ ] تقرير المعرّض للانتهاء صحيح بالقيمة.
- [ ] صيدلي لا يرى بيانات صيدلية أخرى، والمريض لا يرى إلا تنبيهاته.

## 9. الهوية
**دوائي** · شعار: كبسولة تتشكل منها نقطة موقع · Primary `#0F766E` · Accent `#F59E0B` · Ink `#0F172A` · Surface `#F0FDFA` · خط: IBM Plex Sans Arabic.
