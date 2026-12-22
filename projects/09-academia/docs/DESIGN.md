# Academia design

One system for the centre's dashboard, the public catalogue, the hall screen, the student and trainer app, and the certificate.

## The one rule

**Amber `#F59E0B` is a student whose attendance is registered.** A person in the hall, a filled seat in a plan, the open session they came to, the present count. Never on buttons, links, icons or money.

## Idea

The centre's halls, cut open. The student scans the code on the wall and sits down in their seat. Everything else follows from the two shapes in that picture: the seat, and the tile of the code.

| Seen | Means |
|---|---|
| person in a chair | registered as present or late |
| amber chair, nobody in it | was present, the session is over |
| empty blue chair | enrolled, not here |
| grey chair | nobody enrolled in it |
| code on the wall | the session is open |
| dim hall | no session is open in it |
| white chair (app) | the student's own seat |

## Colour

- Indigo: stage `#37337F`, night `#262354`, action `#3730A3`. Beech floor `#DCC9A6` only inside a scene.
- Red: absent, overdue, revoked. Ochre: due soon or missing before the certificate. Green: paid, valid, session open.
- Colour never stands alone: a word always says the same thing.

## Type

IBM Plex Sans Arabic with tabular Western digits; Amiri only on the certificate. The roboto fallback in the app is there for `₪`, which Plex Arabic lacks. Codes, times and dates are isolated left to right inside Arabic text.

## Signature

- Dashboard: today's halls in WebGL (`resources/js/scene.js`), one per session, the number cells below aligned to the halls. A trainer sees only their own.
- Hall screen: the real code on night; its tiles turn over when it is renewed.
- App: `core/widgets/academy_scene.dart` draws the hall (`HallScene`), the certificate standing on its edge (`CertificateScene`) and seats as squares (`SeatStrip`), with no 3D package. A student never sees who else is present.
- Calendar: solid is coming, pale was held, amber is open, outlined means its time passed and nobody opened it.
- Motion runs once when a screen opens; reduced motion shows the final frame.

## Paper

The certificate is white with one strip of tiles down its edge, laid out from the certificate's own token. `CertificatePdf::tiles()` and `certificateTiles()` in the app must stay the same calculation, so the paper and the phone show the same strip.

## Rules for the app

- Screens are a `Stage` (indigo, scene, one state) then `Sheet`s. One filled button, in the `ActionDock`.
- Lists of plain records (schedule, payments, courses) have no scene.
- No dashes or middle dots to join facts: use the Arabic comma (`joinFacts`).
- After changing colours: `public/ui/theme.css` holds the tokens, `lib/core/theme/app_theme.dart` the app's.
