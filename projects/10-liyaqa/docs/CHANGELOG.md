# Changelog

## 1.0.1 — 2026-12-17 (UI fixes)
- Trainer plan editor: exercise name on its own row, sets and reps side by side at half width, so rep ranges like «8-10» / «12-15» are no longer clipped.
- Door verdict card: «ينتهي في» / "Ends on" for an end date today or later (frozen, wrong section, outside hours), «انتهى في» / "Ended on" only for a past date.
- Member card: a past end date reads «انتهى في» instead of «ساري حتى».
- Dashboard checked: it only shows the neutral «النهاية» column, no tense wording to fix.
- Tests: 35 Flutter (4 new); backend unchanged.

## 1.0.0 — 2026-12-17
- First release (MVP per `docs/specs/10-liyaqa.md`): brand, Laravel 13 backend with business rules (door, renewal, freeze, booking, attendance, payments), Filament 5 dashboard (KPIs, expiring list with WhatsApp, weekly schedule, reports, PDFs), REST API v1 (19 endpoints), Flutter app (member, offline reception scanner, trainer), docs.
- Tests: 107 Pest (454 assertions) · 31 Flutter.
