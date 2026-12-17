#!/usr/bin/env python3
"""mPDF cannot read GDEF MarkGlyphSets (Cairo uses them). Write PDF-only copies of Cairo without mark filtering sets.

Usage: python3 brand/scripts/pdf_fonts.py brand/fonts backend/resources/fonts/pdf
"""
import sys
from pathlib import Path

from fontTools.ttLib import TTFont

src, dst = Path(sys.argv[1]), Path(sys.argv[2])
dst.mkdir(parents=True, exist_ok=True)
for weight in ("Regular", "Bold"):
    font = TTFont(src / f"Cairo-{weight}.ttf")
    gdef = font["GDEF"].table
    gdef.Version = 0x00010000
    if hasattr(gdef, "MarkGlyphSetsDef"):
        del gdef.MarkGlyphSetsDef
    for tag in ("GSUB", "GPOS"):
        if tag in font:
            for lookup in font[tag].table.LookupList.Lookup:
                if lookup.LookupFlag & 0x0010:
                    lookup.LookupFlag &= ~0x0010
                    if hasattr(lookup, "MarkFilteringSet"):
                        del lookup.MarkFilteringSet
    font.save(dst / f"Cairo-{weight}.ttf")
    print("wrote", dst / f"Cairo-{weight}.ttf")
