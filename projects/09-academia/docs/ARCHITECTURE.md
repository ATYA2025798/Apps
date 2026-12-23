# Architecture

```mermaid
flowchart TB
  subgraph Clients
    A[Android app<br/>Flutter · Riverpod · dio]
    D[Filament dashboard<br/>admin · registrar · trainer]
    H[Hall screen /live/session<br/>plain JS, polls every 3 s]
    P[Public pages<br/>/courses · /verify/token]
  end
  subgraph Laravel 13
    API[REST /api/v1<br/>Sanctum tokens]
    ACT[Actions = business rules]
    DOM[Domain: QrToken · FinalGrade · AttendanceRate · ScheduleExpander · InstallmentSplitter · Eligibility]
    PDF[CertificatePdf<br/>mPDF + Amiri PDF + QR]
    POL[Policies per model/role]
  end
  DB[(MySQL 8)]
  A --> API --> ACT
  D --> ACT
  H --> ACT
  P --> ACT
  ACT --> DOM
  ACT --> DB
  API -. authorize .-> POL
  D -. authorize .-> POL
  ACT --> PDF
```

## Data model
```mermaid
erDiagram
  courses ||--o{ groups : has
  trainers ||--o{ groups : teaches
  rooms ||--o{ groups : hosts
  groups ||--o{ group_sessions : "generated from schedule"
  groups ||--o{ enrollments : has
  students ||--o{ enrollments : has
  enrollments ||--o{ installments : "split into"
  group_sessions ||--o{ attendances : records
  students ||--o{ attendances : has
  groups ||--o{ assessments : has
  assessments ||--o{ grades : has
  enrollments ||--o{ certificates : "issued for"
  courses ||--o{ registration_requests : "pre-registered"
  users ||--o| trainers : "login"
  users ||--o| students : "app login"
```
Key constraints: `attendances (group_session_id, student_id)` unique (no double attendance) · `enrollments (student_id, group_id)` unique · `grades (assessment_id, student_id)` unique · `certificates.serial` and `verify_token` unique · `installments.receipt_no` unique · `group_sessions (group_id, date, start_time)` unique. Money is integer minor units + currency; installments snapshot `fx_rate_to_ils` when paid. All `*_at` columns are UTC; `date`/`time` columns are Asia/Gaza wall-clock values.

## Attendance flow (rotating QR)
```mermaid
sequenceDiagram
  participant T as Trainer
  participant S as Hall screen
  participant API as Laravel
  participant St as Student app
  T->>API: POST /sessions/{id}/open (only on its day)
  loop every 30 s
    S->>API: GET /live/{id}/frame?fresh=1 (or app: GET /sessions/{id}/qr)
    API-->>S: ACA1.id.exp.nonce.HMAC (valid 45 s)
  end
  St->>API: POST /attendance/scan {payload}
  API->>API: verify HMAC (constant time), exp, session open, enrolled (active/completed)
  API->>API: insert attendance (unique index; race → "already recorded")
  API-->>St: 201 present/late · 200 already · 422 reason
  T->>API: POST /sessions/{id}/close → absentees recorded (method: system)
```

## Certificate eligibility
`EnrollmentProgress` computes, per enrollment: held sessions = closed sessions of the group; attended = present + late among them; attendance % = attended / held; final grade = Σ(score/max × weight) / Σ weight (missing score = 0; no assessments = no grade requirement); fully paid = no unpaid installment. `Eligibility::evaluate` returns the list of failed conditions, shown in the dashboard, the bulk-issue report and the app.

## Phone notifications
`reminders:send` runs every minute and looks at a window (a session within the next hour; an installment due today or tomorrow, 10:00–20:00 Gaza), so a missed run loses nothing.
Before sending it inserts a row in `push_reminders` (primary key user + item + time); only the run that wrote the row sends, so overlapping runs cannot ring twice.
Cancelling a session and `GenerateSessions` (days or hours changed) ring the students directly. `FcmChannel` queues one `SendPush` per registered phone after commit.
The schedule and payment screens are the record, there is no notification list. Without a Firebase file nothing is sent or marked (`PUSH.ar.md`).

## Key decisions
- **QR TTL 45 s** with 30 s rotation: tolerant to slow networks, short enough that a shared photo is useless by the time it arrives. Secret derived from `APP_KEY` unless `ACADEMIA_QR_SECRET` is set.
- **No offline scan queue** (unlike the field apps in this portfolio): a queued scan would always be rejected as expired. Read screens use a cached copy instead.
- **Certificates rendered on demand**, never stored: the PDF always reflects revocation and the current academy name; nothing to back up but the database.
- **Amiri for PDFs** needed a converted copy (GSUB type 5 → type 6 format 3; GPOS contextual kerning removed) because mPDF 8 aborts on Amiri's contextual lookups. Shaping is unchanged (checked visually: `screenshots/certificate.png`).
- **Pre-registration** is a separate table (`registration_requests`) so the public form never creates students directly; the registrar converts a request into student + enrollment through the same `EnrollStudent` rules.
- **Hall screen** is a tiny Blade page with plain JS polling JSON (no WebSockets), so it runs on any old TV browser; the Filament pages use `wire:poll` for counters.
- **Trainer access** is enforced in three places: policies (`run`/`view`), the group resource query (`taughtBy`), and API route middleware (`role:trainer`).
