# Dawai design

One system for the network dashboard, the pharmacist and patient app, and the invoice.

## The one rule

**Amber `#F59E0B` means "expires within 30 days": dispense or offer it first.** Never on buttons, badges, offers or money.

## Idea

A pharmacy loses money one expiry date at a time, so stock is drawn as a blister pack whose pockets are days.

| Seen | Means |
|---|---|
| pocket (dashboard) | one day; a column is a week, 13 weeks from today |
| pocket (app, expiry) | one week from today |
| capsule | stock that expires then; its size follows its cost |
| amber cap | within 30 days |
| dark teal cap | later |
| pack on the dispense screen | the cart: one capsule per box |
| twelve small pockets in a row | months left in a batch: amber to 30 days, teal to 90, gray after, red outlines once expired |

## Colour

- Teal: stage `#137A72`, night `#0F625B`, action `#0F766E`. The dashboard sidebar is the gray of the foil.
- Red: expired, a stock conflict, a missing prescription.
- Colour never stands alone: a word always says the same thing.

## Type

IBM Plex Sans Arabic with tabular Western digits. A strength such as `250 mg/5 ml` keeps its own direction: `Fmt::medicine()`, `Fmt::ltr()` in the dashboard, `dose()` in the app.

## Signature

- Dashboard: the expiry calendar in WebGL (`resources/js/scene.js`), weekly amounts below aligned to the columns. Data from `App\Queries\ExpiryCalendar`.
- App: `core/widgets/pack_scene.dart` draws the pack, with no 3D package. Only pockets that changed move.
- `Fmt::life()` and the app's `LifeLine` are the same strip and must stay the same calculation.
- Reduced motion shows the final frame.

## Paper

The invoice is white with a teal band. The PDF font has no `₪`, so `Fmt::plain()` writes «شيكل».

## Rules for the app

- Dispensing, checkout and expiry open with a `Stage`; lists of plain records do not. One filled button, in the `ActionDock`.
- The pack hides when the keyboard is open.
- Patients see availability as a word, never a quantity or a price.
- No dashes or middle dots to join facts: use the Arabic comma (`joinFacts`).
- After changing colours: `public/ui/theme.css` holds the tokens, `lib/core/theme/app_theme.dart` the app's.