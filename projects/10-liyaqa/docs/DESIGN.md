# Liyaqa design

One system for the gym's dashboard, the member, reception and trainer app, the receipt and the membership card.

## The one rule

**Lime `#A3E635` means "may train right now".** The hour that is running, the days a member still has, the verdict that opens the door. Never on buttons, links, icons or money.

## Idea

The gym counts in plates, so the system does too. Every visit adds a plate to the peg of its hour; every subscription is a bar loaded with the days that are left.

| Seen | Means |
|---|---|
| black plate on a peg | someone came in during that past hour |
| lime plate on a peg | came in during the running hour |
| white crossbar (dashboard) | the usual count for that hour: same weekday, last four weeks |
| small red plate on the floor | someone was turned away |
| loaded bar | days left, as plates of 30, 10, 5 and 1 |
| orange bar | three days or fewer |
| pale blue bar | frozen |
| empty bar | no current subscription |
| black bar (app, progress) | visits this month |

## Colour

- Green: stage `#1C7A41`, night `#1B2A21`, action `#15803D`.
- Red: refused, unpaid. Orange: about to end or ended. Pale blue: frozen.
- Colour never stands alone: a word always says the same thing.

## Type

Cairo with tabular Western digits. Money is written `1,200 ₪`; times, dates and numbers are isolated left to right inside Arabic text.

## Signature

- Dashboard: the day at the door in WebGL (`resources/js/scene.js`), number cells below aligned to the pegs. Data from `App\Queries\DoorDay`.
- App: `core/widgets/bar_scene.dart` draws the bar (`BarScene`), the day's pegs (`RackScene`) and the bar in one line (`PlateStrip`), with no 3D package.
- `platesOf()` in the app and `App\Filament\Support\Plates::load()` must stay the same calculation.
- Motion runs once when a screen opens; reduced motion shows the final frame.

## Paper

The receipt and the cards are white with a night band. The CairoPdf font has no `₪`, so `Fmt::plain()` writes «شيكل».

## Rules for the app

- Screens that answer one question open with a `Stage` (scene, one state), then `Sheet`s. One filled button, in the `ActionDock`.
- The door verdict fills its card: lime with dark text, or red. It is read from a metre away.
- Lists of plain records have no scene.
- No dashes or middle dots to join facts: use the Arabic comma (`joinFacts`).
- After changing colours: `public/ui/theme.css` holds the tokens, `lib/core/theme/app_theme.dart` the app's.