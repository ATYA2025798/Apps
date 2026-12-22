# Wassel design system

One system for the Filament dashboard, the public tracking page and the Flutter driver app. Source of truth: `backend/public/ui/theme.css` (web) and `mobile/lib/core/theme/app_theme.dart` (app). Change them together.

## The one rule
**Yellow (`#FACC15`, `go`) means movement:** an order in a driver's hands, and the button that moves it on. Nothing that stands still is yellow: not a waiting order, not a chart, not an available driver (that is green).

## Colour
Asphalt (`#26292C`) for the sidebar and the strip under the road, pale sky (`#CBDDE4`, at night `#33424A`) behind the street, concrete grey for the page. Red is a delivery that failed. Links are a dark ochre so they can be read on white.

## Type
Cairo only. Badges and chips need a line height of 1.9, because Cairo's glyph box is 1.874 times the font size. Western digits, tabular. Money is read left to right as one piece. Facts are joined with commas; no middle dots or dashes as separators.

## Signature: the street
A daylight Gaza street: shops on one side, homes on the other, and the vehicles between them. Every parcel and vehicle is a real order.
- Dashboard: `backend/resources/js/scene.js` (three.js), fed by `App\Queries\StreetNow`.
- Driver app: `RoadScene` in `mobile/lib/core/widgets/road_scene.dart`. The vehicle is the driver's own type, stands at the order's stage and carries the parcels already picked up. It is grey when there is no work.
- Custody screen: `CashScene`, the cash as two piles, the company's and the driver's. One bundle is about 100 ₪.
- Tracking page: one parcel on a road in plain CSS, no library, so the page stays under 100 KB.
- Reduced motion shows the final state at once.

`backend/public/ui/scene.js` is the built bundle of `resources/js/scene.js`; rebuild it after an edit, with `three` resolvable, and check it contains no `from"three"`.

## Paper
- **The plate** (`Plate`, `.wz-plate`): the order number framed like a number plate. It is what everybody says on the phone.
- **The waybill**: the order page puts the district first and largest, then the address, then the money.

## Rules for the driver app
- The address is the largest thing on an order, and the next step stays under the thumb.
- Location sharing is always stated in words next to the availability switch.
- Every step works offline; a cloud marks what has not been sent yet.
- Small phones get a shorter street, so the first order stays in view.