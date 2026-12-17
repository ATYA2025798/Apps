# Changelog

## 1.0.0 — 2026-12-17
First release (MVP per `docs/specs/06-dukkani.md`).
- Laravel 13 backend: ledger-based credit book (debt / payment / adjustment, reversing entries, balance = Σ entries), sales with server-side totals, cost at sale time and profit, credit limit with owner PIN (online 422 / offline "needs review"), purchases with weighted average cost, stock movements, cash sessions, daily exchange rates, CSV product import, idempotent sync endpoints.
- Filament 5 dashboard (Arabic RTL): home widgets, products (CSV, barcode labels), categories, purchases, suppliers, stock movements, customers & debts (statement, payment ₪/$, adjustment, reversal, WhatsApp, new link), sales review, cash sessions, reports with Arabic PDF and Excel, users, exchange rates, shop settings and owner PIN.
- Public customer statement page `/s/{token}`.
- Flutter app: offline till (Drift + outbox), camera barcode scanning, weighed goods, discount, cash/credit/mixed/app, USD cash with change, owner PIN flow, receipt image sharing, customers & payments offline, stock, owner daily report, cash drawer, sync alerts, Arabic/English, light/dark.
- Tests: 109 Pest (613 assertions), 35 Flutter.
- E2E (2026-12-17): offline sales/payments synced later go to the cash session open at sale time (was: the session open at sync time → false shortage); purchase repeater "Add item" label. Tests: 111 Pest (622 assertions). Report: docs/E2E_REPORT.ar.md.
