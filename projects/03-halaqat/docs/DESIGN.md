# Halaqat design system

One system for the Filament dashboard, the PDF report and the Flutter app. Source of truth: `backend/public/ui/theme.css` (dashboard) and `mobile/lib/core/theme/app_theme.dart` (app). Change both together.

## The one rule
**Gold (`#E3B23C`, `due`) means pages whose review time has come.** The head of a volume, a page cell, the first figure on the dashboard. It is never a button, a grade or a decoration.

## Colour
Green leather is the stage and the sidebar in both modes; the page itself is a neutral grey, not cream. `#14532D` is the action colour. Memorised is `#2B8A50`, weak is `#C43A2F`. A weak page is also cut short or outlined, so colour is never the only sign, and every state sits next to a word.

## Type
IBM Plex Sans Arabic for everything that is read or used. Amiri only for the numerals on the case and for the one statement on a stage. Western digits, tabular in columns. Facts are joined with commas; no kicker labels, no middle dots or dashes as separators.

## Signature: the rab'a
The mushaf bound in thirty volumes in a wooden case. A volume rises out of the case by the share of its pages that is memorised, and the gold at its head is the share due for review.
- Dashboard: `backend/resources/js/scene.js` (three.js), fed by `App\Queries\JuzShelf`, for all circles, one circle or one student. The case breaks into two or three tiers on narrow screens.
- App: `ShelfScene` in `mobile/lib/core/widgets/shelf_scene.dart`, projected solids on a plain Flutter canvas, always two tiers.
- No Quran text is ever drawn on the volumes: they are an illustration of progress, not a mushaf.
- Reduced motion shows the final state at once.

`backend/public/ui/scene.js` is the built bundle of `resources/js/scene.js`; rebuild it after an edit, with `three` resolvable, and check it contains no `from"three"`.

## Rules for the circle
- Attendance takes one tap per student, with "mark the rest present" at the top.
- A grade is five numbered buttons. Two or less is drawn in the weak colour because it turns the pages weak.
- Saving stays under the thumb, at the bottom of the recitation screen.
- The map lists thirty rows, one per juz, each with all its pages; a row opens into numbered pages.
