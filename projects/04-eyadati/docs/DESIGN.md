# Eyadati design system

One system for the Filament dashboard, the public pages (TV, booking, tracking) and the Flutter app. Source of truth: `backend/public/ui/theme.css` (dashboard), the inline styles of `backend/resources/views/public/` (kept inline so the pages stay light) and `mobile/lib/core/theme/app_theme.dart` (app). Change them together.

## The one rule
**Coral (`#FF8A5C`, `called`) means one thing: this number is being called right now.** The box over the door, the TV, the patient's phone. It is never a button, a chart or a decoration, and it goes away the moment the patient is inside.

## Colour
Deep petrol is the stage and the sidebar in both modes; the page itself is a cool grey. `#0369A1` is the action colour. Walk-ins are teal in charts and lists. Every state sits next to its word.

## Type
IBM Plex Sans Arabic only. Western digits, tabular. Facts are joined with commas; no middle dots or dashes as separators.

## Signature: the waiting hall
A door for every doctor with a number box above it, and the chairs in front of it. An open door means somebody is inside. A pale chair is a waiting ticket with its number on the back, in serving order from the front row.
- Dashboard: `backend/resources/js/scene.js` (three.js), fed by `App\Queries\HallState`.
- App: `HallScene` in `mobile/lib/core/widgets/hall_scene.dart`, projected solids on a plain Flutter canvas. A patient sees only their own number; the people before them are chairs without numbers.
- TV and tracking page: the same box and seats in flat CSS, so old televisions and weak phones can show them.
- Reduced motion shows the final state at once.

`backend/public/ui/scene.js` is the built bundle of `resources/js/scene.js`; rebuild it after an edit, with `three` resolvable, and check it contains no `from"three"`.

## Rules for the clinic
- No patient name on the TV, the tracking page or the hall.
- The doctor has one big button under the thumb: call the next number, or confirm that the called patient came in.
- The TV is read from the far wall: numbers fill their box, names come second, nothing else moves.
