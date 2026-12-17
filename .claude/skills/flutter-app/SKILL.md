---
name: flutter-app
description: Build the Flutter Android app for one app - Riverpod, go_router, dio, Drift offline outbox sync, Arabic RTL, brand theme, role-based navigation, tests. Use in phase P5 of build-next-app.
---

# Flutter app (P5)

Location: `projects/NN-slug/mobile/`. Follow `docs/STANDARDS.md`.

## Setup
```bash
flutter create --org com.atya --project-name <slug> --platforms android mobile
```
Dependencies: flutter_riverpod, riverpod_annotation, go_router, dio, drift + drift_flutter, flutter_secure_storage, intl, flutter_localizations, connectivity_plus, uuid, cached_network_image, + feature-specific (mobile_scanner for QR/barcode, camera/image_picker, signature, video_player, video_compress, a tus client, geolocator, fl_chart). Check each package's latest version and pub.dev health before adding; prefer well-maintained ones.
Dev: build_runner, riverpod_generator, drift_dev, flutter_lints, mocktail, flutter_launcher_icons, flutter_native_splash.

Android: `targetSdk 36`, `minSdk 24`, permissions only as needed with Arabic rationale strings, no committed signing config.

## Architecture
```
lib/core/{theme,router,network,storage,sync,l10n,widgets}
lib/features/<feature>/{data,presentation}
```
- **Auth:** login → token in secure storage → `me` endpoint gives role → go_router redirects to the role's shell (bottom nav per role as in spec §6).
- **Network:** dio with base URL from `--dart-define`, auth interceptor, retry with backoff, Arabic error messages mapped from API errors.
- **Offline (when the spec requires it):** Drift tables mirror the needed server data + `outbox` table (`id, client_uuid, endpoint, payload_json, attempts, last_error, created_at`). Repositories write locally first, enqueue, and a `SyncService` pushes (batched) then pulls `updated_since`. Show a sync badge (pending count) and an offline banner. Respect server per-item results; surface conflicts.
- **Large uploads (Kafala video):** compress, then tus upload in chunks with persisted offset so it resumes after app restart; upload queue screen with progress and retry.

## UI rules
- Theme from brand tokens (light/dark), fonts bundled, RTL default with a language switch.
- Every screen: loading skeleton, empty state (illustration-free icon + Arabic text + action), error with retry, offline awareness.
- Big touch targets (≥ 48dp) for field use; key actions reachable with one thumb.
- Numbers: show Arabic-Indic or Western digits per user setting (default Western for money/phones).
- Accessibility: semantic labels on icon buttons, text scales to 1.3 without overflow.

## Tests
- Unit: repositories, sync outbox logic (retry, idempotency), any client-side rule (e.g. Takiya duplicate check, Nabd eligibility countdown).
- Widget tests: login flow, the app's main screen per role, one form validation.
- `flutter analyze` must report 0 errors (warnings explained).

## Deliverables
- App runs against the local backend: document `flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1`.
- `mobile/README.md` section in the project docs (build, flavors, release build steps with the owner's own keystore — never generated or committed).
- If a build environment exists: `flutter build apk --debug` and note the size; don't commit the APK.
