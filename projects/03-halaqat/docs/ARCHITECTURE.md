# Architecture — حلقات (Halaqat)

## Components
```mermaid
flowchart LR
  subgraph Mobile[Flutter app]
    UI[Screens: circle · recitation · student tabs · children] --> Repo[Repositories]
    Repo --> Outbox[(Drift: outbox + cached_json)]
    Sync[SyncService] --> Outbox
    Meta[QuranMeta<br/>bundled Tanzil JSON]
  end
  Sync -- POST batch, idempotent by client_uuid --> API
  Repo -- GET with offline fallback --> API
  subgraph Backend[Laravel 13]
    API[/api/v1 controllers/] --> Actions
    Filament[Filament 5 dashboard] --> Actions
    Actions[Actions: RecordRecitation · ApplyRecitationToProgress · RecordAttendance · SeedPriorMemorization · RebuildStudentProgress] --> DB[(MySQL)]
    Queries[Queries: MushafMap · ReviewToday · DashboardStats · CircleReport] --> DB
    QI[QuranIndex] --> DB
    Sched[Scheduler: halaqat:refresh-due 00:10 Asia/Gaza] --> DB
  end
```

## Data model
```mermaid
erDiagram
  centers ||--o{ circles : has
  centers ||--o{ users : "staff (center_id)"
  users ||--o{ circles : teaches
  circles ||--o{ students : has
  users ||--o{ students : "parent_id"
  students ||--|| plans : has
  students ||--o{ recitations : has
  students ||--o{ page_progress : "one row per memorized page"
  students ||--o{ attendances : "one per day"
  students ||--o{ exams : has
  surahs { int id "1..114" }
  quran_pages { int id "1..604" }
```
- `recitations`: from/to surah:ayah, **computed** `from_page`, `to_page`, `pages_count`, grade 1–5, mistakes, `client_uuid` unique.
- `page_progress` (derived): unique (student, page), status `memorized|weak|review_due`, last grade/date, `due_on`, times recited.
- `attendances`: unique (student, date), optional `client_uuid`, `parent_notified_at`.
- Dates are stored as `Y-m-d` strings through the `DateOnly` cast on every driver (SQLite included).

## Key rules (spec §3)
1. **Page coverage** — `QuranIndex::pagesForRange` binary-searches the 604 page starts; any page touched by the range is covered. Al-Baqarah 1–141 → pages 2–21.
2. **Review engine** — `ReviewSchedule`: grade 5 → 14 days, 4 → 7, 3 → 3, ≤ 2 → 1 and `weak`. `ApplyRecitationToProgress` skips pages whose last recitation is newer (late offline sync).
3. **Effective status** — a memorized page whose `due_on ≤ today` reads as `review_due` (computed on read, and stored daily by `halaqat:refresh-due`).
4. **Wird** — `ReviewToday`: due pages ordered by `due_on`, weak first on ties, limited by `plans.daily_review_pages` (default 5), grouped into consecutive ranges.
5. **Absence** — `RecordAttendance` upserts the day; first absence of the day sends a database notification to the parent and returns a `wa.me` link (`MessagingChannel` interface → `WaMeChannel`; a WhatsApp Cloud API driver can replace it).

## Offline sync (mobile)
1. Attendance tap / recitation save → row in `outbox` (`pending`), with a fresh `client_uuid`. Re-marking the same student the same day before sync rewrites the pending row.
2. `SyncService.run()` pushes attendance then recitations in chunks of 50 to the batch endpoints; per-item results → `done` (with `whatsapp_url`) or `error` (shown in the queue screen, discardable).
3. Network/5xx/429 → items stay `pending`, `attempts++`; the next run (on reconnect, every 2 min, pull-to-refresh, sync button) resends the same `client_uuid` and the server answers `duplicate`.
4. Reads go through `CachedApi`: the last good answer per screen is kept in `cached_json` and shown with a "saved copy" note when offline.

## Authorization
- Dashboard: admin, center_manager, supervisor (`canAccessPanel`). Every resource query is scoped with `visibleTo($user)`; policies per model (`StudentPolicy::teach` for writes from teachers/managers).
- API: `role:teacher` / `role:parent` middleware + `StudentPolicy::view` on every student endpoint (403 otherwise).

## Decisions
See `docs/ANALYSIS.md` → "قرارات النطاق" (users as parents, partial pages count, derived review_due, DB notifications plus optional Firebase push, Tanzil via quran-meta, no audio).
