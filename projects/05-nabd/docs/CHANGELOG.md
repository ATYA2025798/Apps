# Changelog

## Unreleased
- Phone notifications while the app is closed (Firebase Cloud Messaging): off until the owner adds the Firebase files, see `docs/PUSH.ar.md`. New endpoint `POST push-devices`, command `push:test`, queued sending with retries.

## 1.0.1 — 2026-12-17 (UI fixes)
- Dashboard: the responses board had an untranslated empty state («لا يوجد request responses») because the relation manager's model label fell back to the class name; it now has Arabic/English labels, and every table has its own Arabic empty-state heading and description.
- Blood groups no longer show as «+O» in RTL: chart axis labels and the «مطلوب O+» notification title are LTR-isolated; the app also isolates blood groups in notification text and in the account avatar.
- App dark mode: the lives-badge title was white on the light-red badge (~2.4:1); it now uses onPrimary (~7.9:1). Muted secondary text uses a dark-mode tone (~9.6:1 instead of ~2.8:1) and the AppBar title carries its colour explicitly.

## 1.0.0 — 2026-12-17
- Brand: logo (blood drop + pulse line), Cairo font, tokens, launcher icon and splash.
- Backend: hospitals with verification, donors, blood requests, responses, notification batches, donations, settings; compatibility engine (red cells, plasma, platelets), eligibility with editable waiting periods, matching by radius/city, batched notifications (`nabd:tick`), automatic fulfilment and closing, policies per role, demo seeder (5 hospitals, 300 donors, 40 requests).
- Dashboard (Filament 5): stats and charts, requests with a live response board, donors, hospitals, donations, settings, users.
- API v1 (25 endpoints) with OpenAPI export.
- Flutter donor app: OTP sign-in, registration grid, eligibility countdown, availability, nearby requests, accept/call/map, donations and lives badge, notifications, Arabic/English, light/dark.
- Tests: 297 backend (Pest), 27 mobile.
