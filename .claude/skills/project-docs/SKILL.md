---
name: project-docs
description: Write the complete documentation set for one app (bilingual README, user guide per role, architecture, API docs, setup and deployment, Play Store listing draft, changelog). Use in phase P6 of build-next-app.
---

# Project documentation (P6)

All docs live inside the app folder so they move with it to its own repo.

```
projects/NN-slug/
  README.md                 # Arabic first, then English (same content)
  docs/
    USER_GUIDE.ar.md        # one section per role, step by step, with screenshot placeholders
    ARCHITECTURE.md         # diagram (Mermaid) of components, data model ERD (Mermaid), sync flow, key decisions
    API.md                  # how to auth, endpoint table, examples (curl), link to openapi.json
    openapi.json
    SETUP.md                # local dev (Docker), env vars, seeding, demo accounts, running tests
    DEPLOYMENT.md           # VPS/shared hosting steps, queue worker, scheduler, storage link, backups, HTTPS
    PLAY_STORE.md           # listing draft: title (≤30), short desc (≤80), full desc (AR+EN), category, data-safety answers draft, privacy policy draft, screenshots list, closed-testing plan (12 testers × 14 days)
    PRIVACY_POLICY.ar.md
    CHANGELOG.md
  screenshots/              # filled by the owner or by the agent if a renderer is available
  LICENSE                   # MIT unless the owner says otherwise
```

## README structure
1. Logo + name + one-line value proposition
2. Badges (Laravel, Filament, Flutter, License)
3. المشكلة · الحل · لمن؟
4. الميزات (grouped by role) — highlight "our angle" items from research
5. لقطات الشاشة (grid placeholders with captions)
6. البنية التقنية (stack table + Mermaid diagram)
7. التشغيل السريع (5 commands max) + demo accounts table
8. الاختبارات (how to run + current count/status)
9. خارطة الطريق (next features from research gaps not in MVP)
10. الإسناد (third-party data/fonts licenses, e.g. Tanzil CC BY 3.0, OFL fonts)
11. English section mirroring 1–10

## Writing rules
- Plain Modern Standard Arabic, short sentences, no marketing fluff; numbers and facts must match the code (counts of tests, endpoints, roles).
- Every command in docs must have been run, or be marked "لم يُجرب في بيئة البناء".
- No real personal data, no links to the owner's private systems.
