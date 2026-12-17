# Apps — Portfolio Lab · Agent Instructions

This repo is a portfolio of **10 full-stack systems** (Laravel dashboard + REST API + Flutter Android app) for Arabic-speaking users, built by an autonomous agent and reviewed by the owner (ATYA2025798).

## Source of truth (read in this order)
1. `ROADMAP.md` — queue, status, progress log. Pick work from here only.
2. `docs/specs/NN-slug.md` — what to build (roles, data model, rules, API, screens, acceptance criteria).
3. `docs/research/NN-slug.md` — competitors, gaps, our angle.
4. `docs/STANDARDS.md` — stack versions and conventions shared by all apps.
5. Skills in `.claude/skills/`: `build-next-app` (the workflow) → `brand-identity`, `laravel-backend`, `flutter-app`, `project-docs`.

## Hard rules
- One app at a time, in ROADMAP order. Never start a new app while one is `in_progress`.
- Each app is **fully self-contained** in `projects/NN-slug/` (the owner will move each one to its own repo). No shared code between apps; copy, don't import.
- Arabic RTL first, English second, in every UI.
- Seed data is **100% fictional**. Never use real people's names, phones or IDs.
- Never commit secrets: no `.env`, keystores, `key.properties`, `google-services.json`, API keys. Only `.env.example`.
- Never publish to Google Play, never touch anything outside this repo.
- App code goes to branch `app/NN-slug` with a Pull Request into `main`. Only `ROADMAP.md` progress updates go directly to `main`.
- Commit often (every major step) so a run interrupted mid-way loses little.
- Be honest in the PR: anything not executed/tested is listed explicitly.
