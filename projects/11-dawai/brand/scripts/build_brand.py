#!/usr/bin/env python3
"""Generate Dawai brand assets: tokens.json, logo.svg, logo-mark.svg, app icons, contrast report.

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
             "500": 0.61, "600": 0.54, "700": L0, "800": 0.42, "900": 0.35}
    out = {}
    for k, L in steps.items():
        chroma = C0 * (0.35 if L > 0.9 else 0.7 if L > 0.8 else 1.0)
        out[k] = base.upper() if k == "700" else rgb_to_hex(oklch_to_rgb(L, chroma, H))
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


def pin_capsule(p, a, n, s):
    """A location pin whose head holds a two-tone capsule (medicine + place)."""
    parts = ['<g stroke-linejoin="round" stroke-linecap="round">']
    parts.append(f'<path d="M64 120 C52 102 22 82 22 52 A42 42 0 1 1 106 52 C106 82 76 102 64 120 Z" fill="{p}"/>')
    parts.append('<g transform="translate(64 52) rotate(-45)">')
    parts.append(f'<path d="M0 -13 H-15 A13 13 0 0 0 -15 13 H0 Z" fill="{s}" stroke="{n}" stroke-width="4"/>')
    parts.append(f'<path d="M0 -13 H15 A13 13 0 0 1 15 13 H0 Z" fill="{a}" stroke="{n}" stroke-width="4"/>')
    parts.append('</g></g>')
    return "".join(parts)


PRIMARY = "#0F766E"
ACCENT = "#F59E0B"
INK = "#0F172A"
SURFACE = "#F0FDFA"


def mark_svg(size=128, bg=None, pad=0.0):
    inner = pin_capsule(PRIMARY, ACCENT, INK, "#FFFFFF")
    if pad:
        k = 1 - 2 * pad
        inner = f'<g transform="translate({128*pad} {128*pad}) scale({k})">{inner}</g>'
    bg_rect = f'<rect width="128" height="128" fill="{bg}"/>' if bg else ""
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="{size}" height="{size}">'
            f'{bg_rect}{inner}</svg>\n')


def scale_for(base):
    """50-900 scale where 500 is the brand orange and 700+ are text-safe on white."""
    L0, C0, H = rgb_to_oklch(hex_to_rgb(base))
    steps = {"50": 0.97, "100": 0.94, "200": 0.88, "300": 0.80, "400": 0.72,
             "500": L0, "600": 0.59, "700": 0.53, "800": 0.46, "900": 0.39}
    out = {}
    for k, L in steps.items():
        # light steps desaturate (pastels); dark steps lose chroma so the hue stays orange
        # instead of clipping toward red (keeps primaryStrong distinct from danger).
        chroma = C0 * {"50": 0.15, "100": 0.3, "200": 0.5, "300": 0.7, "400": 0.85,
                       "600": 0.88, "700": 0.78, "800": 0.66, "900": 0.55}.get(k, 1.0)
        out[k] = base.upper() if k == "500" else rgb_to_hex(oklch_to_rgb(L, chroma, H))
    return out


def main():
    font = sys.argv[1]
    sc = scale(PRIMARY)
    tokens = {
        "name": {"ar": "دوائي", "en": "Dawai"},
        "tagline": {"ar": "دواؤك أقرب مما تظن", "en": "Your medicine is closer than you think"},
        "color": {
            "primary": PRIMARY, "onPrimary": "#FFFFFF",
            "primaryStrong": sc["800"], "onPrimaryStrong": "#FFFFFF",
            "accent": ACCENT, "onAccent": INK,
            "ink": INK,
            "surface": SURFACE, "onSurface": INK,
            "surfaceDark": "#0B1514", "onSurfaceDark": "#E6F4F1",
            "muted": "#475569",
            "success": "#15803D", "warning": "#B45309", "danger": "#B91C1C", "info": "#1D4ED8",
            "availability": {"available": "#15803D", "limited": "#B45309", "none": "#64748B"},
            "expiry": {"expired": "#B91C1C", "d30": "#C2410C", "d90": "#B45309", "ok": "#15803D"},
            "primaryScale": sc,
        },
        "font": {"ar": "IBM Plex Sans Arabic", "en": "IBM Plex Sans Arabic", "display": "IBM Plex Sans Arabic"},
        "radius": {"sm": 8, "md": 12, "lg": 20},
        "spacing": 4,
    }
    (BRAND / "tokens.json").write_text(json.dumps(tokens, ensure_ascii=False, indent=2) + "\n")

    (BRAND / "logo-mark.svg").write_text(mark_svg())
    (BRAND / "icon-foreground.svg").write_text(mark_svg(432, pad=0.2))
    (BRAND / "icon-full.svg").write_text(mark_svg(1024, bg=SURFACE, pad=0.12))

    ar_path, ar_w = text_path(font, "دوائي", 80, 0, 0)
    w = 128 + 24 + ar_w + 8
    logo = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.0f} 128" height="128">'
            f'<g transform="translate({ar_w + 24:.1f} 0)">{pin_capsule(PRIMARY, ACCENT, INK, "#FFFFFF")}</g>'
            f'<g transform="translate(4 92)"><path d="{ar_path}" fill="{INK}"/></g></svg>\n')
    (BRAND / "logo.svg").write_text(logo)
    dark = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.0f} 128" height="128">'
            f'<g transform="translate({ar_w + 24:.1f} 0)">{pin_capsule("#14B8A6", ACCENT, "#0B1514", "#FFFFFF")}</g>'
            f'<g transform="translate(4 92)"><path d="{ar_path}" fill="#FFFFFF"/></g></svg>\n')
    (BRAND / "logo-on-dark.svg").write_text(dark)

    for args in (["-w", "1024", "-h", "1024", "icon-full.svg", "-o", "app-icon-1024.png"],
                 ["-w", "432", "-h", "432", "icon-foreground.svg", "-o", "app-icon-foreground-432.png"],
                 ["-w", "48", "-h", "48", "logo-mark.svg", "-o", "preview-mark-48.png"],
                 ["-h", "128", "logo.svg", "-o", "preview-logo.png"]):
        subprocess.run(["rsvg-convert", *[str(BRAND / a) if a.endswith((".svg", ".png")) else a for a in args]], check=True)

    c = tokens["color"]
    pairs = [("onPrimary on primary (large text / icons only)", c["onPrimary"], c["primary"]),
             ("onPrimaryStrong on primaryStrong (buttons)", c["onPrimaryStrong"], c["primaryStrong"]),
             ("primaryStrong on surface", c["primaryStrong"], c["surface"]),
             ("onSurface on surface", c["onSurface"], c["surface"]),
             ("onAccent on accent", c["onAccent"], c["accent"]),
             ("ink on surface", c["ink"], c["surface"]),
             ("muted on surface", c["muted"], c["surface"]),
             ("onSurfaceDark on surfaceDark", c["onSurfaceDark"], c["surfaceDark"]),
             ("primary on surfaceDark", c["primary"], c["surfaceDark"]),
             ("white on success", "#FFFFFF", c["success"]),
             ("white on warning", "#FFFFFF", c["warning"]),
             ("white on danger", "#FFFFFF", c["danger"]),
             ("white on info", "#FFFFFF", c["info"]),
             ("primary on surface", c["primary"], c["surface"])]
    lines = ["| Pair | Ratio | AA text (4.5) |", "|---|---|---|"]
    for name, fg, bg in pairs:
        r = contrast(fg, bg)
        lines.append(f"| {name} `{fg}`/`{bg}` | {r:.2f}:1 | {'✔' if r >= 4.5 else ('✔ large (3.0)' if r >= 3 else '✘')} |")
    (BRAND / "contrast.md").write_text("\n".join(lines) + "\n")
    print("\n".join(lines))
    print(json.dumps(sc))


if __name__ == "__main__":
    main()
