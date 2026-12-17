# Architecture — تكية

```mermaid
flowchart LR
  subgraph Phone[Android app — Flutter]
    S[Scanner / manual search] --> R[DistributorRepository<br/>local duplicate check]
    R --> DB[(Drift SQLite<br/>households · claims)]
    DB --> Sync[SyncService]
  end
  subgraph Server[Laravel 13]
    API[REST /api/v1<br/>Sanctum] --> A[Actions<br/>SyncClaims · AdvanceBatch · ResolveConflict<br/>RecordInventoryMovement · RecordDonation]
    F[Filament 5 dashboard] --> A
    A --> M[(MySQL)]
    P[Public report /r/token] --> B[BuildReportData<br/>aggregates only]
    B --> M
  end
  Sync -- push claims (idempotent) --> API
  Sync -- pull today / households / claims --> API
  Donor[Donor app & browser] --> API
  Donor --> P
```

## Data model
```mermaid
erDiagram
  distribution_points ||--o{ households : "default point"
  distribution_points }o--o{ users : "distributors"
  cooking_batches ||--o{ batch_allocations : ""
  distribution_points ||--o{ batch_allocations : ""
  households ||--o{ meal_claims : ""
  cooking_batches ||--o{ meal_claims : ""
  meal_claims ||--o| meal_claims : "conflict_of"
  inventory_items ||--o{ inventory_movements : "ledger"
  cooking_batches ||--o{ inventory_movements : "batch usage"
  donors ||--o{ donations : ""
  donations ||--o| inventory_movements : "in-kind → stock in"
  donors ||--o{ public_reports : "optional addressee"
```

## Key decisions
1. **One claim per household per batch — enforced by a unique index.** `meal_claims.dedupe_key = "batch:household"` is set on the first claim and `NULL` on conflicting ones, so the DB guarantees uniqueness (portable to SQLite and MySQL), while a second claim from another device is still **stored** (`conflict_flag`, `conflict_status = pending`) and never deleted.
2. **Offline first on the phone.** The phone keeps the point's households and the batch's existing claims; the decision green/red is made locally. Pending local claims are the outbox; they are pushed in chunks of 200 to an idempotent endpoint keyed by `client_uuid`.
3. **Server is authoritative for portions** (recomputed from members count + the portion rule in settings). The rule is also sent to the phone (`/today`) so the green card shows the same number offline.
4. **Late claims are accepted** after closing (food was really handed out) and the closing snapshot (distributed / remaining / cost per portion) is recomputed.
5. **Stock is a ledger.** Quantities change only through `RecordInventoryMovement` (row lock, no negative stock). In-kind donations create a stock-in movement automatically. Quantities use integer thousandths (no floats, no bcmath).
6. **Money** in integer minor units with currency + rate snapshot; reports are in ILS.
7. **Privacy by construction.** QR cards carry a random token only; the households API omits phones; `BuildReportData` selects counts and sums only (tested: no names/phones/cards/tokens in the public page).

## Sync flow (phone)
```mermaid
sequenceDiagram
  participant P as Phone
  participant S as Server
  P->>P: scan → local check → insert claim (pending)
  P->>S: POST claims/batch (≤200, client_uuid)
  S-->>P: per item: created | exists | conflict | rejected
  P->>S: GET today?point
  P->>S: GET households?updated_since
  P->>S: GET claims?batch&point
  Note over P: claims from other devices now block duplicates offline
```
Retryable failures (offline/5xx) keep items pending and stop; a 422 on a whole request marks that chunk `rejected` so the queue never gets stuck.
