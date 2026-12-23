# Architecture — كفالة

## Components
```mermaid
flowchart TB
  subgraph Mobile["Flutter app (Android)"]
    UI[Screens: agent / sponsor] --> RP[Riverpod providers]
    RP --> REPO[Repositories]
    REPO --> DRIFT[(Drift SQLite<br/>due_payments · orphans · sessions<br/>local_deliveries · outbox · uploads)]
    SYNC[SyncService] --> OUT[OutboxProcessor]
    SYNC --> UQ[UploadQueue<br/>compress 720p → tus → attach]
    SYNC --> PULL[GET /sync/changes]
  end
  subgraph Server["Laravel 13"]
    API[REST /api/v1 · Sanctum] --> ACT[Actions = business rules]
    TUS[TusController 1.0.0] --> FS[(private disk)]
    FIL[Filament 5 dashboard] --> ACT
    ACT --> DB[(MySQL 8)]
    JOB[Jobs: ProcessVideo · GenerateQuarterlyReports] --> FS
    PUB[/v/{token} Blade page/] --> FS
  end
  OUT --> API
  UQ --> TUS
  PULL --> API
  FIL -. wa.me link .-> WA[Sponsor's WhatsApp] -.-> PUB
```

Business rules live only in `app/Actions/*` (and `app/Queries/*`); controllers, Filament pages and seeders call them, so the dashboard and the API enforce the same rules.

## Data model
```mermaid
erDiagram
  USERS ||--o| SPONSORS : "login of"
  USERS ||--o{ ORPHANS : "agent_id (assigned)"
  GUARDIANS ||--o{ ORPHANS : cares
  ORPHANS ||--o{ ORPHAN_DOCUMENTS : has
  ORPHANS ||--o{ ORPHAN_UPDATES : has
  ORPHANS ||--o{ QUARTERLY_REPORTS : has
  ORPHANS ||--o{ SPONSORSHIPS : "sponsored by (share_percent)"
  SPONSORS ||--o{ SPONSORSHIPS : holds
  SPONSORSHIPS ||--o{ PAYMENTS : "one per period_month"
  USERS ||--o{ DELIVERY_SESSIONS : opens
  DELIVERY_SESSIONS ||--o{ DELIVERIES : contains
  PAYMENTS ||--o{ DELIVERIES : "handed over in"
  VIDEOS ||--o| DELIVERIES : proves
  DELIVERIES ||--o{ SHARE_LINKS : "token for sponsor"
  EXCHANGE_RATES }o--|| PAYMENTS : "snapshot rate"
```
Money is stored as integer minor units (`amount_minor`, `amount_ils_minor`; JOD uses fils = 1/1000) with the currency and the exchange rate snapshotted on every payment. Dates are UTC in the DB, displayed in `Asia/Gaza`.

## Business rules (Actions) and where they are tested
| Rule | Action | Test |
|---|---|---|
| Documents reviewed before sponsoring; suspended/graduated cannot be sponsored | `CreateSponsorship` | `tests/Feature/Rules/SponsorshipRulesTest.php` |
| Shared sponsorship total ≤ 100%; one open sponsorship per sponsor+orphan | `CreateSponsorship` | idem |
| Orphan status follows active sponsorships (sponsored ↔ waiting); ended cannot reopen | `ChangeSponsorshipStatus` | idem |
| One payment per sponsorship+month, inside the sponsorship period; rate valid on payment date is snapshotted | `RecordPayment` | `PaymentRulesTest.php` |
| Due = paid this month, assigned to the agent, no pending/uploaded/approved delivery; rejection makes it due again | `DueDeliveriesQuery` | `DeliveryRulesTest.php` |
| Delivery: idempotent by client_uuid, own open session, assigned orphan, valid PNG/JPEG signature | `RecordDelivery` | idem + `AgentApiTest.php` |
| Video attach only when the tus upload is complete and owned | `AttachVideo` | `AgentApiTest.php` |
| Review only uploaded deliveries; reject needs a reason; approve creates a 32-char token link | `ReviewDelivery`, `CreateShareLink` | `DeliveryRulesTest.php`, `AcceptanceCriteriaTest.php` |
| first_viewed_at set once, every view counted, expired → 410 | `RecordShareView`, `ShareController` | `AcceptanceCriteriaTest.php` (AC4) |
| Privacy level applied to sponsor API and public page | `OrphanPrivacy` | `OrphanPrivacyTest.php`, AC6 |

## Offline sync (agent)
```mermaid
sequenceDiagram
  participant App as Agent app (Drift)
  participant API as Laravel API
  participant TUS as tus endpoint
  App->>App: save delivery locally + outbox[POST /agent/sessions, POST /agent/deliveries] + uploads[queued]
  Note over App: offline: everything stays on the device, due list updates immediately
  App->>API: replay outbox in order (client_uuid → 201 new / 200 replay)
  alt network error / 5xx
    App-->>App: attempts+1, stop (order preserved)
  else 422 / 403
    App-->>App: mark failed with server message, continue
  end
  App->>App: compress to 720p (once)
  App->>TUS: POST (Upload-Length) → Location
  loop 2MB chunks
    App->>TUS: PATCH (Upload-Offset) → new offset (persisted)
  end
  Note over App,TUS: drop mid-chunk → HEAD returns the real offset → resume
  App->>API: PATCH /agent/deliveries/{uuid}/video (only after the delivery JSON was accepted)
  App->>API: GET /sync/changes?since=server_time → orphans, due payments, delivery statuses
```

## Phone notifications
`ReviewDelivery::approve` notifies the sponsor's user (`VideoReady`); `FcmChannel` queues one `SendPush` per registered phone after commit, on the `push` queue. Nothing is stored: the sponsorship page is the record. The message holds a fixed text and the sponsorship id, never anything about the child. Without a Firebase file nothing is sent (`PUSH.ar.md`).

## Key decisions
- **Own tus server** instead of a package (see spec §10): small surface (POST/HEAD/PATCH/DELETE), and AC1 is tested end-to-end with a real 50MB body cut mid-chunk. The bytes on disk are the source of truth for the offset.
- **wa.me deep links** behind `MessagingChannel` (free, officer taps send). A Cloud API driver can be bound in `AppServiceProvider`.
- **mPDF** for Arabic PDFs (no Chromium on shared hosting); IBM Plex Sans Arabic is embedded with OTL shaping.
- **Payments are immutable** (policy forbids update): mistakes are deleted by an admin and re-recorded, keeping the audit log honest.
- **Sponsor data is online-only** in the app; agent data is offline-first.
- **Video privacy:** "hide face" hides name/photo everywhere for the sponsor; the video itself is not blurred automatically — the agent app shows a reminder to film hands and money only (roadmap: automatic blurring).
