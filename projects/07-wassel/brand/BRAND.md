# وصّل — Wassel · Brand guide

## الشخصية / Personality
**سريع · واضح · موثوق** — Fast, plain-spoken, trustworthy. Wassel moves parcels and cash; every screen should
feel like a road sign: high contrast, big numbers, no decoration that slows the eye.

## Logo
- `logo-mark.svg` — the letter **و (waw)** drawn as one thick stroke: its round head at the top, its tail sweeping
  down and forward (leftward, the Arabic reading direction) and ending in an **arrowhead**, with two speed lines
  behind it. Black on a yellow rounded tile. Reads at 48×48 (`preview-mark-48.png`).
- `logo.svg` — mark + the wordmark **وصّل** (Cairo Black, converted to paths with HarfBuzz — no font needed).
- `logo-on-dark.svg` — same, wordmark in yellow for dark backgrounds.
- `icon-foreground.svg` / `app-icon-foreground-432.png` — Android adaptive-icon foreground (mark inside the 66 % safe
  zone, transparent background; adaptive background colour = primary `#FACC15`).
- `app-icon-1024.png` — legacy/Play Store icon, full-bleed yellow.
- Rebuild everything: `python3 brand/scripts/build_brand.py brand/fonts/Cairo-Black.ttf` (needs `uharfbuzz`,
  `fonttools`, `rsvg-convert`).

**Do:** keep the mark on yellow or on black; give it clear space of ¼ of its width.
**Don't:** recolour the waw, mirror the mark (the arrow must point left), add gradients/shadows, or put yellow text
on the light surface (1.5:1 — fails contrast).

## Colours (`tokens.json` is the single source of truth)
| Token | Hex | Use | Contrast |
|---|---|---|---|
| primary | `#FACC15` | buttons, active tab, highlights, the tile | `#0A0A0A` on it 12.93:1 ✔ |
| onPrimary | `#0A0A0A` | text/icons on yellow | — |
| primaryText (scale 800) | `#7E5200` | yellow-family *text* on light surfaces (links, amounts) | 6.65:1 on surface ✔ |
| accent | `#0A0A0A` | headers, app bar, the waw | yellow on it 12.93:1 ✔ |
| surface | `#FFFDF0` | page background (warm paper) | onSurface 17.57:1 ✔ |
| surfaceDark | `#0E0D08` | dark mode background | onSurfaceDark 17.89:1 ✔, primary 12.70:1 ✔ |
| success / warning / danger / info | `#15803D` / `#C2410C` / `#B91C1C` / `#1D4ED8` | states | white on each ≥ 5:1 ✔ |

Order status colours (badges, board columns, timeline): new `#64748B` · assigned `#1D4ED8` · picked_up `#7C3AED` ·
on_the_way `#A16207` · delivered `#15803D` · failed `#B91C1C` · returned `#9A3412` — all ≥ 4.5:1 with white text.
Because the primary is yellow, statuses never use yellow: status is always colour **+ label + icon**.
Full table: `contrast.md`.

## Typography
**Cairo** (SIL OFL 1.1, `fonts/OFL-Cairo.txt`), Arabic + Latin subsets merged with fontTools from `@fontsource/cairo`.
| Role | Weight | Size (app) |
|---|---|---|
| Display (big money / order numbers) | Black 900 | 32–40 |
| Title | Bold 700 | 20–22 |
| Label / button | SemiBold 600 | 14–16 |
| Body | Regular 400 | 14–16 |
Numbers use tabular figures where totals are compared (custody, settlements).

## Icons
Heroicons (outline) in the Filament dashboard · Material Symbols Rounded (Flutter `Icons.*_rounded`) in the app.
