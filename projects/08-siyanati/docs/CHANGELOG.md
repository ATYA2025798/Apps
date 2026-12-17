# Changelog

## Unreleased — 2026-12-17 (UI fixes)
- Intake wizard: the signature pad is sized by a ResizeObserver when its (initially hidden) step is shown and on every resize, with devicePixelRatio scaling; strokes already drawn are repainted, pointer capture keeps strokes going past the edge.
- Invoice modal: parts total, deposit and "paid before" are read-only entries computed from the ticket (they showed as empty disabled inputs).
- Reports: bars use a flex row with logical sizes so they grow from the inline start in both directions.

## 1.0.0 — 2026-12-17
- Brand: logo (phone frame + screwdriver), tokens, icons, contrast report.
- Backend: customers, devices, tickets (11-status state machine), events, photos, quotes, parts & stock, invoices, warranties; encrypted lock code with logged reveal and wipe on delivery; warranty detection by IMEI/serial; ticket numbering S-YYYY-NNNNN.
- Dashboard (Filament 5): KPIs and charts, intake wizard with inspection, photos and signature pad, Kanban board (buttons + drag-and-drop), ticket page actions, customers, devices, parts, invoices, warranties, reports, users.
- Public: tracking page with quote approval, 80 mm thermal receipt with QR, signed photo URLs.
- API v1 (15 endpoints) + OpenAPI export.
- Flutter technician app: my tickets, QR scan, ticket detail, status, quote, parts, photos, lock code; Arabic/English, light/dark.
- Tests: 114 backend (733 assertions), 27 mobile.
