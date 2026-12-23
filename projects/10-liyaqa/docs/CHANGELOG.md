# Changelog

## Unreleased — phone notifications
- The member's phone rings while the app is closed (Firebase Cloud Messaging): at 10:00 gym time when the subscription ends within the reminder days and was not renewed, about an hour before a booked class, and when the desk cancels a class they booked. Each reminder goes out once, and again only if the end date or the class time moves. Off until the owner adds the Firebase files, see `docs/PUSH.ar.md`. The WhatsApp reminder is unchanged.
- New endpoint `POST push-devices`, commands `liyaqa:push-reminders` (every minute) and `push:test`, queued sending with retries; the scheduler now empties the queue every minute. Two migrations: `push_devices`, and `push_reminded_for` on subscriptions and bookings.

## 1.0.1 — 2026-12-17 (UI fixes)
- Trainer plan editor: exercise name on its own row, sets and reps side by side at half width, so rep ranges like «8-10» / «12-15» are no longer clipped.
- Door verdict card: «ينتهي في» / "Ends on" for an end date today or later (frozen, wrong section, outside hours), «انتهى في» / "Ended on" only for a past date.
- Member card: a past end date reads «انتهى في» instead of «ساري حتى».
- Dashboard checked: it only shows the neutral «النهاية» column, no tense wording to fix.
- Tests: 35 Flutter (4 new); backend unchanged.

## 1.0.0 — 2026-12-17
- First release (MVP per `docs/specs/10-liyaqa.md`): brand, Laravel 13 backend with business rules (door, renewal, freeze, booking, attendance, payments), Filament 5 dashboard (KPIs, expiring list with WhatsApp, weekly schedule, reports, PDFs), REST API v1 (19 endpoints), Flutter app (member, offline reception scanner, trainer), docs.
- Tests: 107 Pest (454 assertions) · 31 Flutter.
