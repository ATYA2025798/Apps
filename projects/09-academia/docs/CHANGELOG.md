# Changelog

## Unreleased — phone notifications
- The student's phone rings while the app is closed: up to an hour before a session, when the office cancels a session or puts it back, when the group's coming sessions move, and once for an installment due today or tomorrow (from 10:00 Gaza time, without the amount). Firebase Cloud Messaging, off until the owner adds the Firebase files, see `docs/PUSH.ar.md`.
- New endpoint `POST push-devices`, commands `reminders:send` (every minute, each reminder once) and `push:test`, queued sending with retries. **The server now needs the scheduler cron** (`docs/DEPLOYMENT.md`).
- 183 Pest tests, 37 Flutter tests.

## 1.0.2 — 2026-12-17 (UI fixes)
- Public course page: the registration honeypot is now visually hidden in place (clip) instead of `left:-9999px`, which made the RTL page ~10,000px wide.
- Attendance method is no longer shown as the raw code "qr" in the trainer app: the API now returns `method_label` («مسح رمز QR» / «يدوي» / «تلقائي»), with an Arabic/English fallback in the app.
- 134 Pest tests, 26 Flutter tests.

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
