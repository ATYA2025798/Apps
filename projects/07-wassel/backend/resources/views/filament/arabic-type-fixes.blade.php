{{--
    Cairo's glyphs are 1.874em tall (hhea ascender 1303 + descender 571 per 1000 units). Filament's badges use
    text-xs with a 1.333 line height and overflow:hidden (for the ellipsis), so the top and bottom of Arabic
    status labels were cut off — e.g. "تم التسليم" in the order page and its timeline. Unlayered rules win over
    Filament's @layer components, so this small override is enough (no custom theme build needed).
--}}
<style>
    .fi-badge, .fi-badge .fi-badge-label-ctn, .fi-badge .fi-badge-label { line-height: 1.9; }
    .fi-badge { padding-block: .125rem; }
    .fi-badge.fi-size-sm, .fi-badge.fi-size-xs { padding-block: 0; }
</style>
