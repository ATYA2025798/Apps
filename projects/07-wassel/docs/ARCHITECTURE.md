# Architecture — Wassel

## Components
```mermaid
flowchart TB
  subgraph Backend [backend/ — Laravel 13]
    F[Filament 5 panel /admin<br/>admin · dispatcher · merchant portal]
    API[REST API /api/v1<br/>Sanctum tokens]
    W[Public page /t/{token}]
    A[Actions<br/>Orders · Drivers · Settlements]
    Q[Queries<br/>DashboardStats · Reports]
    DB[(MySQL 8)]
    R[Reverb<br/>private dispatch · public track.{token}]
    S[Scheduler<br/>wassel:prune-locations]
  end
  APP[mobile/ — Flutter driver app<br/>Drift cache + outbox]
  F --> A
  API --> A
  W --> DB
  A --> DB
  A -->|OrderChanged / DriverMoved| R
  R --> F
  R --> W
  APP <-->|HTTPS| API
  S --> DB
```
Controllers and Filament pages never hold business rules: they call `app/Actions/*`. Every rule from the spec lives in one Action.

| Action | Rule |
|---|---|
| `Orders/CreateOrder` | customer by phone, saved address reuse (+ uses count), fee = merchant agreed fee ?? zone fee, payer default from merchant, idempotent `client_uuid` |
| `Orders/AssignOrder` / `UnassignOrder` | assign from new / assigned / failed to an online driver; take back before pick-up; driver status sync |
| `Orders/TransitionOrder` | driver steps (one forward step or failure), proof, collected amount (+ note if different), reason list, 2nd failure → `ReturnOrder`, idempotent `client_uuid`, device time (≤ 3 days old), stops tracking when leaving on_the_way |
| `Orders/ReturnOrder` | return fee = `WASSEL_RETURN_FEE_PERCENT` % of the delivery fee, driver commission on it |
| `Drivers/SetAvailability` · `SyncDriverStatus` | offline/available/busy; cannot go offline with active orders |
| `Drivers/RecordDriverLocation` | stores a point only while an order is on_the_way, else `tracking=false` |
| `Settlements/DriverCustody` | open settlement per driver (created on demand), totals from its orders |
| `Settlements/CloseDriverSettlement` | received − expected = difference |
| `Settlements/CreateMerchantSettlement` · `MarkMerchantSettlementPaid` | only orders whose driver settlement is closed; never twice |

## Data model
```mermaid
erDiagram
  zones ||--o{ addresses : ""
  zones ||--o{ orders : "snapshot"
  merchants ||--o{ orders : ""
  merchants ||--o{ users : "portal users"
  merchants ||--o{ merchant_settlements : ""
  customers ||--o{ addresses : "saved"
  customers ||--o{ orders : ""
  addresses ||--o{ orders : ""
  drivers ||--o{ orders : ""
  drivers ||--|| users : "app login"
  drivers ||--o{ driver_settlements : ""
  drivers ||--o{ driver_locations : "on_the_way only, 7 days"
  orders ||--o{ order_events : "history"
  orders ||--o| proofs : ""
  driver_settlements ||--o{ orders : ""
  merchant_settlements ||--o{ orders : ""
```
- Money: integer **agorot**, single currency ILS (`orders.currency`). No exchange rate needed (decision in the spec).
- Status timestamps on `orders` (`assigned_at … returned_at`) + append-only `order_events` (actor, driver, lat/lng, reason, note, photo, `happened_at` device time, unique `client_uuid`).
- `orders.number` = `W-000123` from the id; `tracking_token` = 32 random chars.
- Soft deletes on business records; activity log on zones, merchants, drivers, orders, settlements.

## Order lifecycle
```mermaid
stateDiagram-v2
  [*] --> new
  new --> assigned: dispatcher assigns
  assigned --> new: take back
  assigned --> assigned: re-assign
  assigned --> picked_up: driver
  assigned --> failed: driver (reason)
  picked_up --> on_the_way: driver (tracking starts)
  picked_up --> failed: driver
  on_the_way --> delivered: driver (proof, cash)
  on_the_way --> failed: driver (reason)
  failed --> assigned: next attempt
  failed --> returned: 2nd failure (auto) / dispatcher
  delivered --> [*]
  returned --> [*]
```

## Money flow
```
delivered:  collect = COD + (fee if payer = customer)       merchant net = COD − (fee if payer = merchant)
returned:   collect = 0, return fee = 50 % × fee             merchant net = − return fee
driver commission = commission % × (fee | return fee)
driver custody:    expected hand-over = Σ collected − Σ commission;  difference = received − expected
merchant payout:   Σ net of finished orders whose driver settlement is closed, not yet in a merchant settlement
```

## Driver app sync
```mermaid
sequenceDiagram
  participant UI as Driver
  participant DB as Drift (cache + outbox)
  participant S as SyncService
  participant API
  UI->>DB: act(): outbox row (client_uuid, happened_at, photo path) + optimistic cache update
  S->>DB: pending() oldest first
  loop each change
    S->>API: POST /orders/{id}/status (multipart if photo)
    alt 200
      API-->>S: order JSON → cache, outbox done, photo file deleted
    else network / 5xx
      S-->>S: stop (keeps step order), attempts++
    else 422/403/404
      S->>DB: rejected (+ later steps of that order) → "changes the server refused"
    end
  end
  S->>API: GET /driver/orders?scope=active → cache (orders with pending changes are not overwritten)
```
Sync runs on start, when connectivity returns, every 45 s and after each action. `LocationTracker` listens to the active orders: it starts the
geolocator stream (Android foreground-service notification) only when one is `on_the_way`, posts every 30 s, and stops on 409 or when none is left.

## Phone notifications
`AssignOrder`, `UnassignOrder` and `CancelOrder` notify the driver's user; `FcmChannel` queues one `SendPush` per registered phone after commit. Nothing is stored:
the order list is the record. Without a Firebase file nothing is sent (`PUSH.ar.md`).

## Realtime
`OrderChanged` (after commit) and `DriverMoved` broadcast on `private-dispatch` (staff, authorised in `routes/channels.php`) and
`track.{token}` (public; payload = id, number, status, driver id / position — no names, phones or addresses). The dashboard script
`public/js/wassel-realtime.js` and the tracking page each implement a ~40-line Pusher-protocol client; both poll when the socket is down.

## Key decisions
- One company (no multi-tenancy); merchants are scoped by `users.merchant_id`, drivers by `drivers.user_id`.
- Descriptive address is mandatory; the pin is optional (most addresses have none). No ETA (not reliable without pins).
- Open driver settlement created on the first final order and closed on hand-over (may span days) — matches how cash is really handed over.
- Merchant payout only from received cash — the company never pays out money still in a driver's pocket.
- Dashboard drag-and-drop is native HTML5 + Alpine (no extra JS library); the card select is the keyboard/touch alternative.
