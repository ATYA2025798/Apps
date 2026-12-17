# SPEC 12 — إعمار (I'mar)
> المرجع: `docs/research/12-imar.md` · slug: `imar` · package: `com.atya.imar`

## 1. الأدوار
admin (لوحة: كل شيء) · reviewer (لوحة: تدقيق واعتماد الاستمارات في مناطقه، كشف التكرار) · partner (لوحة: الجهة المانحة/المنفذة — الملفات المخصصة لها، تحديث التنفيذ) · engineer (تطبيق: الحصر الميداني في مناطقه المسندة) · owner (تطبيق: صاحب الوحدة — ملفه فقط).

## 2. الكيانات
- `areas` (المحافظة، الحي، الرمز، polygon اختياري) · `area_user` (إسناد المهندسين والمراجعين)
- `buildings` (الرمز، area_id، lat/lng، الوصف/أقرب معلم، عدد الطوابق، النوع: سكني/مختلط، ضرر هيكلي عام)
- `housing_units` (building_id، الطابق، رقم الوحدة، المساحة م²، عدد الغرف، اسم المالك، رقم هوية المالك (وهمي — يُخزن مشفراً + hash للمطابقة)، جوال، عدد الأفراد، فئات هشة JSON)
- `assessments` (housing_unit_id، engineer_id، damage_level: total|severe|partial|minor|none، صالحة للسكن؟، بنود الضرر JSON، ملاحظات، gps lat/lng/accuracy، captured_at، status: draft|submitted|returned|approved|rejected، review_note، `client_uuid`، version)
- `assessment_photos` (assessment_id، المسار، lat/lng، captured_at، hash)
- `boq_items` (الرمز، الوصف ar/en، الوحدة: م²/م³/عدد، سعر الوحدة minor + العملة، نشط) · `assessment_items` (assessment_id، boq_item_id، الكمية، المجموع)
- `cases` (housing_unit_id، رقم الملف، stage: surveyed|verified|approved|funded|in_progress|handed_over|closed، التكلفة التقديرية، partner_id، owner_access_code hash)
- `case_events` (case_id، من مرحلة، إلى مرحلة، user_id، ملاحظة، at) — سجل زمني غير قابل للتعديل
- `partners` (الاسم، النوع: donor|implementer، جهة اتصال) · `allocations` (partner_id، case_id، المبلغ، التاريخ)
- `duplicate_flags` (unit_a، unit_b، السبب: distance|owner_id|both، المسافة م، status: open|merged|dismissed، resolved_by)
- `appeals` (case_id، النص، صور، status: open|accepted|rejected، الرد)

## 3. قواعد العمل
- المهندس يحصر فقط في مناطقه المسندة؛ الاستمارة تُنشأ وتُحرر بدون إنترنت وتُرسل submitted عند المزامنة؛ إعادة إرسال نفس `client_uuid` لا تنشئ نسخة جديدة.
- **كشف التكرار** عند الاستلام: وحدة أخرى ضمن 15 متراً بنفس الطابق/الرقم، أو نفس hash هوية المالك في منطقة أخرى → duplicate_flag مفتوح؛ لا يمكن اعتماد استمارة عليها علامة مفتوحة.
- الاستمارة المعادة (returned) ترجع للمهندس بملاحظة المراجع وتزيد version؛ يُحتفظ بكل الإصدارات.
- **التكلفة** = Σ (كمية البند × سعر الوحدة)؛ ضرر total يستخدم قالب «إعادة بناء» حسب المساحة.
- **المراحل** تتقدم بالترتيب فقط، وكل انتقال يتطلب صلاحية: verified/approved (reviewer)، funded (admin أو partner عند التخصيص)، in_progress/handed_over (partner المخصص)؛ كل انتقال يُسجل في case_events.
- صاحب البيت يدخل برقم الملف + رمز وصول (يُسلم له ورقياً/برسالة) ويرى المرحلة والسجل فقط؛ يمكنه اعتراض واحد مفتوح في كل مرة.
- التصدير للشركاء يخفي رقم الهوية والجوال.

## 4. الـAPI `/api/v1`
auth · engineer: `GET field/areas` · `GET field/buildings?area_id=&updated_since=` · `POST field/buildings` (idempotent) · `POST field/assessments/batch` (idempotent بـclient_uuid، يعيد الحالة وعلامات التكرار) · `POST field/assessments/{uuid}/photos` (رفع لاحق قابل للاستئناف) · `GET field/assessments/returned` · `GET boq-items?updated_since=` · owner: `POST owner/login` (رقم الملف + الرمز) · `GET owner/case` · `POST owner/appeals`.

## 5. شاشات اللوحة
Dashboard (وحدات محصورة حسب درجة الضرر، بانتظار التدقيق، علامات تكرار مفتوحة، ملفات حسب المرحلة، إجمالي التكلفة التقديرية والممولة) · Map (نقاط ملونة بدرجة الضرر + فلترة بالمنطقة/المرحلة) · Areas · Buildings & Units · Assessments (مراجعة بالصور جنباً إلى جنب، إعادة/اعتماد) · Duplicates (مقارنة ودمج/رفض) · Cases (لوحة كانبان بالمراحل + السجل الزمني) · BOQ catalog · Partners & Allocations · Appeals · Reports (حسب المنطقة/الشريك، تصدير CSV مُخفى الهوية، ملف وحدة PDF عربي) · Users.

## 6. شاشات التطبيق
**المهندس:** مناطقي · مباني المنطقة (قائمة + خريطة) · إضافة مبنى بموقع GPS · وحدات المبنى · استمارة الحصر خطوة بخطوة (الضرر، البنود والكميات، الصور، ملاحظات) · المعادة إليّ · طابور المزامنة (نصوص أولاً ثم الصور) · وضع عدم الاتصال.
**صاحب البيت:** دخول برقم الملف والرمز · حالة ملفي (مسار مراحل مرئي) · السجل · تقديم اعتراض.

## 7. بيانات تجريبية
3 محافظات وهمية، 12 حياً، 400 مبنى بإحداثيات عشوائية داخل حدود وهمية، 1,200 وحدة، استمارات بكل الحالات، 20 علامة تكرار، 60 بنداً في الكتالوج، 4 شركاء، ملفات في كل المراحل، 15 اعتراضاً. كل الأسماء والهويات وهمية.

## 8. معايير القبول
- [ ] استمارة كاملة بـ5 صور تُنشأ بدون إنترنت وتُزامن لاحقاً idempotent، والصور تُستأنف بعد انقطاع.
- [ ] وحدتان ضمن 15م أو بنفس هوية المالك تولّدان علامة تكرار وتمنعان الاعتماد حتى الحل.
- [ ] التكلفة التقديرية تساوي مجموع البنود.
- [ ] المراحل لا تُقفز، وكل انتقال يُسجل بصلاحية صحيحة.
- [ ] مهندس لا يرى إلا مناطقه، وشريك لا يرى إلا ملفاته، وصاحب البيت لا يرى إلا ملفه.
- [ ] التصدير يخفي الهوية والجوال.

## 9. الهوية
**إعمار** · شعار: لبنات متراصة تشكل بيتاً بسقف مائل · Primary `#9A3412` · Accent `#FBBF24` · Ink `#1C1917` · Surface `#FAFAF9` · خط: Tajawal.
