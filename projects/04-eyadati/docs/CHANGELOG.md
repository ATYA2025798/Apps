# Changelog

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
