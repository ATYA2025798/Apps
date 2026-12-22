# Muwalledi design system

One system for the Filament dashboard and the Flutter app. Source of truth: `backend/public/mw/theme.css` (dashboard) and `mobile/lib/core/theme/app_theme.dart` (app). Change both together.

## The one rule
**Yellow (`#FACC15`) means electricity is on right now.** It appears in the 3D scene, the lamp next to a running source and the running hour on the schedule. It is never a button, a badge, a heading or a decoration.

## Colour
| Token | Light | Dark |
|---|---|---|
| ground | `#F3F5FA` | `#0A1022` |
| card | `#FFFFFF` | `#111A33` |
| line / line-soft | `#E1E6F0` / `#EDF0F6` | `#24304F` / `#1B2643` |
| ink / text / mute | `#0B1220` / `#2C3650` / `#5A657F` | `#EEF2FB` / `#CBD5EC` / `#94A2C4` |
| bad / good / warn | `#B91C1C` / `#15803D` / `#A24A08` | `#F98080` / `#5FD08A` / `#F5B35C` |

Night (`#0B1533`) is the sidebar and the stage behind the 3D scenes, in both modes. Navy `#1E3A8A` is the only action colour on light, `#A4BFFF` on dark. Red, green and amber are states and always sit next to a word.

## Type
IBM Plex Sans Arabic, 400 / 500 / 600 / 700. Western digits, tabular in every column of numbers. App scale: 13 label, 15 body, 16 row, 20 title, 34 the one figure a screen is about. No kicker labels, no gradient text, no letter-spaced capitals.

## Shape
Card radius 10, control radius 7 (web) and 8 (app). A 1 px line separates; shadows are not used for grouping. One `Sheet` holds many rows; do not wrap each row in its own card.

## Signature: the network in 3D
- Dashboard: `backend/resources/js/network-scene.js` (three.js). Real sources, lines and subscriber counts; a line lights up while its source is scheduled to run.
- App: `HouseScene`, projected boxes on a plain Flutter canvas, no engine. Lit by `PowerNow` from `/me/schedule`.
- Login screens use the lit scene as an illustration.
- Motion: 150–250 ms for controls, 900 ms for power coming on. Reduced motion shows the final state at once.

Rebuild the dashboard bundle after editing its source. The machine needs `three` and `rolldown` resolvable from `backend/`:

    npx rolldown resources/js/network-scene.js --file public/mw/network-scene.js --format esm --minify

Check that the result has no `from"three"` left in it. If it does, `three` was not found and the scene will not load.

`public/mw/THREE-LICENSE.txt` must ship with the bundle.

## Components
- **Statement line** (`Fact`, `.mw-lines`): label on the near edge, value on the far edge.
- **State** (`StateWord`): 8 px dot and a word. No filled pills.
- **Action dock** (app): the screen's one or two main actions, fixed above the tab bar; the primary one is navy.
- **Day band** (app): 24 hours, running hours navy, the current window yellow, a line at this minute.
