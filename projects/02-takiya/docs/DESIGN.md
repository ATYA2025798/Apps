# Takiya design system

One system for the Filament dashboard, the public report and the Flutter app. Source of truth: `backend/public/ui/theme.css` (dashboard) and `mobile/lib/core/theme/app_theme.dart` (app). Change both together.

## The one rule
**Amber (`#F6B13B`, `hot`) means cooked food that is still waiting for its household.** The stew in the pot, the lids of the tins, the remaining count. It is never a button, a badge or a decoration.

## Colour
| Token | Light | Dark |
|---|---|---|
| stage / night | `#3B1B12` / `#26120D` | the same |
| action | `#C2410C` | `#D2521C` |
| ground / card | `#F3F3F4` / `#FFFFFF` | `#141110` / `#1F1A18` |
| ink / text / mute | `#1D1715` / `#3A3230` / `#6B605D` | `#F5F0EE` / `#D8CDC8` / `#A59791` |
| bad / good / warn | `#9F1239` / `#15803D` / `#93590A` | `#FB8AA5` / `#5FD08A` / `#F0B455` |

Soot brown is the kitchen: the sidebar and the stage behind the 3D scenes, in both modes. The page itself is a neutral grey, not cream. States always sit next to a word.

## Type
Tajawal 400 / 500 / 700. Western digits, tabular in every column. Dates and card numbers are isolated left to right inside Arabic lines. No kicker labels, no middle dots or dashes as separators.

## Signature: the pot and the tables
- Dashboard: `backend/resources/js/scene.js` (three.js), fed by `App\Queries\ServingDay`. The pot, then one table per distribution point; the tins on a table are the portions nobody has collected yet. The day switch shows earlier cooking days.
- App: `KitchenScene`, projected solids on a plain Flutter canvas, no engine. 24 tins stand for the point's allocation; a served share leaves only its mark on the table.
- Login screens and the donor's page use the full table as an illustration.
- Reduced motion shows the final state at once.

`backend/public/ui/scene.js` is the built bundle of `resources/js/scene.js`; it must be rebuilt after an edit, with `three` resolvable, and must contain no `from"three"`.

## Rules for the field
- Scanning is the distributor's whole job: the scan button is 72 px high and always in the same place under the thumb, with manual search beside it.
- The verdict after a scan fills the width in solid green or crimson and is read at arm's length: verdict, name, card, special need.
- The public report answers one question first: how many portions reached how many households. Never names, phones or cards.