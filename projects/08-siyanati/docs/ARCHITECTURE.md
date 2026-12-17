# Architecture — Siyanati

## Components
```mermaid
flowchart TB
  subgraph Clients
    APP[Flutter technician app]
    DASH[Filament dashboard: owner · reception · technician]
    PUB[Public tracking page /s/token + 80 mm receipt]
  end
  subgraph Laravel 13
    API[REST /api/v1 · Sanctum · role:technician]
    WEB[Blade: tracking page · receipt · signed files]
    ACT[Actions = business rules]
    POL[Policies + visibleTo scopes]
    LOG[(activity_log)]
  end
  DB[(MySQL 8)]
  FS[(private local disk: photos, signatures)]
  APP --> API --> POL --> ACT
  DASH --> POL
  DASH --> ACT
  PUB --> WEB --> ACT
  ACT --> DB
  ACT --> FS
  ACT --> LOG
```

**Actions (app/Actions)** hold every rule of the spec; controllers, Filament pages and the public page only call them:
| Action | Rule |
|---|---|
| `Intake\CreateTicket` | find/create customer by phone and device by IMEI; normalise the 8-point inspection; require a code when a lock type is chosen; number `S-YYYY-NNNNN` (gap-free counter per shop-time year); 32-char tracking token; flag an active warranty on the same IMEI/serial; store the signature PNG privately |
| `Tickets\ChangeStatus` | **the state machine** (`TicketStatus::next()`); technician limits; quote required for waiting_approval; approve/reject closes the pending quote; delivery requires a paid invoice, creates the warranty (repaired devices only) and wipes the lock code; returns a wa.me link at waiting_approval/ready |
| `Tickets\SendQuote` / `DecideQuote` | quote lines → total; a revised quote supersedes the pending one; only the newest pending quote can be decided; decision time and channel recorded |
| `Tickets\AddPart` | stock never below zero (row lock), price/cost snapshot, idempotent by `client_uuid`, refused on closed tickets or paid invoices; removal restores stock |
| `Tickets\AddPhoto` | before/after photos on the private disk, idempotent, max 24 per ticket |
| `Tickets\RevealLockCode` | assigned technician only; reveal and refusal logged in `activity_log` (`log_name=lock_code`), never the code itself |
| `Billing\IssueInvoice` | labor + parts − discount; deposit deducted; overpayment/oversize discount refused; paid in full ⇒ locked |
| `Tickets\FindActiveWarranty` | active warranty by IMEI (digits only) or serial, across customers |

## Data model
```mermaid
erDiagram
  customers ||--o{ devices : owns
  customers ||--o{ tickets : brings
  devices ||--o{ tickets : "repaired in"
  devices ||--o{ warranties : covered
  tickets ||--o{ ticket_events : timeline
  tickets ||--o{ ticket_photos : photos
  tickets ||--o{ quotes : offers
  tickets ||--o{ ticket_parts : uses
  parts ||--o{ ticket_parts : "used in"
  tickets ||--o| invoices : billed
  tickets ||--o| warranties : grants
  warranties ||--o{ tickets : "claimed by (warranty_claim_of)"
  users ||--o{ tickets : "technician / received_by"
  tickets {
    string number UK
    json intake_check
    json accessories
    string lock_type
    text lock_code "encrypted, wiped on delivery"
    string signature_path
    int estimate "agorot"
    int deposit "agorot"
    string priority
    timestamp due_at
    string tracking_token UK
    string status
  }
  invoices { int labor int parts_total int discount int total int deposit int amount_paid int remaining timestamp paid_at }
  warranties { int days string covers timestamp starts_at timestamp ends_at }
```
Money: integer agorot + `currency` (ILS). Dates: UTC in the DB, shown in Asia/Gaza (`App\Support\Clock`).

## Status machine
```mermaid
stateDiagram-v2
  [*] --> received
  received --> diagnosing
  received --> cannot_repair
  diagnosing --> waiting_approval: quote sent
  diagnosing --> cannot_repair
  waiting_approval --> approved: customer / staff
  waiting_approval --> rejected_by_customer: customer / staff
  approved --> waiting_parts
  approved --> repairing
  waiting_parts --> repairing
  waiting_parts --> cannot_repair
  repairing --> testing
  repairing --> waiting_parts
  repairing --> cannot_repair
  testing --> ready
  testing --> repairing
  ready --> delivered: invoice paid · warranty · lock wiped
  rejected_by_customer --> delivered: invoice paid
  cannot_repair --> delivered: invoice paid
  delivered --> [*]
```

## Security & privacy decisions
- **Lock code:** `encrypted` cast (APP_KEY), `$hidden`, excluded from the activity-log diff (`logOnly` list), reveal endpoint `Cache-Control: no-store` + rate limit 6/min, app keeps it in memory for 30 s only, wiped on delivery. Rotating APP_KEY makes stored codes unreadable — set `APP_PREVIOUS_KEYS` when rotating.
- **Tracking token:** 32 random alphanumerics; public routes rate-limited (30/min/IP), `noindex`, `no-referrer`; the page shows no phone, technician, internal notes, photos or lock data.
- **Files:** photos and signatures on the private `local` disk; photos via expiring signed URLs, signatures only to staff allowed to view the ticket.
- **Scopes:** technicians see only tickets assigned to them (query scope → 404 for others; policy → 403 on actions).

## Mobile
`lib/core` (theme from `brand/tokens.json`, go_router with role redirect, dio client with token/locale/retry, `CachedApi` = last good GET kept in shared_preferences, secure token storage) and `lib/features/{auth,tickets,scan}`.
No Drift outbox (decision in `docs/ANALYSIS.md`): technicians work inside the shop; reads fall back to the saved copy offline, writes go straight to the server, and create calls carry a `client_uuid` so automatic/manual retries never duplicate parts or photos.

## Key decisions
See `docs/ANALYSIS.md` §9: single shop per installation, voice notes deferred, online technician app, HTML (not PDF) 80 mm receipt, ILS only.
