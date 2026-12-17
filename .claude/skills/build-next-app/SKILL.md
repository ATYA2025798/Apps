---
name: build-next-app
description: The workflow for building the next app from ROADMAP.md end to end (brand, Laravel backend, Filament dashboard, API, Flutter app, docs, PR). Use at the start of every agent run in this repo.
---

# Build the next app

## 0. Orient (5 min)
1. Read `CLAUDE.md`, `ROADMAP.md`, `docs/STANDARDS.md`.
2. Find the app (parallel mode, see CLAUDE.md): a `stopped` or abandoned `in_progress` app, else the first `queued`; claim it on `main` before anything else. Skip apps another live run has claimed. If none left → go to §9.
3. Read its `docs/specs/NN-slug.md` and `docs/research/NN-slug.md` fully.
4. Check out / create branch `app/NN-slug` (fetch it from origin if it exists, continue from its last commit). Read the last progress-log lines for this app to know where to resume.
5. On `main`, set status `in_progress` in ROADMAP (first run of this app only).

## 1. Refresh research (first run of this app only, ~10 min)
Run 3–5 web searches for new competitors/features since the research date. Append a dated "تحديث" section to the research file if anything matters. Don't rewrite the spec unless something is clearly wrong; if you change scope, record why in the spec under "قرارات".

## 2. Tooling check
Try installing what you need: PHP 8.3+ & Composer, Node (for Filament assets), Flutter SDK (git clone from GitHub `flutter/flutter` stable branch). The network is allow-listed; if a download is refused, **don't loop on retries** — note it, continue writing code carefully, and list un-run checks in the PR.

## 3. Phases (commit + push after each)
- **P1 Brand** → skill `brand-identity`.
- **P2 Backend core** → skill `laravel-backend` (§ models, migrations, enums, policies, services for business rules, seeders).
- **P3 Dashboard** → skill `laravel-backend` (§ Filament).
- **P4 API + tests** → skill `laravel-backend` (§ API, tests). Business rules from the spec get Unit tests; every endpoint and policy gets Feature tests.
- **P5 Flutter app** → skill `flutter-app`.
- **P6 Docs** → skill `project-docs`.
- **P7 Verify** → run the Definition of Done from `docs/STANDARDS.md`; go through every acceptance criterion in the spec and tick it in the PR description or explain.

Commit messages: `[NN-slug] P2: models and migrations for …`. Push with `git -c push.negotiate=true push -u origin app/NN-slug`.

## 4. Pacing across runs
A single run may not finish an app. Before your context or time runs low:
1. Commit and push everything.
2. On `main`, append to ROADMAP progress log: `YYYY-MM-DD · NN-slug · done: P1,P2 · next: P3 Filament resources for X · blockers: …`.
3. Stop cleanly. The next run resumes from the log.
Quality beats speed: never skip tests or docs to "finish" a phase.

## 5. Open the PR (end of P7)
`gh pr create --base main --head app/NN-slug` with title `[NN] <Arabic name> — <English name>` and body (Arabic first):
- ملخص الفكرة والقيمة · ما تم بناؤه · لقطات (if produced) · نتائج الاختبارات (exact numbers) · معايير القبول ✔/✘ · ما لم يُنفذ أو لم يُختبر ولماذا · خطوات التحقق على جهازك (Claude Code): `docker compose up`, `flutter run --dart-define=API_BASE_URL=...`, حسابات التجربة.

## 6. Update main
On `main`: ROADMAP status → `in_review`, PR link; root `README.md` projects table row (number, name, Arabic one-liner, stack, status). Commit `[roadmap] NN-slug in review`.

## 7. Report to the owner
Send a short Arabic message (SendUserMessage if available): app name, what was built, test results, PR link, what to check locally, and which app is next.

## 8. Then stop
One app per conversation (owner's rule): after the PR is open and main is updated, stop. Never start another app in the same conversation; other apps run in their own conversations (possibly at the same time).

## 9. All apps done
Send a final Arabic summary of all 10 PRs. If a tool to delete/disable this scheduled task is available, disable it; otherwise tell the owner it can be deleted.
