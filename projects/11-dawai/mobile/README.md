# دوائي — تطبيق Android (Flutter)

تطبيق واحد بواجهتين: **الصيدلي/المالك** (نقطة صرف بالباركود تعمل بدون إنترنت بنظام FEFO، استلام بضاعة، تنبيهات الصلاحية، سوق التبادل، طابور المزامنة) و**المريض** (البحث عن دواء، الصيدليات المتوفر بها بمؤشر فقط، البدائل، «نبّهني عند التوفر»).

One app, two shells: **pharmacist/owner** (offline barcode POS with FEFO, receiving, expiry alerts, exchange board, sync queue) and **patient** (search, nearby availability indicator, alternatives, availability alerts). See [`../docs/SETUP.md`](../docs/SETUP.md#mobile) for running and [`../docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md) for the sync design.

```bash
flutter pub get
dart run build_runner build -d      # Drift code (app_database.g.dart is committed; rerun after schema changes)
flutter analyze && flutter test     # 49 tests
flutter test test_screens --update-goldens   # README screenshots → test_screens/goldens/
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
flutter run -d chrome --dart-define=API_BASE_URL=http://localhost:8000/api/v1   # web build (local DB in the browser)
```
Package `com.atya.dawai` · minSdk 24 · targetSdk 36 · signing read from `android/key.properties` (never committed).
Permissions: Internet, network state, camera (barcode scanning, asked at runtime), coarse location (sort pharmacies by distance, asked at runtime), notifications (asked after a patient or pharmacist signs in; push setup: [`../docs/PUSH.ar.md`](../docs/PUSH.ar.md)).
