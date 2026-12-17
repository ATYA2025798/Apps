# Changelog

## 1.0.0 — 2026-12-17
- Brand: logo (blood drop + pulse line), Cairo font, tokens, launcher icon and splash.
- Backend: hospitals with verification, donors, blood requests, responses, notification batches, donations, settings; compatibility engine (red cells, plasma, platelets), eligibility with editable waiting periods, matching by radius/city, batched notifications (`nabd:tick`), automatic fulfilment and closing, policies per role, demo seeder (5 hospitals, 300 donors, 40 requests).
- Dashboard (Filament 5): stats and charts, requests with a live response board, donors, hospitals, donations, settings, users.
- API v1 (25 endpoints) with OpenAPI export.
- Flutter donor app: OTP sign-in, registration grid, eligibility countdown, availability, nearby requests, accept/call/map, donations and lives badge, notifications, Arabic/English, light/dark.
- Tests: 297 backend (Pest), 27 mobile.
