# Changelog — كفالة

## [1.0.0] — 2026-12-17
### Added
- Brand identity: logo (hands + star), Arabic wordmark as paths, tokens, adaptive icon, BRAND.md with WCAG contrast table.
- Laravel 13 backend: 14 tables, 15 enums, business-rule Actions, policies for every model, spatie roles (admin, officer, agent, sponsor), activity log.
- Filament 5 dashboard (Arabic RTL, phone login): 9 resources, delivery review with video player/signature/approve/reject/WhatsApp, 4 widgets, settings page, quarterly report generation.
- REST API v1 (27 endpoints) with Sanctum, idempotent offline endpoints, sync endpoint, built-in tus 1.0.0 resumable uploads.
- Arabic PDFs (receipt, quarterly report) with mPDF + IBM Plex Sans Arabic; scheduled quarterly reports.
- Public sponsor page `/v/{token}` with view tracking, expiry and privacy levels.
- Flutter app: agent (offline due list, recorder with 3-min limit, signature, upload queue, orphan updates) and sponsor (sponsorships, delivery timeline with video, receipts, reports), AR/EN, light/dark.
- Tests: 121 Pest (463 assertions) incl. AC1–AC6; 26 Flutter tests.
