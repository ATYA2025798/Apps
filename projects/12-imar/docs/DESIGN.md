# Imar design

One system for the admin panel and the printed file. Imar has no mobile app of its own.

**The one rule: amber `#FBBF24` is a lit window, a family living right now in a home that is not safe.** Nothing else is amber: no button, no warning, no highlight. If a screen shows no amber, no such family is on it. (The roof in the logo is the only exception, it is the mark itself.)

## Idea

The panel is the architect's model of the neighbourhoods on the office table.

| Seen | Means |
| --- | --- |
| A plot | An area |
| A storey | One home, one case file |
| White card | Still on paper: surveyed, verified, approved or funded |
| Open concrete frame | Work in progress |
| Brick | Handed over or closed |
| A lit window | A family in an unsafe home (`Assessment::isUnsafeOccupied()`, rejected forms excluded) |

The stepped ground is only how such models are cut. It carries no data. Buildings with a lit window stand in the front rows, where the window can be seen.
The same three materials (`CaseStage::stuff()`) colour the stage board, the stage chart, the case path and the PDF.

## Colour

| Token | Value | Use |
| --- | --- | --- |
| Brick | `#9A3412` | Actions, links, finished homes |
| Concrete | `#57534E` | Work in progress |
| Card | light grey | Waiting stages |
| Night brick | sidebar and the model's base | Frame of the page |
| Damage scale | `DamageLevel::hex()` | Map, damage chart, badge dots, reports. Never used for a stage |

## Type

Tajawal everywhere. Size and weight make the hierarchy. Codes, money, phones and coordinates go through `Fmt::ltr()` so they keep their order in Arabic. An empty value is `-`.

## Signature

`Neighbourhoods` on the dashboard (`App\Queries\AreaModel`, `resources/js/scene.js`): real data, one letter per home (`w`, `b`, `d`; a capital is a lit window). It follows the viewer's own areas or partner. The login shows one building going up. Both stand still when the system asks for reduced motion, and every number in the model is also written below it.

## Paper

`resources/views/pdf/case.blade.php`: owner's name first, the stage path in the three materials, hairline tables. No amber on paper: the unsafe case is written in words.

## Rules for new screens

1. Mark an unsafe occupied home with `Fmt::lit()`, never with a badge colour.
2. Show a stage by its material, a damage level by its dot. Do not mix the two scales.
3. Yes or no is written as a word, or as a grey check when only "yes" matters.
4. No decorative dashes, middle dots or icons in sentences.
5. After changing `scene.js` rebuild `public/ui/scene.js`.
