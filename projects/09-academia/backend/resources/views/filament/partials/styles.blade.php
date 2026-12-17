<style>
    .ac-grid { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); }
    .ac-week { display:grid; gap:.75rem; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); }
    .ac-row { display:flex; align-items:center; justify-content:space-between; gap:.75rem; }
    .ac-actions { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:1rem; }
    .ac-muted { font-size:.85rem; opacity:.7; }
    .ac-big { font-size:2rem; font-weight:700; line-height:1; color:#3730A3; text-align:center; }
    .dark .ac-big { color:#A3B0FF; }
    .ac-table { width:100%; font-size:.875rem; border-collapse:collapse; }
    .ac-table th { text-align:start; font-weight:600; opacity:.7; padding:.5rem; }
    .ac-table td { padding:.5rem; border-top:1px solid rgb(100 116 139 / .2); vertical-align:middle; }
    .ac-table .c { text-align:center; }
    .ac-btns { display:flex; flex-wrap:wrap; gap:.25rem; }
    .ac-scroll { overflow-x:auto; }
    .ac-input { width:5rem; text-align:center; border-radius:.5rem; border:1px solid rgb(100 116 139 / .35); padding:.3rem; background:transparent; }
    .ac-day { border-radius:.75rem; border:1px solid rgb(100 116 139 / .2); padding:.5rem; background:var(--color-white, #fff); min-height:6rem; }
    .dark .ac-day { background:rgb(255 255 255 / .04); }
    .ac-day.today { border-color:#3730A3; box-shadow:0 0 0 1px #3730A3; }
    .ac-day h4 { font-weight:700; font-size:.9rem; margin:0 0 .5rem; }
    .ac-slot { display:block; border-radius:.5rem; padding:.45rem .55rem; margin-bottom:.45rem; font-size:.75rem; background:rgb(55 48 163 / .06); border-inline-start:4px solid #3730A3; }
    .ac-slot:hover { background:rgb(55 48 163 / .12); }
    .ac-slot b { display:block; }
    .ac-ok { color:#15803D; font-weight:700; } .ac-bad { color:#B91C1C; font-weight:700; }
    .ac-toolbar { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; }
</style>
