# SPEC 13 — مولّدي (Muwalledi)
> المرجع: `docs/research/13-muwalledi.md` · slug: `muwalledi` · package: `com.atya.muwalledi`

## 1. الأدوار
admin (لوحة: صاحب المولد — كل شيء) · accountant (لوحة: الفواتير، الدفعات، المصاريف، التقارير) · collector (تطبيق: مساره، القراءات، التحصيل، القطع/الوصل) · subscriber (تطبيق: حسابه فقط).

## 2. الكيانات
- `power_sources` (الاسم، النوع: diesel|solar|hybrid، القدرة kVA، الموقع، نشط)
- `lines` (اسم الخط/اللوحة، power_source_id، المنطقة، collector_id المسؤول، ترتيب المسار)
- `subscribers` (رقم الاشتراك، الاسم، الجوال، العنوان/وصف المكان، lat/lng، line_id، الفئة: residential|commercial|tent_point، billing_type: metered|ampere|flat، الأمبير المتعاقد، status: active|suspended|disconnected|closed، ترتيب في المسار، user_id)
- `meters` (subscriber_id، الرقم التسلسلي، قراءة البداية، installed_at، removed_at)
- `tariffs` (billing_type، الفئة، سعر الكيلوواط minor أو سعر الأمبير أو المقطوع، العملة، effective_from) · `settings.official_cap_per_kwh`
- `meter_readings` (meter_id، القيمة، الصورة، read_at، collector_id، lat/lng، flag: none|anomaly_high|anomaly_zero|rollover، `client_uuid`)
- `billing_periods` (من، إلى، النوع: weekly|monthly، status: open|issued|closed)
- `bills` (subscriber_id، period_id، القراءة السابقة/الحالية، الاستهلاك kWh، التعرفة المطبقة، المبلغ minor، الرصيد السابق، الإجمالي، due_date، status: unpaid|partial|paid)
- `payments` (subscriber_id، المبلغ، طريقة: cash|transfer|wallet، المرجع، collector_id، paid_at، رقم إيصال، `client_uuid`) — تُطبّق على أقدم فاتورة أولاً
- `ledger_entries` (subscriber_id، type: bill|payment|adjustment|reconnect_fee، المبلغ ±، المرجع) — الرصيد = Σ القيود
- `service_orders` (subscriber_id، type: disconnect|reconnect، السبب، status: pending|done|cancelled، assigned_to، done_at، `client_uuid`)
- `fuel_logs` (power_source_id، اللترات، سعر اللتر، التاريخ، ساعات التشغيل، kWh المنتجة إن توفرت) · `expenses` (الفئة: maintenance|salary|oil|parts|other، المبلغ، التاريخ)
- `schedules` (power_source_id، الأيام، من/إلى) · `announcements` (النص، الخطوط المستهدفة، starts_at، ends_at — انقطاع مخطط/عطل)
- `collection_sessions` (collector_id، اليوم، المحصّل نقداً، المسلَّم، الفرق) — تسوية يومية

## 3. قواعد العمل
- **القراءة** يجب أن تكون ≥ السابقة لنفس العداد؛ الأقل تُرفض إلا بعلامة rollover/استبدال عداد من admin. استهلاك > 3× متوسط آخر 4 دورات → anomaly_high؛ صفر لاشتراك نشط → anomaly_zero. صورة العداد إلزامية للقراءة من التطبيق.
- **الفاتورة:** metered = (الحالية − السابقة) × تعرفة السريان في نهاية الدورة؛ ampere = الأمبير × سعر الأمبير للدورة؛ flat = المبلغ المقطوع. إصدار الدورة ينشئ فاتورة لكل مشترك نشط لديه قراءة (metered) أو تلقائياً (الباقي)، ويُبلغ بالناقص.
- تعرفة kWh أعلى من `official_cap_per_kwh` تُحفظ لكن بتحذير ظاهر في اللوحة والتقرير.
- **الدفعة** تُطبق على أقدم فاتورة غير مدفوعة (partial/paid)؛ الزائد رصيد دائن.
- **القطع:** مشترك رصيده المدين > حد الإعدادات أو فاتورة متأخرة > N أيام → اقتراح أمر قطع؛ admin يعتمد؛ الوصل بعد السداد (+ رسوم وصل اختيارية).
- **التسوية اليومية:** مجموع دفعات المحصّل النقدية لليوم = المبلغ المسلّم، والفرق يظهر.
- **تكلفة الكيلوواط** = (الوقود + المصاريف للفترة) ÷ kWh المفوترة؛ هامش الربح = الإيراد − التكلفة.
- المبالغ بالـ minor units، العملة الافتراضية ₪ مع دعم $.

