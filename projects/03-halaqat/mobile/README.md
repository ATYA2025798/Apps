# حلقات — تطبيق Android (Flutter)

تطبيق المعلم وولي الأمر. التفاصيل في `../README.md` و `../docs/`.

## التشغيل
```bash
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

## البنية
```
lib/core/      theme (من brand/tokens.json) · router (حسب الدور) · network (dio + CachedApi) · db (Drift: outbox, cached_json) · sync · quran (QuranMeta من assets/data) · l10n (ar/en)
lib/features/  auth · teacher (الحلقة، التسميع، طابور المزامنة) · student (الخريطة، الورد، السجل، الحضور) · parent (أبنائي، الإشعارات)
assets/data/   quran-metadata.json (Tanzil, CC BY 3.0) + ATTRIBUTION.md
```

إشعار الغياب والتطبيق مغلق (`lib/core/push`) يعمل بعد إضافة حساب Firebase: `../docs/PUSH.ar.md`. بدونه يُبنى التطبيق ويعمل كالمعتاد.

## الاختبارات
`flutter test` → 30 اختباراً (QuranMeta، SyncService والـoutbox، تدفق الدخول، شاشة الحلقة والحضور، نموذج التسميع، خريطة 604 صفحة، تدفق ولي الأمر).
لقطات golden اختيارية: `flutter test test_screenshots --update-goldens` (ليست ضمن التشغيل العادي).

## الإصدار
1. ضع keystore الخاص بك و `android/key.properties` (لا يُرفعان إلى git).
2. `flutter build appbundle --dart-define=API_BASE_URL=https://your-domain/api/v1`
3. الأيقونات وشاشة البداية: `dart run flutter_launcher_icons` و `dart run flutter_native_splash:create`.

لم يُبنَ APK في بيئة البناء (Android SDK غير متاح: dl.google.com محجوب).
