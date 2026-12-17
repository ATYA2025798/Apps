#!/usr/bin/env python3
"""Generate Academia brand assets: tokens.json, logo.svg, logo-mark.svg, app icons, contrast report.

Usage: python3 brand/scripts/build_brand.py brand/fonts/IBMPlexSansArabic-Bold.ttf
Requires: uharfbuzz, fonttools, rsvg-convert.
"""
import json
import math
import subprocess
import sys
from pathlib import Path

import uharfbuzz as hb
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont

BRAND = Path(__file__).resolve().parent.parent
PRIMARY = "#3730A3"
ACCENT = "#F59E0B"
SURFACE = "#F5F5FF"


# ---------- colour math (sRGB <-> OKLCH) ----------
def hex_to_rgb(h):
    h = h.lstrip("#")
    return [int(h[i:i + 2], 16) / 255 for i in (0, 2, 4)]


def rgb_to_hex(c):
    return "#" + "".join(f"{round(max(0, min(1, x)) * 255):02X}" for x in c)


def lin(c):
    return c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4


def delin(c):
    return 12.92 * c if c <= 0.0031308 else 1.055 * c ** (1 / 2.4) - 0.055


def rgb_to_oklch(rgb):
    r, g, b = map(lin, rgb)
    l = 0.4122214708 * r + 0.5363325363 * g + 0.0514459929 * b
    m = 0.2119034982 * r + 0.6806995451 * g + 0.1073969566 * b
    s = 0.0883024619 * r + 0.2817188376 * g + 0.6299787005 * b
    l, m, s = (x ** (1 / 3) for x in (l, m, s))
    L = 0.2104542553 * l + 0.7936177850 * m - 0.0040720468 * s
    a = 1.9779984951 * l - 2.4285922050 * m + 0.4505937099 * s
    bb = 0.0259040371 * l + 0.7827717662 * m - 0.8086757660 * s
    return L, math.hypot(a, bb), math.atan2(bb, a)


def oklch_to_rgb(L, C, H):
    a, b = C * math.cos(H), C * math.sin(H)
    l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3
    m = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3
    s = (L - 0.0894841775 * a - 1.2914855480 * b) ** 3
    r = 4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s
    g = -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s
    bl = -0.0041960863 * l - 0.7034186147 * m + 1.7076147010 * s
    return [delin(max(0, min(1, x))) for x in (r, g, bl)]


def luminance(h):
    r, g, b = map(lin, hex_to_rgb(h))
    return 0.2126 * r + 0.7152 * g + 0.0722 * b


def contrast(a, b):
    la, lb = sorted([luminance(a), luminance(b)], reverse=True)
    return (la + 0.05) / (lb + 0.05)


def scale(base):
    L0, C0, H = rgb_to_oklch(hex_to_rgb(base))
    steps = {"50": 0.97, "100": 0.93, "200": 0.87, "300": 0.79, "400": 0.70,
             "500": 0.61, "600": 0.52, "700": 0.44, "800": 0.37, "900": 0.30}
    anchor = min(steps, key=lambda k: abs(steps[k] - L0))
    out = {}
    for k, L in steps.items():
        chroma = C0 * (0.25 if L > 0.9 else 0.55 if L > 0.8 else 0.85 if L > 0.65 else 1.0)
        out[k] = base.upper() if k == anchor else rgb_to_hex(oklch_to_rgb(L, chroma, H))
    return out


# ---------- wordmark -> SVG path ----------
def text_path(font_path, text, size, x, baseline):
    blob = hb.Blob.from_file_path(font_path)
    face = hb.Face(blob)
    font = hb.Font(face)
    buf = hb.Buffer()
    buf.add_str(text)
    buf.guess_segment_properties()
    hb.shape(font, buf, {})
    tt = TTFont(font_path)
    gs = tt.getGlyphSet()
    upem = tt["head"].unitsPerEm
    k = size / upem
    names = tt.getGlyphOrder()
    pen = SVGPathPen(gs)
    cursor = 0
    for info, pos in zip(buf.glyph_infos, buf.glyph_positions):
        gx = cursor + pos.x_offset
        gy = pos.y_offset
        t = TransformPen(pen, (k, 0, 0, -k, x + gx * k, baseline - gy * k))
        gs[names[info.codepoint]].draw(t)
        cursor += pos.x_advance
    return pen.getCommands(), cursor * k


MARK = """<g stroke-linejoin="round" stroke-linecap="round">
  <!-- open book: two geometric pages meeting at a spine -->
  <path d="M61 80 L16 68 V104 L61 116 Z" fill="{p}"/>
  <path d="M67 80 L112 68 V104 L67 116 Z" fill="{p}"/>
  <path d="M26 80 L51 87 M26 92 L51 99" stroke="{s}" stroke-width="4" fill="none"/>
  <path d="M102 80 L77 87 M102 92 L77 99" stroke="{s}" stroke-width="4" fill="none"/>
  <!-- graduation cap: base band + square board seen in perspective (rhombus) -->
  <path d="M38 44 V60 C50 69 78 69 90 60 V44 Z" fill="{p}"/>
  <path d="M64 12 L116 34 L64 56 L12 34 Z" fill="{p}" stroke="{s}" stroke-width="4"/>
  <!-- amber tassel: achievement -->
  <path d="M64 34 L104 40 V62" stroke="{a}" stroke-width="5" fill="none"/>
  <circle cx="104" cy="66" r="7" fill="{a}"/>
  <circle cx="64" cy="34" r="5" fill="{a}"/>
</g>"""


