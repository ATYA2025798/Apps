---
name: brand-identity
description: Create the full visual identity for one app (logo SVG, color tokens, typography, app icon, theme files for Filament and Flutter). Use in phase P1 of build-next-app.
---

# Brand identity (P1)

Inputs: the "الهوية" section of the spec (name, logo idea, primary/accent/surface, font).

## Output: `projects/NN-slug/brand/`
```
brand/
  tokens.json          # single source of truth
  logo.svg             # icon + Arabic wordmark, horizontal
  logo-mark.svg        # icon only, square, works at 48px
  app-icon-1024.png    # rendered from logo-mark (cairosvg / rsvg-convert)
  BRAND.md             # usage guide
```

## tokens.json shape
```json
{
  "name": {"ar": "كفالة", "en": "Kafala"},
  "color": {
    "primary": "#0F766E", "onPrimary": "#FFFFFF",
    "accent": "#D4A72C", "onAccent": "#1A1A1A",
    "surface": "#FFFBF2", "surfaceDark": "#0B1412",
    "success": "...", "warning": "...", "danger": "...", "info": "...",
    "primaryScale": {"50": "...", "100": "...", "...": "...", "900": "..."}
  },
  "font": {"ar": "IBM Plex Sans Arabic", "en": "IBM Plex Sans", "display": "..."},
  "radius": {"sm": 8, "md": 12, "lg": 20},
  "spacing": 4
}
```
- Generate the 50–900 scale from the primary (OKLCH lightness steps). Check WCAG AA contrast (4.5:1) for text on primary and on surface; adjust shades, not the hue, if they fail. Write the contrast results in BRAND.md.
- Status colors must be distinguishable from the primary (e.g. Nabd's primary is red → use a different danger tone or rely on icons + labels).

## Logo rules
- Hand-written SVG, geometric, ≤ 3 colors, no gradients needed, no stock or trademarked shapes, no copied logos.
- The mark must read at 48×48 and as an Android adaptive icon (keep inside the 66% safe zone).
- Arabic wordmark: use the brand font converted to paths if possible; otherwise `<text>` with font-family and note it.

## Apply the brand
- **Filament:** panel `->colors(['primary' => Color::hex(primary), ...])`, `->font(fontAr)`, `->brandLogo(asset('brand/logo.svg'))`, `->darkMode(true)`, favicon. Custom theme CSS only if needed.
- **Flutter:** generate `lib/core/theme/app_tokens.dart` + `app_theme.dart` (ColorScheme.fromSeed overridden with exact tokens, light + dark), bundle fonts in `assets/fonts` (OFL fonts only: IBM Plex Sans Arabic, Tajawal, Cairo, Amiri — include OFL.txt), launcher icon via `flutter_launcher_icons` config pointing to `brand/app-icon-1024.png`, splash via `flutter_native_splash` using surface color + mark.
- **Public pages / PDFs** use the same tokens.

## BRAND.md contents
Personality (3 adjectives), color table with hex + usage + contrast, typography scale, logo do/don't, icon set used (Heroicons in Filament, Material Symbols Rounded in Flutter).
