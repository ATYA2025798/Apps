# Changelog

## Unreleased
- Phone notifications while the app is closed (Firebase Cloud Messaging): availability alerts for the patient, expiry warnings for the pharmacy staff. The text on the phone never names a medicine or a pharmacy. Off until the owner adds the Firebase files, see `docs/PUSH.ar.md`. New endpoint `POST push-devices`, command `push:test`, queued sending with retries.

## 1.0.0 — 2026-12-21
- First release (MVP per `docs/specs/11-dawai.md`): brand, Laravel 13 backend (lots, FEFO dispensing, offline sync with conflicts, receiving, daily expiry job, exchange cycle, availability alerts, unmet-demand log), Filament 5 dashboard (KPIs, lots by expiry, Arabic PDF invoice, expiry and unmet-demand reports, CSV import), REST API v1 (26 endpoints), Flutter app (offline pharmacist POS, receiving, expiry, exchange, sync queue; patient search, availability, alternatives, alerts; web build), docs.
- Independent review before release, fixed with regression tests:
  - The server prices every line from the lot; the price sent by the app is ignored (a client could record a sale at 0).
  - Two requests with the same `client_uuid` at the same moment now answer "duplicate" instead of a 500 (dispenses and receipts).
  - Expiry uses the Gaza calendar date everywhere (`App\Support\Clock`), not the UTC date; between midnight and 02:00 Gaza the server used to sell lots that expired the day before.
  - The catalog sync uses an `(updated_at, id)` keyset cursor per table, so hundreds of rows with the same timestamp (CSV import, nightly expiry job) can no longer make the app loop forever.
  - Only the owner can change prices when topping up an existing lot (a pharmacist could change them by receiving one pack).
  - Accepting an exchange request re-checks that the offer is still open and the lot is still ≥ 30 days from expiry; shipping refuses an expired lot.
  - Closing an offer locks it like accept does; owners see only open offers plus their own in the dashboard; deactivating an account revokes its API tokens; nearest-first exchange board ordered in SQL before the 200-row cap; pending-request counts without N+1.
  - App: every sale is queued as `created_offline: true`, so the server records it and flags stale stock as a conflict instead of rejecting a sale that already happened; a 401/403 during sync stops the run and keeps every sale pending (it used to mark them all rejected); shortfall packs are priced like the server prices them, so the local receipt total matches.
- Tests: 152 Pest (593 assertions) · 36 Flutter.
