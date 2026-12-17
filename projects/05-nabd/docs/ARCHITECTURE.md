# Architecture — Nabd

## Components
```mermaid
flowchart TB
  subgraph Mobile["Flutter donor app"]
    UI[Screens] --> RP[Riverpod providers] --> REPO[DonorRepository] --> DIO[ApiClient dio + retry]
    REPO --> CACHE[CachedApi: last good copy in SharedPreferences]
  end
  subgraph Laravel
    API[/api/v1 Sanctum/] --> ACT
    FIL[Filament 5 dashboard] --> ACT
    ACT[Actions: CreateBloodRequest · NotifyNextBatch · RespondToRequest · UpdateResponseStatus · RecordDonation · CloseRequest]
    ACT --> DOM[Domain: BloodCompatibility · Eligibility · DonorMatcher]
    ACT --> NOTIF[Database notifications]
    TICK[nabd:tick every minute] --> ACT
    POL[Policies + visibleTo scopes] -.-> API & FIL
  end
  DIO --> API
  ACT --> DB[(MySQL 8)]
```

## Data model
```mermaid
erDiagram
  hospitals ||--o{ users : "staff (hospital_id)"
  hospitals ||--o{ blood_requests : publishes
  users ||--|| donors : "donor profile"
  blood_requests ||--o{ request_notifications : "batches (unique request+donor)"
  blood_requests ||--o{ request_responses : "accept/decline (unique request+donor)"
  donors ||--o{ request_responses : answers
  donors ||--o{ donations : gives
  hospitals ||--o{ donations : confirms
  request_responses ||--o| donations : "confirm-donation"
  hospitals { string name; string city; string blood_bank_phone; decimal lat; decimal lng; timestamp verified_at }
  donors { string name; string phone; string gender; int birth_year; string blood_type; string city; decimal lat_2dp; decimal lng_2dp; bool available; date last_donation_at; string last_donation_component; int notify_radius_km }
  blood_requests { string blood_type; string component; int units_needed; int units_received; string urgency; string patient_initials; string department; timestamp expires_at; string status; int last_batch_no; timestamp last_batch_at; uuid client_uuid }
  request_responses { string status; timestamp accepted_at; timestamp arrived_at; timestamp donated_at; timestamp no_show_at; timestamp declined_at; timestamp released_at }
  donations { date donated_on; string component; timestamp confirmed_at }
  settings { string key; string value }
```

## Key flows
**Create → notify:** `CreateBloodRequest` (verified hospital only, idempotent on `client_uuid`) → `NotifyNextBatch` asks `DonorMatcher` for the next `batch_size` candidates that were never notified or answered, stores `request_notifications(batch_no)`, sends a database notification to each, and stamps `last_batch_at`. `nabd:tick` (scheduler, every minute) expires overdue requests and calls `NotifyNextBatch` for open requests whose `last_batch_at` is older than `batch_interval_minutes` while units are missing.

**Matching rule (spec §3):** donor type ∈ `BloodCompatibility::donorsFor(recipient, component)` ∧ available ∧ active user ∧ `Eligibility::isEligible` ∧ (distance ≤ donor radius when both sides have coordinates, else same city) — sorted by distance (unmeasured same-city matches last), then the oldest last donation.

**Respond → confirm → close:** `RespondToRequest` (accept requires open request, compatibility, eligibility, reach or a prior notification; decline allowed until arrival) → hospital `UpdateResponseStatus::arrived / noShow / confirmDonation` → `RecordDonation` creates a confirmed donation, moves the donor's last donation forward, increments `units_received` → `CloseRequest(Fulfilled)` when nothing is missing: sets `fulfilled_at`, marks responses that are still `accepted` (not yet arrived) `released_at` and notifies them. Closing, batching and response changes re-read the row under `lockForUpdate()` so concurrent runs cannot overwrite a final status or send a batch twice.

## Decisions
- **Compatibility per component:** the spec defines red cells; plasma (reversed ABO) and platelets (ABO-identical + Rh rule) were added because matching plasma with the red-cell table would be wrong. All guidance only.
- **Eligibility is conservative:** the latest of every donation's date + its component's waiting days.
- **Polling, not websockets:** the response board polls every 10 s (`->poll('10s')`) and the app polls notifications every 60 s; Reverb is reserved for Eyadati/Wassel by the standards.
- **Privacy by design:** only blood type and donation dates are health data (asserted by a schema test); patient initials only; donor coordinates rounded to 2 decimals before storage; donor contact hidden from hospitals unless the donor accepted.
- **Settings in a key/value table** with defaults and bounds in `App\Support\Settings`, cached for one minute.
- **No offline outbox in the app:** every donor action depends on live request state; the server is idempotent per (request, donor).
