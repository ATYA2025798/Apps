# Liyaqa — Flutter app

One Android app with three shells chosen by the account role: **member** (card, classes, bookings, progress), **reception** (offline door scanner, manual search, sync queue — admins land here too) and **trainer** (trainees, measurements, plan, attendance).

## Run
```bash
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
flutter analyze          # 0 issues
flutter test             # 51 tests
flutter test test_screens --update-goldens   # README screenshots → test_screens/goldens/
```
Code generation (after changing Drift tables): `dart run build_runner build --delete-conflicting-outputs`. Localisation: `flutter gen-l10n` (ARB in `lib/core/l10n`, Arabic is the template).

## Structure
`lib/core` (config, theme from brand tokens, router, dio client with retry, Drift DB, sync, l10n, widgets) · `lib/features/{auth,member,reception,trainer}/{data,presentation}`.
Offline door: `features/reception/data/access_rules.dart` (same rule and test cases as the backend's `App\Domain\AccessRules`) + `core/sync/sync_service.dart` (push outbox → pull sections → pull member deltas).
Phone notifications (members): `core/push`, on once the Firebase files are added: `../docs/PUSH.ar.md`. Without them the app builds and works as usual.

## Release build
No signing config is committed. Create your own keystore and `android/key.properties`:
```
storePassword=…
keyPassword=…
keyAlias=upload
storeFile=/absolute/path/upload-keystore.jks
```
then `flutter build appbundle --dart-define=API_BASE_URL=https://your-domain/api/v1`. Without `key.properties` release builds fall back to the debug key (never upload those).
`applicationId com.atya.liyaqa`, minSdk 24, targetSdk 36. Permissions: INTERNET, ACCESS_NETWORK_STATE, CAMERA (runtime, scanner only), POST_NOTIFICATIONS (runtime, members only).

لم يُبنَ APK في بيئة البناء (Android SDK غير متاح: dl.google.com محجوب)؛ تم تشغيل `flutter analyze` و`flutter test` فقط.
