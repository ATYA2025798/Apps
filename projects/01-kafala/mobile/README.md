# كفالة — تطبيق Flutter

تطبيق Android لدورين: **الوسيط الميداني** (يعمل بدون إنترنت) و**الكافل**. التفاصيل الكاملة في [`../docs/SETUP.md`](../docs/SETUP.md) و[`../docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md).

```bash
flutter pub get
flutter analyze        # 0 issues
flutter test           # 44 tests
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

```
lib/
  core/      config · theme (from brand/tokens.json) · l10n (ar, en) · network (dio) · storage · db (Drift) · sync (outbox, tus, upload queue) · router · widgets
  features/  auth · agent · sponsor   (data/ + presentation/)
```
- **الإشعارات** (`lib/core/push`): يرن جوال الكافل عند اعتماد فيديو، بعد إضافة حساب Firebase: [`../docs/PUSH.ar.md`](../docs/PUSH.ar.md). بدونه يُبنى التطبيق ويعمل كالمعتاد.
- `applicationId com.atya.kafala`, `minSdk 24`, `targetSdk 36`. Release signing from `android/key.properties` (not committed).
- Drift code is generated (`dart run build_runner build`); the generated `app_database.g.dart` is committed so the app builds without codegen.
