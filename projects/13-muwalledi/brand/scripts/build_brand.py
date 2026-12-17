#!/usr/bin/env python3
"""Generate Muwalledi brand assets: tokens.json, logo.svg, logo-mark.svg, app icons, contrast report.

Usage: python3 brand/scripts/build_brand.py brand/fonts/Cairo-ExtraBold.ttf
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
             "500": 0.62, "600": 0.54, "700": 0.46, "800": L0, "900": L0 - 0.08}
    out = {}
    for k, L in steps.items():
        chroma = C0 * (0.35 if L > 0.9 else 0.7 if L > 0.8 else 1.0)
        out[k] = base.upper() if k == "800" else rgb_to_hex(oklch_to_rgb(L, chroma, H))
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


PRIMARY = "#1E3A8A"   # night navy
ACCENT = "#FACC15"    # electric yellow
INK = "#0B1220"
SURFACE = "#EFF6FF"


def gear_path(cx, cy, r_in, r_out, teeth=8):
    """Gear outline: `teeth` flat-topped teeth between r_in and r_out."""
    pts = []
    step = 2 * math.pi / teeth
    for i in range(teeth):
        a = i * step - math.pi / 2
        for da, r in ((-0.30, r_in), (-0.17, r_out), (0.17, r_out), (0.30, r_in)):
            ang = a + da * step * 1.6
            pts.append((cx + r * math.cos(ang), cy + r * math.sin(ang)))
    d = "M" + " L".join(f"{x:.1f} {y:.1f}" for x, y in pts) + " Z"
    return d


def emblem(gear, hole, bolt):
    """Gear (the loop of «م») + descending tail on the left + a lightning bolt inside."""
    cx, cy = 72, 52
    parts = []
    # tail of the letter Meem: drops from the gear's lower-left side
    parts.append(f'<path d="M30 70 Q22 70 22 80 V114 Q22 122 30 122 Q38 122 38 114 V84 Q38 76 46 76 H52 V62 H40 Q30 62 30 70 Z" fill="{gear}"/>')
    parts.append(f'<path d="{gear_path(cx, cy, 40, 50)}" fill="{gear}" stroke="{gear}" stroke-width="4" stroke-linejoin="round"/>')
    parts.append(f'<circle cx="{cx}" cy="{cy}" r="29" fill="{hole}"/>')
    # lightning bolt
    parts.append(f'<path d="M78 24 L58 56 H70 L64 80 L88 46 H75 L82 24 Z" fill="{bolt}" stroke="{gear}" stroke-width="3" stroke-linejoin="round"/>')
    return "".join(parts)


def mark_svg(size=128, bg=None, pad=0.0, gear=PRIMARY, hole=SURFACE, bolt=ACCENT):
    inner = emblem(gear, hole, bolt)
    if pad:
        k = 1 - 2 * pad
        inner = f'<g transform="translate({128*pad} {128*pad}) scale({k})">{inner}</g>'
    bg_rect = f'<rect width="128" height="128" fill="{bg}"/>' if bg else ""
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="{size}" height="{size}">'
            f'{bg_rect}{inner}</svg>\n')


def main():
    font = sys.argv[1]
    sc = scale(PRIMARY)
    tokens = {
        "name": {"ar": "مولّدي", "en": "Muwalledi"},
        "tagline": {"ar": "اشتراكات المولّد… قراءة بصورة، فاتورة عادلة، تحصيل بلا دفاتر",
                    "en": "Generator subscriptions: photo-proof readings, fair bills, paperless collection"},
        "color": {
            "primary": PRIMARY, "onPrimary": "#FFFFFF",
            "primaryStrong": PRIMARY, "onPrimaryStrong": "#FFFFFF",
            "accent": ACCENT, "onAccent": INK,
            "ink": INK,
            "surface": SURFACE, "onSurface": INK,
            "surfaceDark": "#0B1220", "onSurfaceDark": "#E5EDFB",
            "muted": "#475569",
            "success": "#15803D", "warning": "#B45309", "danger": "#B91C1C", "info": "#0369A1",
            "ledger": {"bill": "#B91C1C", "payment": "#15803D", "adjustment": "#475569", "reconnectFee": "#B45309"},
            "primaryScale": sc,
        },
        "font": {"ar": "Cairo", "en": "Cairo", "display": "Cairo"},
        "radius": {"sm": 8, "md": 12, "lg": 20},
        "spacing": 4,
    }
    (BRAND / "tokens.json").write_text(json.dumps(tokens, ensure_ascii=False, indent=2) + "\n")

    (BRAND / "logo-mark.svg").write_text(mark_svg())
    (BRAND / "icon-foreground.svg").write_text(mark_svg(432, pad=0.2))
    (BRAND / "icon-full.svg").write_text(mark_svg(1024, bg=SURFACE, pad=0.12))

    ar_path, ar_w = text_path(font, "مولّدي", 76, 0, 0)
    w = 128 + 20 + ar_w + 8
    logo = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.0f} 128" height="128">'
            f'<g transform="translate({ar_w + 20:.1f} 0)">{emblem(PRIMARY, SURFACE, ACCENT)}</g>'
            f'<g transform="translate(4 88)"><path d="{ar_path}" fill="{INK}"/></g></svg>\n')
    (BRAND / "logo.svg").write_text(logo)
    dark = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.0f} 128" height="128">'
            f'<g transform="translate({ar_w + 20:.1f} 0)">{emblem("#E5EDFB", "#0B1220", ACCENT)}</g>'
            f'<g transform="translate(4 88)"><path d="{ar_path}" fill="#FFFFFF"/></g></svg>\n')
    (BRAND / "logo-on-dark.svg").write_text(dark)

    for args in (["-w", "1024", "-h", "1024", "icon-full.svg", "-o", "app-icon-1024.png"],
                 ["-w", "432", "-h", "432", "icon-foreground.svg", "-o", "app-icon-foreground-432.png"],
                 ["-w", "48", "-h", "48", "logo-mark.svg", "-o", "preview-mark-48.png"],
                 ["-h", "128", "logo.svg", "-o", "preview-logo.png"]):
        subprocess.run(["rsvg-convert", *[str(BRAND / a) if a.endswith((".svg", ".png")) else a for a in args]], check=True)

    c = tokens["color"]
    pairs = [("onPrimary on primary", c["onPrimary"], c["primary"]),
             ("primary on surface", c["primary"], c["surface"]),
             ("onSurface (ink) on surface", c["onSurface"], c["surface"]),
             ("onAccent (ink) on accent", c["onAccent"], c["accent"]),
             ("accent on primary (bolt on navy, large/icons)", c["accent"], c["primary"]),
             ("accent on surface (decorative only)", c["accent"], c["surface"]),
             ("muted on surface", c["muted"], c["surface"]),
             ("onSurfaceDark on surfaceDark", c["onSurfaceDark"], c["surfaceDark"]),
             ("accent on surfaceDark", c["accent"], c["surfaceDark"]),
             ("primary-300 on surfaceDark", sc["300"], c["surfaceDark"]),
             ("white on success", "#FFFFFF", c["success"]),
             ("white on warning", "#FFFFFF", c["warning"]),
             ("white on danger", "#FFFFFF", c["danger"]),
             ("white on info", "#FFFFFF", c["info"])]
    lines = ["| Pair | Ratio | AA text (4.5) |", "|---|---|---|"]
    for name, fg, bg in pairs:
        r = contrast(fg, bg)
        lines.append(f"| {name} `{fg}`/`{bg}` | {r:.2f}:1 | {'✔' if r >= 4.5 else ('✔ large (3.0)' if r >= 3 else '✘')} |")
    (BRAND / "contrast.md").write_text("\n".join(lines) + "\n")
    print("\n".join(lines))
    print(json.dumps(sc))


if __name__ == "__main__":
    main()