## 4. الـAPI `/api/v1`
auth · collector: `GET collector/route?updated_since=` (مشتركو خطوطه + آخر قراءة + الرصيد) · `POST collector/readings/batch` (idempotent، يعيد الأعلام) · `POST collector/readings/{uuid}/photo` · `POST collector/payments/batch` (idempotent، يعيد رقم الإيصال) · `GET collector/service-orders` · `POST collector/service-orders/{id}/done` · `POST collector/sessions/close` · subscriber: `GET me/account` (الرصيد + آخر فاتورة) · `GET me/bills` · `GET me/readings` (مع روابط الصور) · `GET me/schedule` (الجدول + الإعلانات النشطة) · `GET bills/{id}/receipt.pdf`.

## 5. شاشات اللوحة
Dashboard (المستحق الكلي، المحصّل هذا الأسبوع، نسبة التحصيل، قراءات شاذة للمراجعة، اقتراحات قطع، تكلفة الكيلوواط مقابل سعر البيع) · Power sources & Lines · Subscribers (كشف حساب PDF + رابط واتساب) · Meters · Tariffs (مع تحذير السقف) · Readings (مراجعة بالصورة) · Billing periods (إصدار الدورة) · Bills · Payments (إيصال PDF عربي) · Service orders · Collection sessions (تسوية المحصّلين) · Fuel & Expenses · Schedules & Announcements · Reports (إيراد/تكلفة/ربح لكل مصدر وفترة، أعلى المتأخرين، استهلاك حسب الخط) · Users · Settings.

## 6. شاشات التطبيق
**المحصّل:** مساري اليوم (قائمة مرتبة + حالة كل مشترك) · بطاقة المشترك (الرصيد، آخر قراءة) · إدخال قراءة + تصوير العداد · تحصيل دفعة + إيصال (مشاركة واتساب/PDF) · أوامر القطع والوصل · إغلاق اليوم (التسوية) · طابور المزامنة · وضع عدم الاتصال.
**المشترك:** رصيدي وآخر فاتورة · فواتيري · قراءاتي بالصور · جدول التشغيل والإعلانات.

## 7. بيانات تجريبية
مصدران (ديزل + شمسي)، 6 خطوط، 3 محصّلين، 400 مشترك وهمي بأنواع الفوترة الثلاثة، 12 أسبوعاً من القراءات والفواتير والدفعات (مع قراءات شاذة وديون متراكمة)، سجل وقود ومصاريف، 5 أوامر قطع، إعلانان. كل الأسماء والأرقام وهمية.

## 8. معايير القبول
- [ ] قراءة أقل من السابقة تُرفض، والاستهلاك الشاذ يُعلَّم، وصورة العداد مطلوبة من التطبيق.
- [ ] إصدار دورة أسبوعية يحسب الأنواع الثلاثة صحيحاً مع التعرفة السارية، ويحذّر من تجاوز السقف.
- [ ] 200 قراءة ودفعة غير متصلة تُزامن idempotent، والدفعة تُطبق على أقدم فاتورة.
- [ ] اقتراح القطع يظهر حسب القاعدة، والوصل بعد السداد.
- [ ] تسوية المحصّل اليومية تُظهر الفرق الصحيح.
- [ ] تكلفة الكيلوواط وهامش الربح صحيحان في التقرير.
- [ ] المحصّل لا يرى إلا خطوطه، والمشترك لا يرى إلا حسابه.

## 9. الهوية
**مولّدي** · شعار: برق داخل ترس يشكل حرف «م» · Primary `#1E3A8A` · Accent `#FACC15` · Ink `#0B1220` · Surface `#EFF6FF` · خط: Cairo.
