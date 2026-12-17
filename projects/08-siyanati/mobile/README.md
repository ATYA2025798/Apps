# Siyanati — technician app (Flutter)

```bash
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1     # emulator → local backend
flutter analyze && flutter test                                         # 0 issues · 27 tests
flutter test tool/screenshots/render_screens_test.dart --update-goldens # re-render ../screenshots/app-*.png
```

- Package `com.atya.siyanati`, minSdk 24, targetSdk 36. Permissions: Internet, Camera (QR + photos).
- Structure: `lib/core` (theme from `brand/tokens.json`, router, network, storage, l10n, widgets) · `lib/features/{auth,tickets,scan}`.
- Arabic RTL by default, English in «حسابي». Western digits for dates and money.

## Release build (owner)
1. Create your own keystore (never commit it) and `android/key.properties`:
   ```
   storePassword=… keyPassword=… keyAlias=upload storeFile=/path/to/upload-keystore.jks
   ```
2. `flutter build appbundle --dart-define=API_BASE_URL=https://your-domain/api/v1`
3. Upload the `.aab` from `build/app/outputs/bundle/release/` to a closed testing track (see `../docs/PLAY_STORE.md`).

لم يُبنَ APK في بيئة البناء (لا يوجد Android SDK)؛ `flutter analyze` و`flutter test` شُغّلا بنجاح.
