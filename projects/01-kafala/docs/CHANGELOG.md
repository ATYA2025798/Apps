# Changelog — كفالة

## Unreleased — phone notifications
### Added
- The sponsor's phone rings while the app is closed when a delivery video of their sponsorship is approved (Firebase Cloud Messaging). The text never mentions the child. Off until the owner adds the Firebase files, see `docs/PUSH.ar.md`. New endpoint `POST /push-devices` (sponsors), command `push:test`, sending with retries on its own `push` queue, which the scheduler empties every minute.
- Tests: 169 Pest, 44 Flutter.

## [1.0.2] — 2026-12-17
### Fixed
- Empty states in the dashboard read as broken Arabic («لا يوجد orphan documents», «لا يوجد الأيتام»). Every resource table and orphan relation manager now has its own Arabic empty state («لا توجد وثائق مرفوعة بعد», «لا يوجد أيتام بعد»…), and the relation managers set their labels on the table instead of the deprecated static overrides.
- New guard test (`tests/Feature/Dashboard/ArabicLabelsTest.php`) renders every admin page, relation manager (and its create modal) and dashboard widget empty and fails if an English model name derived from a class (e.g. "orphan document") is shown.
- Tests: 139 Pest.

## [1.0.1] — 2026-12-17 (E2E fixes, see docs/E2E_REPORT.ar.md)
### Fixed
- Quarterly reports are generated per sponsor (+ a staff copy): a co-sponsor no longer sees the other sponsors' names, amounts and receipt numbers (migration adds `quarterly_reports.sponsor_id`).
- `GET /sponsor/payments` returned the sponsorship id as the payment `id`, so `receipt_url` pointed at another payment (403 or wrong receipt).
- A delivery recorded in a session whose earlier deliveries were already reviewed (or a redo after a rejection) failed with "session closed"; the session is now reopened.
- Creating a sponsor from the dashboard crashed (500).
- Documents and updates could not be added from the orphan's view page; untranslated empty states ("orphan documents").
- Orphan documents could be "approved" with no document uploaded.
- A delivery with an unreadable (ffprobe-failed) video could be approved.
- Arabic validation messages were missing (English fallback in the dashboard and the API).
- Tests: 131 Pest (499 assertions).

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
