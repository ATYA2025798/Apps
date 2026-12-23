# Changelog

## Unreleased
- Phone notification "your turn is near" while the app is closed (Firebase Cloud Messaging): off until the owner adds the Firebase files, see `docs/PUSH.ar.md`. New endpoint `POST push-devices`, command `push:test`, queued sending with retries.

## 1.0.0 — 2026-12-17
First version (MVP from docs/specs/04-eyadati.md).
- Unified queue (appointments + walk-ins, 1-in-N, gap filling, late arrivals as walk-ins, promote/restore), estimated wait from the last 10 visits, auto-skip after 10 minutes.
- Booking with weekly schedules and exceptions; no double booking (row lock + unique slot key); idempotent app bookings.
- Filament 5 dashboard: KPIs, queue board, appointments (phone booking, check-in, cancel, WhatsApp reminder), doctors & schedules, patients, users, clinic settings.
- Public pages: TV display with Arabic speech (Reverb + polling), booking without an account, tracking/cancel link.
- REST API v1 (25 routes) with OTP sign-in for patients; OpenAPI export.
- Flutter app: patient (OTP, booking, my turn live, appointments) and doctor (Next screen).
- Tests: 102 backend (420 assertions), 23 mobile.

## 1.0.1 — 2026-12-17 (E2E fixes)
- Reception can open a doctor (read-only view page) and add days off / delays; previously only the admin-only edit page showed them.
- Arabic labels for the schedule / exception relation managers ("إضافة استثناء" instead of "إضافة schedule exception").
- Public booking page: the honeypot no longer makes the RTL page ~10000px wide on phones.
- Cancelling a non-cancellable appointment from the app returns the Arabic reason instead of "This action is unauthorized.".
- Tests: 105 backend (442 assertions). Full report: docs/E2E_REPORT.ar.md.

## 1.0.2 — 2026-12-17
- Mobile: appointment time slots no longer wrap onto two lines on 360dp phones (tight button padding + one-line scale-down label). Widget test added; 24 mobile tests.
- Re-checked: the booking honeypot and the «إضافة schedule» dashboard label were already fixed in 1.0.1 (covered by PublicPagesTest and DashboardPagesTest); no other untranslated model labels found. `screenshots/dashboard-doctor-schedule.png` predates that fix and still shows the old label.
