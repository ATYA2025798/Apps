# Changelog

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
