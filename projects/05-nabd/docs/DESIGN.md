# Nabd design system

One system for the Filament dashboard and the Flutter app. Source of truth: `backend/public/ui/theme.css` (dashboard) and `mobile/lib/core/theme/app_theme.dart` (app). Change them together.

## The one rule
**Amber (`#FFC233`, `critical`) means one thing: this request is critical, somebody needs blood within hours.** It is never a button, a chart or a warning. "Urgent" and "normal" are plain words.

## Colour
Graphite steel is the stage and the sidebar in both modes; the page itself is a cool grey. Red (`#B91C1C`) is blood and the main action. Because red is already taken, errors and states always carry a word next to them.

## Type
Cairo only. Western digits, tabular. A blood group is always read left to right ("O+", never "+O"). Facts are joined with commas; no middle dots or dashes as separators.

## Signature: the blood rail
Bags hanging on the steel rail of a blood bank. The red level always means "so much of what is needed".
- Dashboard: `backend/resources/js/scene.js` (three.js), fed by `App\Queries\BloodRail`. One hook per blood group; a bare hook means no open request.
- Request page: one bag for every unit, full when it has arrived.
- App: `BagScene` in `mobile/lib/core/widgets/bag_scene.dart`, projected solids on a plain Flutter canvas. On the home screen it is the donor's own bag, which fills up as the waiting period passes. A row of five bags is the most a phone shows; the words carry the exact numbers.
- Reduced motion shows the final state at once.

`backend/public/ui/scene.js` is the built bundle of `resources/js/scene.js`; rebuild it after an edit, with `three` resolvable, and check it contains no `from"three"`.

## Rules for the blood bank
- Two initials are the only thing shown about a patient.
- The donor's answer ("I'll donate" or "can't right now") stays under the thumb, and the call button comes first on the page.
- The disclaimer that the blood bank decides stays on every screen where a donor makes a decision.
