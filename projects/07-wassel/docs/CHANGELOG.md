# Changelog

## Unreleased — phone notifications
- The driver's phone rings while the app is closed when an order is assigned to them, taken back, or cancelled (Firebase Cloud Messaging). Off until the owner adds the Firebase files, see `docs/PUSH.ar.md`. New endpoint `POST push-devices`, command `push:test`, queued sending with retries; the scheduler now empties the queue every minute.

## Unreleased — 2026-12-17 (UI fixes)
- Dashboard: status/timeline badges no longer clip Arabic labels (Cairo is 1.874em tall; Filament's badge line height was 1.333 with overflow hidden) — small unlayered CSS override on every panel page.
- Tracking page: status badge line height covers Cairo glyphs.
- Driver app: status chip uses its own 1.9 line height and ellipsises instead of overflowing; order list row lets the chip shrink; history tile moves the collected amount to the subtitle (it overflowed the tile).

## 1.0.0 — 2026-12-17
First release (MVP of docs/specs/07-wassel.md).
- Backend: zones/fees, merchants (agreed fee, default payer), customers + saved descriptive addresses, drivers (commission, availability),
  orders with full event history and proof, driver custody settlements (open → closed with difference), merchant settlements (pending → paid),
  2-attempt failure rule with automatic return + return fee, on-the-way-only location tracking with 7-day retention.
- Dashboard (Filament 5): KPIs, dispatch board with drag-and-drop, live map, orders, customers, merchants, drivers, zones, settlements, reports,
  users, merchant portal. Realtime with Reverb + polling fallback.
- Public tracking page `/t/{token}` (no customer phone/address), WhatsApp share link.
- REST API v1 (17 endpoints, OpenAPI) for the driver app and merchant integrations; idempotent by `client_uuid`.
- Flutter driver app: offline outbox (Drift), steps, camera proof, failure reasons, custody, history, Arabic/English, dark mode.
- Tests: 151 Pest (559 assertions), 33 Flutter.
