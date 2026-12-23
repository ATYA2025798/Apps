# Architecture

```mermaid
flowchart TB
  subgraph Mobile[Flutter app — one APK, two shells]
    ST[Pharmacist/owner: POS · receive · expiry · exchange · sync queue]
    PT[Patient: search · availability · alternatives · alerts · inbox]
    DR[(Drift: medicines · batches mirror · receipts · outbox)]
    ST --- DR
  end
  subgraph Backend[Laravel 13]
    API[API v1 controllers + validation + Resources]
    FIL[Filament 5 dashboard]
    ACT[Actions — business rules: RecordDispense · ReceiveBatch · TransferFlow · NotifyAvailability · ExpireBatches]
    Q[Queries: PublicAvailability · ExpiryReport · SalesSummary · UnmetDemand]
    POL[Policies + role/staff middleware]
    SCH[Scheduler: dawai:expire-batches 00:15 Gaza]
    PDF[mPDF: Arabic invoice]
  end
  PT -->|public search / Sanctum token| API
  ST -->|pull catalog by cursor, push dispense batches| API
  API --> POL --> ACT
  API --> Q
  FIL --> ACT
  FIL --> Q
  FIL --> PDF
  SCH --> ACT
  ACT --> DB[(MySQL 8)]
  Q --> DB
```

## Data model
```mermaid
erDiagram
  pharmacies ||--o{ users : "staff"
  active_ingredients ||--o{ medicines : "of"
  pharmacies ||--o{ batches : holds
  medicines ||--o{ batches : "lot of"
  batches ||--o{ stock_movements : ledger
  pharmacies ||--o{ dispenses : sells
  dispenses ||--o{ dispense_items : has
  batches |o--o{ dispense_items : "taken from"
  dispenses ||--o{ stock_conflicts : "flags"
  batches ||--o{ exchange_offers : "offered"
  exchange_offers ||--o{ transfer_requests : "requested"
  transfer_requests |o--o| batches : "received as"
  users ||--o{ availability_alerts : "patient"
  medicines ||--o{ search_logs : "searched"
```
- Money: integer minor units (agorot). Each lot carries `purchase_price_minor` and `sale_price_minor`; dispense lines copy the lot's sale price at the time of sale.
- `batches.reserved_qty` holds packs promised to an accepted transfer: they are neither dispensed nor counted in the public indicator.
- `stock_movements` is the ledger (`receive, dispense, adjust, expire, transfer_out, transfer_in, return`); `client_uuid` is unique on dispenses and movements.
- Dates: instants in UTC; expiry dates are calendar dates compared with **today in Asia/Gaza** (`App\Support\Clock::today()`), never the UTC date.

## FEFO and offline sync
1. The POS pulls `GET /pharmacy/catalog` with an opaque cursor: medicines and the pharmacy's own lots page separately by `(updated_at, id)`, so a bulk import or the nightly expiry job (hundreds of rows with one timestamp) cannot stall the cursor. When a table is exhausted its position falls back to `(last updated_at, 0)` so a row updated later in the same second is still fetched. The app also stops if a cursor does not move.
2. A sale is allocated locally with `fefo.dart` (earliest expiry, then lot id; skip expired lots and reserved packs), local stock is decremented, and the sale goes to the outbox with a fresh `client_uuid`. Every sale is sent with `created_offline: true` — the pack has left the counter, so the server must record it.
3. `SyncService` pushes receipts first, then dispenses in chunks of 50 every 2 minutes and when connectivity returns; the catalog is pulled only after the push succeeds, so local stock is not overwritten by stale server numbers.
4. The server (`RecordDispense`, in one transaction with row locks) re-applies FEFO on real stock, prices lines from the lots, refuses to take from an expired lot, takes stock down to zero and turns any shortfall or expired pin into a `stock_conflict` for the owner. Same uuid again → `duplicate`; two identical uuids at the same instant → the unique index stops the second and it is answered as `duplicate`.
5. Only per-item results change an outbox row. A whole-request failure (401, 403, server down) stops the run and leaves every row pending.

## Exchange cycle
`CreateOffer` (lot ≥ 30 days from expiry, quantity ≤ free stock) → `request` (another pharmacy) → `accept` (seller; re-checks the offer is open and the lot still ≥ 30 days out, reserves packs) → `ship` (seller; refuses an expired lot, `transfer_out`) → `receive` (buyer; new lot with the same batch number and expiry, `transfer_in`, triggers availability alerts). `cancel` (buyer, before shipping) releases the reservation; `CloseOffer` locks the offer and rejects pending requests. The nightly job closes offers and cancels unshipped transfers of expired lots.

## Patient privacy
Public endpoints never return quantities or prices: only `available` (≥ 5 sellable packs) or `limited` (1–4), and only for active pharmacies with `public_listing` on. Searches are logged without the user for the unmet-demand report. A patient sees only their own alerts; an alert fires once (atomic `notified_at` update) and closes.

## Key decisions
- Server is the source of truth for stock and prices; the device decision is for speed and offline use.
- Notifications are stored in the database and pulled by the app. With the owner's Firebase files they also ring the phone (`App\Push`: one queued `SendPush` per phone, generic text, no medicine name); see `PUSH.ar.md`.
- The map is a `geo:` link to the phone's map app instead of in-app tiles; distance by Haversine (works on SQLite and MySQL).
- PDFs with mPDF and IBM Plex Sans Arabic; browser-free rendering suits shared hosting.
- Policies: admin all; owner own pharmacy (dashboard + app); pharmacist app only, own pharmacy; patient app only, own alerts (404 for others).
