# Changelog — تكية

## 1.0.0 — 2026-12-17
- Brand identity (logo: steam-heart pot, Tajawal, terracotta palette).
- Laravel 13 backend: points, households (QR tokens), cooking batches with allocations and closing stats, claims with DB-level one-per-batch rule and conflict storage, stock ledger, donors/donations (cash ILS snapshot, in-kind → stock), public reports.
- Filament 5 dashboard (Arabic RTL): today's portions per point, 30-day chart, cost per portion, QR cards PDF (8 per A4), conflicts review, inventory with low-stock alerts, settings (portion rule, rates).
- REST API v1 with idempotent claims sync; public donor report page with no beneficiary data.
- Flutter app: distributor point picker, offline QR scanner with green/red verdict, manual search, session counter, sync queue, offline banner; donor reports.
- Tests: 113 Pest (backend), 33 Flutter.
