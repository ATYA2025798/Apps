# عيادتي — تطبيق Android (Flutter)

تطبيق المريض والطبيب. التفاصيل في `../README.md` و `../docs/`.

## التشغيل
```bash
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

## البنية
```
lib/core/      theme (من brand/tokens.json) · router (حسب الدور) · network (dio + CachedApi بنسخة محفوظة) · realtime (QueueLive: عميل Reverb + polling 15 ث) · storage · l10n (ar/en)
lib/features/  auth (OTP للمريض، كلمة مرور للطبيب) · booking (العيادة، الطبيب، الخانات، مواعيدي) · ticket (دوري) · doctor (زر التالي)
```
لا يوجد Drift/outbox في هذا التطبيق عمداً: الحجز يحتاج تأكيداً فورياً من الخادم (الخانات تتغير كل دقيقة)، والطابور مشترك لحظياً مع الاستقبال والشاشة. آخر نسخة ناجحة من البيانات تُحفظ في SharedPreferences وتُعرض عند الانقطاع، وطلب الحجز يحمل `client_uuid` فلا يتكرر عند إعادة المحاولة.

## الاختبارات
إشعار «اقترب دورك» والتطبيق مغلق (`lib/core/push`) يعمل بعد إضافة ملفي Firebase: `../docs/PUSH.ar.md`. بدونهما يُبنى التطبيق ويعمل كالمعتاد.

`flutter test` → 23 اختباراً (QueueLive: الاشتراك والـping والـpolling، النماذج وقاعدة «بقي 3»، التوجيه حسب الدور، تدفق الدخول OTP وكلمة المرور، دوري، الحجز بـclient_uuid، الإلغاء، شاشة الطبيب). `flutter analyze` → 0 ملاحظات.

## الإصدار
1. ضع keystore الخاص بك و `android/key.properties` (لا يُرفعان إلى git).
2. `flutter build appbundle --dart-define=API_BASE_URL=https://your-domain/api/v1`
3. الأيقونات وشاشة البداية: `dart run flutter_launcher_icons` و `dart run flutter_native_splash:create`.

لم يُبنَ APK في بيئة البناء (Android SDK غير متاح: dl.google.com محجوب).
