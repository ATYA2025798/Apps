# ROADMAP — Portfolio Lab

Status values: `queued` · `in_progress` · `in_review` (PR open) · `done` (merged by owner)

| # | App | Folder | Branch | Status | PR |
|---|-----|--------|--------|--------|----|
| 01 | كفالة — Kafala | `projects/01-kafala` | `app/01-kafala` | done | [#1](https://github.com/ATYA2025798/Apps/pull/1) |
| 02 | تكية — Takiya | `projects/02-takiya` | `app/02-takiya` | in_review | [#2](https://github.com/ATYA2025798/Apps/pull/2) |
| 03 | حلقات — Halaqat | `projects/03-halaqat` | `app/03-halaqat` | done | [#3](https://github.com/ATYA2025798/Apps/pull/3) |
| 04 | عيادتي — Eyadati | `projects/04-eyadati` | `app/04-eyadati` | in_review | [#4](https://github.com/ATYA2025798/Apps/pull/4) |
| 05 | نبض — Nabd | `projects/05-nabd` | `app/05-nabd` | done | [#5](https://github.com/ATYA2025798/Apps/pull/5) |
| 06 | دكاني — Dukkani | `projects/06-dukkani` | `app/06-dukkani` | done | [#9](https://github.com/ATYA2025798/Apps/pull/9) |
| 07 | وصّل — Wassel | `projects/07-wassel` | `app/07-wassel` | in_review | [#10](https://github.com/ATYA2025798/Apps/pull/10) |
| 08 | صيانتي — Siyanati | `projects/08-siyanati` | `app/08-siyanati` | in_review | [#6](https://github.com/ATYA2025798/Apps/pull/6) |
| 09 | أكاديمية — Academia | `projects/09-academia` | `app/09-academia` | in_review | [#7](https://github.com/ATYA2025798/Apps/pull/7) |
| 10 | لياقة — Liyaqa | `projects/10-liyaqa` | `app/10-liyaqa` | done | [#8](https://github.com/ATYA2025798/Apps/pull/8) |
| 11 | دوائي — Dawai | `projects/11-dawai` | `app/11-dawai` | in_review | [#11](https://github.com/ATYA2025798/Apps/pull/11) |
| 12 | إعمار — I'mar | `projects/12-imar` | `app/12-imar` | in_progress | |
| 13 | مولّدي — Muwalledi | `projects/13-muwalledi` | `app/13-muwalledi` | in_progress | |

## Build phases per app (tick in the progress log)
P1 brand · P2 backend core (models, migrations, policies, seeders) · P3 dashboard (Filament) · P4 API + tests · P5 Flutter app · P6 docs · P7 verification + PR

## Progress log
<!-- The agent appends one line per run: date · app · phases done · next step · blockers -->
- 2026-12-17 · 01-kafala · done: P1,P2,P3,P4 (121 Pest tests green) · next: P5 Flutter app · blockers: larastan not installable (phpstan dist via api.github.com refused; source too heavy)
- 2026-12-17 · 01-kafala · done: P5,P6,P7 · PR #1 opened (Pest 121/463 ✔, Flutter analyze 0, flutter test 26 ✔) · next: 02-takiya P1 · blockers: no Android SDK (dl.google.com refused) → no APK; no Docker daemon; larastan not installable
- 2026-12-17 · 02-takiya · done: P1 (brand) · next: P2 backend core (reuse Kafala patterns from app/01-kafala: Actions, policies, Filament LocalizedResource, tus not needed) · blockers: none new
- 2026-12-17 · 02-takiya · done: P2,P3,P4,P5,P6,P7 · PR #2 opened (Pest 113/402 ✔, Flutter analyze 0, flutter test 33 ✔) · next: 03-halaqat P1 · blockers: no Android SDK (dl.google.com refused) → no APK, camera untested on device; no Docker daemon; larastan not installable
- 2026-12-17 · 03-halaqat · done: P1,P2,P3,P4,P5,P6,P7 · PR #3 opened (Pest 117/434 ✔, Flutter analyze 0, flutter test 30 ✔) · next: 04-eyadati P1 · blockers: tanzil.net refused (data taken from npm quran-meta, MIT, embeds Tanzil CC BY 3.0); no Android SDK → no APK; no Docker daemon; larastan not installable
- 2026-12-17 · 04-eyadati · done: P1,P2,P3,P4,P5,P6,P7 · PR #4 opened (Pest 102/420 ✔, Pint ✔, Flutter analyze 0, flutter test 23 ✔) · next: 05-nabd P1 · blockers: no Android SDK → no APK; no Docker daemon; live Reverb server not run (broadcast + polling tested); larastan not installable
- 2026-12-17 18:09 UTC · 05-nabd · claimed (this run; P1 done, P2 in progress on app/05-nabd)
- 2026-12-17 18:10 UTC · 06-dukkani · claimed by a new run
- 2026-12-17 18:09 UTC · 07-wassel · claimed by a new run
- 2026-12-17 18:10 UTC · 08-siyanati · claimed by a new run
- 2026-12-17 18:10 UTC · 09-academia · claimed by a new run
- 2026-12-17 18:10 UTC · 10-liyaqa · claimed by a new run
- 2026-12-17 18:36 UTC · 08-siyanati · done: P1,P2,P3,P4 (Pest 114 ✔) · next: P5 Flutter technician app · blockers: none
- 2026-12-17 18:37 UTC · 10-liyaqa · done: P1,P2,P3,P4 (Pest 107/454 ✔) · next: P5 Flutter app · blockers: none
- 2026-12-17 18:41 UTC · 09-academia · done: P1,P2,P3,P4 (Pest 122/463 ✔) · next: P5 Flutter app · blockers: none new
- 2026-12-17 · 05-nabd · done: P1,P2,P3,P4,P5,P6,P7 · PR #5 opened (Pest 297/579 ✔, Pint ✔, Flutter analyze 0, flutter test 27 ✔; independent review: 7 findings fixed) · next: none for this app · blockers: no Android SDK → no APK; no Docker daemon; FCM needs owner's google-services.json; composer source fallback rewrote the repo's git remote (fixed; warning added to STANDARDS)
- 2026-12-17 18:51 UTC · 08-siyanati · done: P1,P2,P3,P4,P5,P6,P7 · PR #6 opened (Pest 114/733 ✔, Pint ✔, Flutter analyze 0, flutter test 27 ✔) · blockers: no Android SDK → no APK; no Docker daemon; thermal printer not tested physically; larastan not installable
- 2026-12-17 19:01 UTC · 09-academia · done: P1,P2,P3,P4,P5,P6,P7 · PR #7 opened (Pest 124/471 ✔, Pint ✔, Flutter analyze 0, flutter test 25 ✔) · blockers: no Android SDK → no APK, camera scan untested on device; no Docker daemon; MySQL not run; larastan not installable
- 2026-12-17 19:04 UTC · 10-liyaqa · done: P1,P2,P3,P4,P5,P6,P7 · PR #8 opened (Pest 107/454 ✔, Pint ✔, Flutter analyze 0, flutter test 31 ✔) · blockers: no Android SDK → no APK, camera scan untested on device; no Docker daemon; MySQL not run; larastan not installable
- 2026-12-17 19:30 UTC · 06-dukkani · done: P1,P2,P3,P4,P5,P6,P7 · PR #9 opened (Pest 109/613 ✔, Pint ✔, Flutter analyze 0, flutter test 35 ✔) · blockers: no Android SDK → no APK; no Docker daemon; Bluetooth ESC/POS deferred; larastan not installable
- 2026-12-17 19:47 UTC · 07-wassel · done: P1,P2,P3,P4,P5,P6,P7 · PR #10 opened (Pest 151/559 ✔, Pint ✔, Flutter analyze 0, flutter test 33 ✔) · blockers: no Android SDK → no APK; no Docker daemon; live Reverb not run; OSM tiles blocked in build env; larastan not installable
- 2026-12-17 · 11-dawai, 12-imar, 13-muwalledi · added to the queue by the owner (research + spec) · next: parallel runs
- 2026-12-17 22:20 UTC · 11-dawai · claimed by a new run
- 2026-12-17 22:20 UTC · 12-imar · claimed by a new run
- 2026-12-17 22:21 UTC · 13-muwalledi · claimed by a new run
- 2026-12-17 22:45 UTC · 10-liyaqa · PR #8 merged by the owner → done
- 2026-12-17 22:45 UTC · 06-dukkani · PR #9 merged by the owner → done
- 2026-12-17 22:47 UTC · 11-dawai · done: P1,P2,P3,P4 (Pest 142/565 ✔) · next: P5 Flutter app · blockers: none
- 2026-12-17 22:49 UTC · 13-muwalledi · done: P1,P2,P3,P4 (Pest 121/508 ✔) · next: P5 Flutter app · blockers: none
- 2026-12-17 22:53 UTC · 12-imar · done: P1,P2,P3,P4 (Pest 108/654 ✔) · next: P5 Flutter app · blockers: none
- 2026-12-21 19:55 UTC · 11-dawai · done: P6,P7 · PR #11 opened (Pest 152/593 ✔, Pint ✔, Flutter analyze 0, flutter test 36 ✔, API E2E 9/9; independent review: 13 findings fixed) · blockers: no Android SDK → no APK; no browser → no dashboard screenshots; no Docker daemon; larastan not installable
