# Dukkani design system

One system for the Filament dashboard and the Flutter app. Source of truth: `backend/public/ui/theme.css` (dashboard) and `mobile/lib/core/theme/app_theme.dart` (app). Change them together.

## The one rule
**Yellow (`#FFD23F`, `runout`) means one thing: this item is running out or finished.** It is the yellow card a shopkeeper puts on an empty shelf. It is never a button, a chart or a general warning.

## Colour
Shutter blue (`#26344A`, `#1B2535`) is the stage and the sidebar in both modes; the page itself is a cool grey. Awning orange (`#B14514`, dark mode `#C9480C`) is the main action. Red is for being over the credit limit and for deleting.

## Type
Tajawal only. Western digits, tabular. Money is read left to right as one piece, the sign stays in front of the number. Facts are joined with commas; no middle dots or dashes as separators.

## Signature: the shop shelves
The shop itself under its striped awning. Each bay is a real category with its own kind of goods, and a yellow card stands where an item ran out.
- Dashboard: `backend/resources/js/scene.js` (three.js), fed by the shop's own categories and stock.
- App: `ShelfScene` in `mobile/lib/core/widgets/shelf_scene.dart`, projected solids on a plain Flutter canvas. It opens the stock screen and the login screen; the selling screen keeps only the awning's edge, because there speed comes first.
- Reduced motion shows the final state at once.

`backend/public/ui/scene.js` is the built bundle of `resources/js/scene.js`; rebuild it after an edit, with `three` resolvable, and check it contains no `from"three"`.

## Paper
- **The debt book** (`BookPage`, `BookLine`): a ruled page with the red margin line. An exclamation mark in the margin means over the limit.
- **The receipt**: a slip that comes out of the till printer with a torn foot. The shared picture is the slip alone.

## Rules for the till
- The total is the largest thing on every selling screen, and the button that finishes the step stays under the thumb.
- `CreditBar` shows what a sale on credit would do to the limit before it is confirmed.
- Selling and collecting keep working offline; the notice says so in words, not with a colour alone.