def mark_svg(size=128, bg=None, pad=0.0):
    p, a = PRIMARY, ACCENT
    inner = MARK.format(p=p, a=a, s=SURFACE)
    if pad:
        s = 1 - 2 * pad
        inner = f'<g transform="translate({128*pad} {128*pad}) scale({s})">{inner}</g>'
    bg_rect = f'<rect width="128" height="128" fill="{bg}"/>' if bg else ""
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="{size}" height="{size}">'
            f'{bg_rect}{inner}</svg>\n')


def main():
    font = sys.argv[1]
    sc = scale(PRIMARY)
    tokens = {
        "name": {"ar": "أكاديمية", "en": "Academia"},
        "tagline": {"ar": "حضورٌ موثّق وشهادةٌ تُصدَّق", "en": "Verified attendance, verifiable certificates"},
        "color": {
            "primary": PRIMARY, "onPrimary": "#FFFFFF",
            "accent": ACCENT, "onAccent": "#1F1300",
            "surface": SURFACE, "onSurface": "#15133A",
            "surfaceDark": "#0E0D24", "onSurfaceDark": "#E7E6FF",
            "muted": "#55537A",
            "success": "#15803D", "warning": "#B45309", "danger": "#B91C1C", "info": "#0369A1",
            "attendance": {"present": "#15803D", "late": "#B45309", "absent": "#B91C1C", "excused": "#64748B"},
            "certificate": {"ink": "#15133A", "gold": "#B7791F", "paper": "#FFFDF7"},
            "primaryScale": sc,
        },
        "font": {"ar": "IBM Plex Sans Arabic", "en": "IBM Plex Sans Arabic", "display": "IBM Plex Sans Arabic", "certificate": "Amiri"},
        "radius": {"sm": 8, "md": 12, "lg": 20},
        "spacing": 4,
    }
    (BRAND / "tokens.json").write_text(json.dumps(tokens, ensure_ascii=False, indent=2) + "\n")

    (BRAND / "logo-mark.svg").write_text(mark_svg())
    # adaptive icon foreground: mark within the 66% safe zone
    (BRAND / "icon-foreground.svg").write_text(mark_svg(432, pad=0.2))
    (BRAND / "icon-full.svg").write_text(mark_svg(1024, bg=SURFACE, pad=0.12))

    ar_path, ar_w = text_path(font, "أكاديمية", 64, 0, 0)
    w = 128 + 24 + ar_w + 8
    logo = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.0f} 128" height="128">'
            f'<g transform="translate({ar_w + 8:.1f} 0)">{MARK.format(p=PRIMARY, a=ACCENT, s=SURFACE)}</g>'
            f'<g transform="translate(4 88)"><path d="{ar_path}" fill="{PRIMARY}"/></g></svg>\n')
    (BRAND / "logo.svg").write_text(logo)
    logo_white = logo.replace(f'fill="{PRIMARY}"', 'fill="#FFFFFF"')
    (BRAND / "logo-on-dark.svg").write_text(logo_white)

    subprocess.run(["rsvg-convert", "-w", "1024", "-h", "1024", BRAND / "icon-full.svg", "-o", BRAND / "app-icon-1024.png"], check=True)
    subprocess.run(["rsvg-convert", "-w", "432", "-h", "432", BRAND / "icon-foreground.svg", "-o", BRAND / "app-icon-foreground-432.png"], check=True)
    subprocess.run(["rsvg-convert", "-w", "48", "-h", "48", BRAND / "logo-mark.svg", "-o", BRAND / "preview-mark-48.png"], check=True)
    subprocess.run(["rsvg-convert", "-h", "128", BRAND / "logo.svg", "-o", BRAND / "preview-logo.png"], check=True)

    c = tokens["color"]
    pairs = [("onPrimary on primary", c["onPrimary"], c["primary"]),
             ("primary on surface", c["primary"], c["surface"]),
             ("onSurface on surface", c["onSurface"], c["surface"]),
             ("onAccent on accent", c["onAccent"], c["accent"]),
             ("muted on surface", c["muted"], c["surface"]),
             ("onSurfaceDark on surfaceDark", c["onSurfaceDark"], c["surfaceDark"]),
             ("primary-300 on surfaceDark", sc["300"], c["surfaceDark"]),
             ("white on success", "#FFFFFF", c["success"]),
             ("white on warning", "#FFFFFF", c["warning"]),
             ("white on danger", "#FFFFFF", c["danger"]),
             ("white on info", "#FFFFFF", c["info"]),
             ("accent on surface", c["accent"], c["surface"]),
             ("onAccent on accent (tassel/badges)", c["onAccent"], c["accent"]),
             ("certificate ink on paper", c["certificate"]["ink"], c["certificate"]["paper"]),
             ("certificate gold on paper", c["certificate"]["gold"], c["certificate"]["paper"])]
    lines = ["| Pair | Ratio | AA text (4.5) |", "|---|---|---|"]
    for name, fg, bg in pairs:
        r = contrast(fg, bg)
        lines.append(f"| {name} `{fg}`/`{bg}` | {r:.2f}:1 | {'✔' if r >= 4.5 else '✘ (large/decorative only)'} |")
    (BRAND / "contrast.md").write_text("\n".join(lines) + "\n")
    print("\n".join(lines))


if __name__ == "__main__":
    main()
