# Changelog

## 1.0.1 — 2026-12-17 (E2E review)
- Certificates are refused while the group still has sessions to hold (new blocker `in_progress`, also in the app).
- Arabic validation and API 401/403 messages; "إضافة تقييم" label.
- Receipt/serial year in Asia/Gaza; payment/certificate transactions retried on MySQL deadlock.
- PDF: closing quote of titles ending with a Latin word; hall screen subtitle separator; seed data never dated in the future.
- 132 Pest tests. Full report: `docs/E2E_REPORT.ar.md`.

## 1.0.0 — 2026-12-17
First complete version (MVP from `docs/specs/09-academia.md`).
- Brand identity (logo, icons, tokens, Filament + Flutter themes).
- Laravel 13 backend: courses, trainers, rooms, groups with auto-generated sessions, students, enrollments and installments, attendance, assessments and grades, certificates, pre-registrations; rotating HMAC attendance QR; certificate eligibility, bulk issuing, revocation, PDF and public verification; WhatsApp reminders via `wa.me`.
- Filament 5 dashboard with KPIs, weekly calendar, live attendance, gradebook; public catalog and verification pages; full-screen hall QR display.
- REST API (20 endpoints) with OpenAPI export; 124 Pest tests.
- Flutter app for students and trainers; 25 tests.
