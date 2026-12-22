# Changelog

## Unreleased
- Phone notifications while the app is closed (Firebase Cloud Messaging): off until the owner adds the Firebase files, see `docs/PUSH.ar.md`. New endpoint `POST push-devices`, command `push:test`, queued sending with retries.
- Mobile: attendance buttons («حاضر/متأخر/غائب/معذور») and recitation-type segments no longer wrap onto two lines on 360dp phones (icon moved into a shrink-to-fit one-line label, tighter padding, no selected check icon on the type picker). Widget test added.

## 1.0.0 — 2026-12-17
- First version: brand, Laravel 13 backend (centers, circles, students, plans, recitations with computed pages, review engine, page progress, attendance with parent notifications, exams), Filament 5 dashboard (widgets, mushaf map, circle report + PDF), REST API v1 (19 endpoints), Flutter teacher/parent app with offline outbox and mushaf map.
- Quran metadata (Tanzil, CC BY 3.0) imported by `php artisan halaqat:import-quran`.
- Tests: 117 Pest (434 assertions), 30 Flutter.
