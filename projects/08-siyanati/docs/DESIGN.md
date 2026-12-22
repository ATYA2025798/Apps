# Siyanati design

One system for the shop's dashboard, the technician's app, the public tracking page and the receipt.

## The one rule

**Cyan `#22D3EE` is a lit screen, and a lit screen means the device works again.** It appears on devices that are ready or delivered and on their count. Never on buttons, links, icons or decoration.

## Idea

The repair bench. Every device in the shop lies on the anti-static mat, in the compartment of its stage, and looks the way it really does at that point:

| State | Device |
|---|---|
| received, diagnosing | dark; cracked when the intake check says the screen is damaged |
| waiting for approval | a price tag on the glass |
| approved, repairing | open, screen lifted, board and battery showing |
| waiting for parts | open, the empty bay outlined in copper |
| testing | colour bars |
| ready, delivered | lit |
| rejected, cannot repair | face down |

The same picture is used in 3D on the dashboard and the app, small in lists (`DeviceGlyph`), and as SVG on the tracking page.

## Colour

- Mat `#2D5870`, night slate `#232E3A`, action slate `#334155`.
- Copper `#B87F3F` is the second colour of charts and the missing part.
- Red: late, damaged, cannot repair. Amber: waiting on someone. Green: money received, checks that passed.
- Colour never stands alone: a word always says the same thing.

## Type

IBM Plex Sans Arabic, tabular Western digits. The roboto fallback in the app is there for `₪`, which Plex Arabic lacks. Numbers, IMEIs and dates are isolated left to right inside Arabic text.

## Signature

- Dashboard: the bench in WebGL (`resources/js/scene.js`), one compartment per stage, the number cells below it aligned to the compartments. On a phone the camera stays near and walks along the bench.
- App: the technician's own mat on «تذاكري» and the device itself on its ticket, drawn by `core/widgets/device_scene.dart` with no 3D package.
- Motion runs once when a screen opens; reduced motion shows the final frame.

## Paper

The receipt is 80 mm, black only, dashed rules, QR to the tracking page. No scene, no colour.

## Rules for the app

- Screens are a `Stage` (night, scene, one figure or state) then `Sheet`s. One filled button, in the `ActionDock`.
- Staff read «بانتظار موافقة الزبون», the customer reads «بانتظار موافقتك» (`TicketStatus::forStaff()`).
- The lock code is shown for 30 seconds and never stored.
- No dashes or middle dots to join facts: use the Arabic comma (`joinFacts`).
- After changing colours: `public/ui/theme.css` holds the tokens, `lib/core/theme/app_theme.dart` the app's.