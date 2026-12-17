# Architecture — Dukkani

## Components
```mermaid
flowchart TB
  subgraph Phone["Flutter app (owner / cashier)"]
    UI[Screens: POS · Checkout · Receipt · Debts · Stock · Report · Cash · Sync]
    DB[(Drift: categories · products · customers · receipts · outbox)]
    SY[SyncService]
    UI --> DB
    SY --> DB
  end
  subgraph Server["Laravel 13"]
    API["/api/v1 (Sanctum)"]
    ACT["Actions: RecordSale · SyncSalesBatch · RecordPayment · RecordAdjustment · ReverseEntry · RecordPurchase · AdjustStock · Open/CloseCashSession · SaveCustomer · ImportProductsCsv"]
    Q["Queries: SalesReport · CustomerStatement"]
    FIL[Filament 5 dashboard]
    WEB["/s/{token} statement · exports (PDF/XLSX/labels)"]
    API --> ACT
    FIL --> ACT
    FIL --> Q
    WEB --> Q
  end
  SY -- push: customers → sales/batch → payments --> API
  SY -- pull: sync/catalog?since · customers?since --> API
  ACT --> M[(MySQL)]
  Q --> M
```
Business rules live only in `app/Actions` (controllers and Filament call them). Every table carries `shop_id`; Filament resources use `ScopedToShop`, policies check `sameShop()`.

## Data model
```mermaid
erDiagram
  shops ||--o{ users : employs
  shops ||--o{ categories : has
  shops ||--o{ products : sells
  categories ||--o{ products : groups
  shops ||--o{ suppliers : buys_from
  suppliers ||--o{ purchases : invoices
  purchases ||--|{ purchase_items : lines
  products ||--o{ purchase_items : ""
  shops ||--o{ customers : serves
  customers ||--o{ ledger_entries : "balance = SUM(amount_minor)"
  ledger_entries ||--o| ledger_entries : reverses
  users ||--o{ sales : "cashier_id"
  customers ||--o{ sales : "credit sales"
  sales ||--|{ sale_items : lines
  sales ||--o| ledger_entries : "debt entry"
  products ||--o{ stock_movements : "Σ = stock"
  users ||--o{ cash_sessions : opens
  cash_sessions ||--o{ sales : contains
  shops ||--o{ exchange_rates : "USD per day"
```
- Money: integer agorot (`*_minor`); quantities: integer thousandths (`*_milli`, weighed goods). No floats on money.
- `ledger_entries.amount_minor` is signed (+ debt, − payment, ± adjustment); `reverses_id` is unique (an entry is reversed at most once).
- `sales`, `ledger_entries`, `purchases`, `stock_movements` use the `Immutable` trait: updates of business columns and deletes throw.
- `sale_items.unit_cost_minor` = product average cost at recording time → profit is frozen.
- Purchases: `new_cost = (old_stock × old_cost + qty × unit_cost) / (old_stock + qty)` (old stock ≤ 0 → unit cost).

## Credit-limit rule
`debt > 0 && limit != null && balance + debt > limit` →
| Who / where | Result |
|---|---|
| Owner | accepted (`limit_override = owner`) |
| Cashier + correct owner PIN | accepted (`pin`) |
| Cashier, online (`created_offline = false`), no/wrong PIN | **422** — nothing recorded |
| Cashier, offline sale synced later, no/wrong PIN | accepted (`unverified`) and listed as **needs review** — the goods already left the shop |
The app runs the same check (`checkCredit`) and asks the PIN before saving; online it verifies via `POST /auth/verify-pin`.

## Offline sync
1. A sale is written locally in one transaction: `receipts` row, `outbox` row (`kind=sale`, full API payload, `client_uuid`), local stock decrement. Debt and payments also store `customerKey` + signed amount so the shown balance = server balance + pending effects.
2. `SyncService.run()` — push first, then pull:
   1. `customer` items → `POST /customers` (idempotent) → the server row replaces the local `c:<uuid>` placeholder and re-points pending items.
   2. `sale` items in chunks of 50 → `POST /sales/batch` → per-item `created | duplicate | rejected` (+ `needs_review`). Created/duplicate → done (receipt gets its number); rejected → kept with the reason for the Sync screen.
   3. `payment` items → `POST /customers/{id}/payments` (waits until the customer has a server id).
   4. `GET /sync/catalog?since=` (changed + soft-deleted products, categories, today's USD rate) and `GET /customers?since=` (customers whose record **or ledger** changed).
3. Network / 5xx / 429 → the run stops, items stay pending (attempts++), retried on reconnect and every 2 minutes. 4xx → only that item is rejected.
4. Idempotency on the server: `client_uuid` unique on sales, ledger entries, customers, cash sessions; a repeat returns the stored record.

## Key decisions
- **Ledger, not a balance column**: the balance is always computed (`withBalance()` sub-select); a property test checks it against random sequences.
- **Offline over-limit sales are flagged, not refused** (see table) — refusing at sync would erase a real transaction.
- **Prices and debts in ILS**; USD is a payment currency only, converted with the stored rate.
- **Stock may go negative** when offline sales outrun the last sync; the dashboard shows it and the next purchase fixes it.
- **Excel without a library**: `App\Support\SimpleXlsx` (ZipArchive, RTL sheets) instead of a spreadsheet package (slow downloads in the build environment).
- **EAN-13 labels** rendered as SVG by `App\Support\Ean13` (no barcode package). Demo barcodes use GS1 in-store prefixes 20/21.
- **Bluetooth printing deferred**: receipts are shared as PNG images (RepaintBoundary → share_plus).
