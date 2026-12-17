#!/usr/bin/env python3
"""Generate mobile/lib/core/theme/app_tokens.dart from brand/tokens.json.
Usage: python3 brand/scripts/flutter_tokens.py brand/tokens.json mobile/lib/core/theme/app_tokens.dart
"""
import json
import sys

t = json.load(open(sys.argv[1]))
c = t["color"]


def col(h):
    return "Color(0xFF" + h.lstrip("#").upper() + ")"


lines = ["// GENERATED from brand/tokens.json by brand/scripts/flutter_tokens.py — do not edit by hand.",
         "import 'package:flutter/widgets.dart';", "", "abstract final class AppTokens {"]
for k in ["primary", "onPrimary", "accent", "onAccent", "surface", "onSurface", "surfaceDark", "onSurfaceDark", "muted",
          "success", "warning", "danger", "info"]:
    lines.append(f"  static const {k} = {col(c[k])};")
for k, v in c["primaryScale"].items():
    lines.append(f"  static const primary{k} = {col(v)};")
for k, v in c["attendance"].items():
    lines.append(f"  static const attendance{k[0].upper() + k[1:]} = {col(v)};")
for k, v in c["certificate"].items():
    lines.append(f"  static const certificate{k[0].upper() + k[1:]} = {col(v)};")
lines.append("  static const fontFamily = 'IBMPlexSansArabic';")
for k, v in t["radius"].items():
    lines.append(f"  static const double radius{k.upper()} = {v};")
lines.append(f"  static const double spacing = {t['spacing']};")
lines.append("}")
open(sys.argv[2], "w").write("\n".join(lines) + "\n")
