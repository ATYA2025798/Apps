# دكاني — تطبيق Android (Flutter)

نقطة بيع ودفتر ديون يعمل بالكامل بدون إنترنت (Drift + صندوق صادر)، للمالك والكاشير.
Offline-first till and credit book for the shop owner and cashiers. See [`../docs/SETUP.md`](../docs/SETUP.md#mobile) for running,
testing and release builds, and [`../docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md) for the sync design.

```bash
flutter pub get
dart run build_runner build -d      # Drift code (app_database.g.dart is committed, rerun after schema changes)
flutter test
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
Package `com.atya.dukkani` · minSdk 24 · targetSdk 36 · signing read from `android/key.properties` (never committed).
Permissions: Internet, network state, camera (barcode scanning, asked at runtime).
