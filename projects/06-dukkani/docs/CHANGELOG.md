# Changelog

## 1.0.1 — 2026-12-17 (UI fixes)
- Shelf labels: the product name box (line-height 1.2 + overflow:hidden) clipped the hamza on «أ»; it now has top padding, 1.55 line-height and a 2-line clamp, with the barcode trimmed 1 mm so the 62×38 mm label still fits.
- Purchase form: the items repeater now has an Arabic label (validation messages read «الأصناف», not «items»); the sales period filter and the customer statement relation manager (was «ledger entries») have Arabic labels and an Arabic empty state.
- Arabic validation messages (lang/ar/validation.php): dashboard form errors were in English.

## 1.0.0 — 2026-12-17
First release (MVP per `docs/specs/06-dukkani.md`).
- Laravel 13 backend: ledger-based credit book (debt / payment / adjustment, reversing entries, balance = Σ entries), sales with server-side totals, cost at sale time and profit, credit limit with owner PIN (online 422 / offline "needs review"), purchases with weighted average cost, stock movements, cash sessions, daily exchange rates, CSV product import, idempotent sync endpoints.
- Filament 5 dashboard (Arabic RTL): home widgets, products (CSV, barcode labels), categories, purchases, suppliers, stock movements, customers & debts (statement, payment ₪/$, adjustment, reversal, WhatsApp, new link), sales review, cash sessions, reports with Arabic PDF and Excel, users, exchange rates, shop settings and owner PIN.
- Public customer statement page `/s/{token}`.
- Flutter app: offline till (Drift + outbox), camera barcode scanning, weighed goods, discount, cash/credit/mixed/app, USD cash with change, owner PIN flow, receipt image sharing, customers & payments offline, stock, owner daily report, cash drawer, sync alerts, Arabic/English, light/dark.
- Tests: 109 Pest (613 assertions), 35 Flutter.
- E2E (2026-12-17): offline sales/payments synced later go to the cash session open at sale time (was: the session open at sync time → false shortage); purchase repeater "Add item" label. Tests: 111 Pest (622 assertions). Report: docs/E2E_REPORT.ar.md.
