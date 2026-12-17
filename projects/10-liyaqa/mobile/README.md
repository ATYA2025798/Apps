# تكية — تطبيق Android (Flutter)

Distributor (offline QR scanner) and donor app. See [`../docs/SETUP.md`](../docs/SETUP.md#mobile) for running, testing and release builds,
and [`../docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md) for the offline sync design.

```bash
flutter pub get
flutter test
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
Package `com.atya.takiya` · minSdk 24 · targetSdk 36 · signing read from `android/key.properties` (never committed).
