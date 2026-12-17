# Architecture — Eyadati

## Components
```mermaid
flowchart TB
  subgraph Clients
    APP[Flutter app<br/>patient · doctor]
    TV[TV display<br/>/display/{clinic}]
    WEB[Public booking<br/>/book · /b/{code}]
    DASH[Filament dashboard<br/>admin · reception · doctor]
  end
  subgraph Laravel 13
    API[REST /api/v1<br/>Sanctum]
    PUB[Web controllers]
    ACT[Actions<br/>BookAppointment · CancelAppointment · CheckInAppointment<br/>AddWalkIn · CallNext · TicketTransition · FinishVisit · SkipStaleCalls]
    DOM[Domain<br/>QueueOrder · QueueSnapshot · WaitEstimator · SlotFinder]
    EV[QueueChanged<br/>ShouldBroadcastNow]
    SCH[Scheduler<br/>eyadati:housekeeping every minute]
  end
  REV[(Laravel Reverb<br/>Pusher protocol)]
  DB[(MySQL 8)]
  APP --> API --> ACT
  WEB --> PUB --> ACT
  TV -- poll 15 s --> PUB
  DASH --> ACT
  ACT --> DOM --> DB
  ACT --> EV --> REV
  REV -- queue.{doctor}.{date} --> APP
  REV -- clinic.{id}.display --> TV
  SCH --> ACT
```

## Data model
```mermaid
erDiagram
  clinics ||--o{ doctors : has
  clinics ||--o{ patients : has
  clinics ||--o{ users : staff
  doctors ||--o{ schedules : "weekly blocks"
  doctors ||--o{ schedule_exceptions : "day off / delay / custom"
  doctors ||--o{ appointments : ""
  patients ||--o{ appointments : ""
  doctors ||--o{ queue_tickets : ""
  appointments ||--o| queue_tickets : "check-in"
  users ||--o| doctors : "doctor login"
  users ||--o{ patients : "app account (same phone)"
  clinics { string slug UK  int walk_in_every  int late_grace_minutes  int no_show_minutes  int avg_visit_minutes  string display_key }
  schedules { string weekday  string starts_at  string ends_at  int slot_minutes  int walk_in_capacity }
  appointments { date date  string time  string source  string status  string slot_key UK  uuid client_uuid UK  string code UK }
  queue_tickets { date date  int number  string kind  string status  ts checked_in_at  ts called_at  ts served_at  ts done_at  ts promoted_at }
  patients { string name  string phone  int birth_year }
```
- Unique: `patients (clinic_id, phone)`, `queue_tickets (doctor_id, date, number)`, `queue_tickets.appointment_id`, `appointments.slot_key`, `appointments.client_uuid`, `schedule_exceptions (doctor_id, date)`.
- Dates are stored as `Y-m-d` (local Asia/Gaza calendar day), times as `H:i` local; instants (`checked_in_at`, …) in UTC.
- Money: `doctors.fee` in minor units + `currency`.
- No medical data anywhere — by design.

## Key decisions
1. **The queue order is computed, never stored.** `QueueOrder::order()` is a pure function of the waiting tickets, the clinic rules and "now". Every view (board, TV, app, `/b/{code}`) calls `QueueSnapshot::build()`, so they can never disagree. Manual changes are expressed as data (`promoted_at`) rather than positions.
2. **Gap filling uses a simulated clock**: starting at now (+ promoted tickets), each step advances by the average visit; a walk-in goes first when the next appointment is due later than the end of the current step. Together with "1 walk-in after N appointments" this matches "الحضور المباشر يُدرج في الفراغات".
3. **Double booking** is prevented twice: `SELECT … FOR UPDATE` on the doctor row around check-then-insert, and the unique `slot_key` (NULL after cancel, so the slot can be re-booked and NULLs never collide on MySQL or SQLite). `UniqueConstraintViolationException` → 422 "slot taken".
4. **"Next" is refused while a called patient has not come in**: the doctor/reception must start, skip or recall — so a number is never silently lost.
5. **Realtime with a safety net**: `QueueChanged` (ShouldBroadcastNow) on public channels carrying numbers only. The TV page and the app use a tiny hand-written Pusher-protocol client (no npm/CDN), poll every 15 s while the socket is down and every 60 s while it is up.
6. **Patient identity**: one `patients` row per (clinic, phone); the OTP sign-in creates a `users` row with role patient and links all rows with the same phone, so web/phone bookings appear in the app.
7. **Mobile offline**: booking must be confirmed live (slots change by the minute), so there is no outbox; the last good answers (clinics, doctors, appointments, my queue) are kept in SharedPreferences and shown with a "saved copy" note. Bookings carry a `client_uuid` so retries are safe.

## Flows
**Booking** → `SlotFinder` (schedule blocks for the weekday, exception: day off / delay / custom hours, minus active appointments, minus past, within the booking window) → `BookAppointment` (lock, re-check, ResolvePatient, insert with `slot_key`).

**A visit** → reception `CheckInAppointment` (ticket number = max+1 per doctor/day under lock) → doctor `CallNext` (serving→done, first of `QueueSnapshot::waiting` → called) → `start` (served_at) → `CallNext` … Every step dispatches `QueueChanged` and alerts app users with ≤ 3 people ahead (`TurnApproaching`, database notification, once per ticket).

**Housekeeping** (every minute) → `SkipStaleCalls` (called ≥ no_show_minutes ago → skipped, appointment → no_show) and past days' unattended bookings → no_show.
