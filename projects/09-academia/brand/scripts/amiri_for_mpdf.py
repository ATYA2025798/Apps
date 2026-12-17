#!/usr/bin/env python3
"""Make mPDF-compatible copies of Amiri (OFL 1.1).

mPDF 8.x aborts on two lookup kinds that Amiri uses:
- GSUB contextual substitution (type 5, format 3) → rewritten losslessly as the equivalent
  chained-context substitution (type 6, format 3) with empty backtrack/lookahead, which mPDF supports.
- GPOS chained-context positioning (type 8) → removed (contextual kerning only; cursive attachment,
  mark positioning and all shaping stay intact).
The family is renamed "Amiri PDF" so it is never confused with the original font (OFL Reserved Font Name rule
does not apply: Amiri declares no RFN).

Usage: python3 brand/scripts/amiri_for_mpdf.py brand/fonts/Amiri-Regular.ttf backend/public/fonts/AmiriPdf-Regular.ttf
"""
import sys
from fontTools.ttLib import TTFont
from fontTools.ttLib.tables import otTables as ot

src, dst = sys.argv[1], sys.argv[2]
font = TTFont(src)

converted = 0
for lookup in font["GSUB"].table.LookupList.Lookup:
    if lookup.LookupType != 5:
        continue
    new = []
    for st in lookup.SubTable:
        if st.Format != 3:
            new.append(st)
            continue
        ch = ot.ChainContextSubst()
        ch.Format = 3
        ch.BacktrackGlyphCount = 0
        ch.BacktrackCoverage = []
        ch.InputGlyphCount = st.GlyphCount
        ch.InputCoverage = st.Coverage
        ch.LookAheadGlyphCount = 0
        ch.LookAheadCoverage = []
        ch.SubstCount = st.SubstCount
        ch.SubstLookupRecord = st.SubstLookupRecord
        new.append(ch)
        converted += 1
    lookup.SubTable = new
    lookup.LookupType = 6

# Remove GPOS contextual lookups (types 7/8) and re-index the features that point at lookups.
# No remaining GPOS lookup references another lookup (only types 7/8 do), so re-indexing features is enough.
gpos = font["GPOS"].table
old = gpos.LookupList.Lookup
keep = [i for i, lk in enumerate(old) if lk.LookupType not in (7, 8)]
emptied = len(old) - len(keep)
remap = {o: n for n, o in enumerate(keep)}
gpos.LookupList.Lookup = [old[i] for i in keep]
gpos.LookupList.LookupCount = len(keep)
for rec in gpos.FeatureList.FeatureRecord:
    idx = [remap[i] for i in rec.Feature.LookupListIndex if i in remap]
    rec.Feature.LookupListIndex = idx
    rec.Feature.LookupCount = len(idx)

for rec in font["name"].names:
    if rec.nameID in (1, 4, 16):
        rec.string = str(rec.toUnicode()).replace("Amiri", "Amiri PDF")
    if rec.nameID == 6:
        rec.string = str(rec.toUnicode()).replace("Amiri", "AmiriPDF")
font.save(dst)
print(f"{dst}: {converted} GSUB context subtables converted, {emptied} GPOS chain-context lookups removed")
