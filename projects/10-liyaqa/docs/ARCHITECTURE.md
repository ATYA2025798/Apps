# Architecture

```mermaid
flowchart TB
  subgraph Mobile[Flutter app — one APK, three shells]
    MB[Member: card · classes · bookings · progress]
    RC[Reception: scanner · search · queue]
    TR[Trainer: trainees · measurements · plan · attendance]
    DR[(Drift: members mirror · sections · check_ins outbox)]
    RC --- DR
  end
  subgraph Backend[Laravel 13]
    API[API v1 controllers + FormRequest validation + Resources]
    FIL[Filament 5 dashboard]
    ACT[Actions — business rules]
    DOM[Domain: AccessRules · OpeningHours — pure]
    POL[Policies + role middleware]
    SCH[Scheduler: liyaqa:daily · no-shows · phone reminders]
    PDF[mPDF: member cards · receipts]
  end
  MB & TR -->|Sanctum token| API
  RC -->|pull members/sections, push batches| API
  API --> POL --> ACT --> DOM
  FIL --> ACT
  FIL --> PDF
  SCH --> ACT
  ACT --> DB[(MySQL 8)]
```

## Data model
```mermaid
erDiagram
  sections ||--o{ members : "belongs"
  users |o--o| members : "app login"
  users ||--o| trainers : "is"
  members ||--o{ subscriptions : has
  plans ||--o{ subscriptions : "priced by"
  subscriptions ||--o{ subscription_freezes : has
  subscriptions ||--o{ payments : has
  members ||--o{ check_ins : "scanned"
  sections ||--o{ check_ins : "at door"
  trainers }o--o{ members : "member_trainer"
  trainers ||--o{ gym_classes : teaches
  sections ||--o{ gym_classes : "held in"
  gym_classes ||--o{ class_sessions : "generates"
  class_sessions ||--o{ bookings : has
  members ||--o{ bookings : makes
  subscriptions ||--o{ bookings : "credit from"
  members ||--o| workout_plans : has
  members ||--o{ measurements : has
```
Money: integer minor units + currency; each payment stores `rate_to_ils` and `amount_ils_minor`. Membership dates are `Y-m-d` strings in Gaza time (custom `DateString` cast so comparisons match in PHP, SQLite, MySQL and Dart). `classes` from the spec is the `gym_classes` table (`Class` is reserved in PHP).

## Door rule & offline sync
1. Reception pulls `GET /reception/sections` and `GET /reception/members` (full, then `updated_since` deltas using the server's `server_time`). Any subscription or freeze change *touches* the member, so it re-appears in the next delta.
2. A scan is decided locally with `access_rules.dart` (port of `App\Domain\AccessRules`, same test cases) and inserted into the `check_ins` outbox with a fresh `client_uuid`.
3. `SyncService` pushes pending rows in chunks of 200 to `/reception/check-ins/batch` every minute and when connectivity returns. The server recomputes the decision at `checked_at` (scans up to 7 days old are accepted), stores its own result, sets `counted` for the first allowed entry of the local day, and returns per-item results. Same uuid twice → `duplicate`, nothing new stored.
4. Rows where server and device disagree (`mismatch`) and refused rows stay visible in the sync queue screen and the dashboard log.

## Booking credits
Credits are computed, not stored: used = bookings of the subscription that are not cancelled + cancellations without refund. Cancel ≥ `cancel_refund_hours` (2) before the start → `credit_refunded = true`. Re-booking a seat after a late cancellation reuses that consumed credit. Unique `(class_session_id, member_id)` + row lock on the session prevent overbooking.

## Key decisions
- Server stays the source of truth for the door; the device decision is for speed and offline use only.
- Phone notifications: `liyaqa:push-reminders` (every minute) and cancelling a session notify the member's user; `FcmChannel` queues one `SendPush` per registered phone. `push_reminded_for` on the subscription / booking holds the end date / start time already announced and is claimed by a conditional update before sending, so overlapping runs ring once and a moved date rings again. Nothing else is stored. Without a Firebase file nothing is sent or marked (`PUSH.ar.md`).
- WhatsApp reminders are `wa.me` links behind `MessagingChannel`, independent of push.
- PDFs with mPDF + a Cairo copy without GDEF MarkGlyphSets (mPDF limitation); browser-free rendering suits shared hosting.
- Policies: admin all; reception front desk (no plans/trainers/classes/sections/users editing); the check-in log is append-only for everyone; trainers and members have no dashboard access and API access scoped to their own records (404 for others).
