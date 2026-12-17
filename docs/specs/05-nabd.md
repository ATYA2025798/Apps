# SPEC 05 — نبض (Nabd)
> المرجع: `docs/research/05-nabd.md` · slug: `nabd` · package: `com.atya.nabd`
> **تنبيه:** التطبيق أداة تنسيق فقط. كل شروط الأهلية "استرشادية" والقرار النهائي لبنك الدم. يُكتب هذا بوضوح في التطبيق.

## 1. الأدوار
admin · hospital_staff (لوحة: طلبات مستشفاه، تأكيد التبرعات) · donor (تطبيق).

## 2. الكيانات
- `hospitals` (اسم، مدينة، عنوان، هاتف بنك الدم، `verified_at`)
- `donors` (الاسم، الهاتف، الجنس، سنة الميلاد، الفصيلة، المدينة، lat/lng تقريبي، `available` bool، `last_donation_at`، `notify_radius_km`)
- `blood_requests` (hospital_id، الفصيلة المطلوبة، نوع المكون: whole|platelets|plasma، الوحدات المطلوبة، الوحدات المستلمة، الإلحاح: critical|urgent|normal، اسم مريض مختصر/حرفان فقط، القسم، expires_at، status: open|fulfilled|expired|cancelled)
- `request_responses` (request_id، donor_id، status: accepted|arrived|donated|no_show|declined، timestamps)
- `donations` (donor_id، hospital_id، request_id nullable، التاريخ، النوع، مؤكد من المستشفى)
- `settings`: فترة الانتظار بعد التبرع بالأيام لكل نوع مكون (افتراضي: whole 56، platelets 7، plasma 28 — **قابلة للتعديل** لأن المعايير تختلف بين الدول من 56 إلى 120 يوماً للدم الكامل).

## 3. قواعد العمل
- **جدول توافق كريات الدم الحمراء** (المتبرع ← المستقبل): O- للجميع؛ O+ → O+,A+,B+,AB+؛ A- → A-,A+,AB-,AB+؛ A+ → A+,AB+؛ B- → B-,B+,AB-,AB+؛ B+ → B+,AB+؛ AB- → AB-,AB+؛ AB+ → AB+. يُكتب كـ enum/خدمة مع Unit tests لكل الـ64 حالة.
- **المطابقة:** متبرع متوافق + available + مضى على آخر تبرع ≥ فترة الانتظار + ضمن نطاقه/مدينته. ترتيب حسب المسافة ثم الأقدم تبرعاً.
- الإشعار على دفعات (أول 20، ثم 20 بعد 15 دقيقة إن لم تكتمل الوحدات).
- اكتمال الوحدات ← fulfilled تلقائياً وإشعار من قبلوا ولم يصلوا بالشكر وإلغاء الحاجة.

## 4. الـAPI `/api/v1`
auth · `GET/PUT donor/profile` · `PUT donor/availability` · `GET donor/eligibility` (التاريخ القادم المسموح) · `GET donor/requests/nearby` · `POST requests/{id}/respond` · `GET donor/donations` · hospital: `POST requests` · `POST responses/{id}/confirm-donation`.

## 5. شاشات اللوحة
Dashboard (طلبات مفتوحة حسب الفصيلة، متبرعون متاحون لكل فصيلة، وقت التلبية المتوسط) · Requests (مع لوحة متابعة الردود لحظياً) · Donors · Hospitals (توثيق) · Donations · Settings (فترات الانتظار).

## 6. شاشات التطبيق
تسجيل (اختيار الفصيلة بشبكة 8 أزرار) · الرئيسية: حالة أهليتي (دائرة عد تنازلي للأيام المتبقية) + مفتاح "متاح" · الطلبات القريبة المتوافقة (بطاقة: المستشفى، الفصيلة، الإلحاح، الوحدات المتبقية) · تفاصيل الطلب: قبول، اتصال، خريطة · سجل تبرعاتي + شارة عدد الأرواح.

## 7. بيانات تجريبية
5 مستشفيات، 300 متبرع بتوزيع فصائل واقعي، 40 طلباً بحالات مختلفة.

## 8. معايير القبول
- [ ] 64 حالة توافق مغطاة بالاختبارات.
- [ ] متبرع لم تنته فترة انتظاره لا يظهر في المطابقة.
- [ ] الطلب لا يُنشأ إلا من مستشفى موثق.
- [ ] لا تُخزن بيانات صحية سوى الفصيلة وتواريخ التبرع.

## 9. الهوية
**نبض** · شعار: قطرة دم بداخلها خط نبض · Primary `#B91C1C` · Accent `#F43F5E` · Surface `#FFF5F5` · خط: Cairo.
