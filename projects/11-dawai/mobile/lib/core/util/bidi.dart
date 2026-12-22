import 'dart:ui' show TextDirection;

import 'package:intl/intl.dart' show Bidi;

/// One line of facts from mixed sources. Each part is isolated, so "S0043" next to "2 أمبير" keeps its order.
String joinFacts(String separator, Iterable<String?> parts) =>
    parts.whereType<String>().where((p) => p.isNotEmpty).map((p) => '\u2068$p\u2069').join(separator);

/// Text written by the owner keeps its own direction, whatever language the app is in.
TextDirection directionOf(String text) => Bidi.detectRtlDirectionality(text) ? TextDirection.rtl : TextDirection.ltr;

/// A date or number that must read left to right inside Arabic text.
String ltr(String text) => '\u2066$text\u2069';

/// "سيفاليكس 500 mg": the strength is kept left to right, otherwise Arabic text shows it as "mg 500".
String dose(String text) => text.replaceAllMapped(RegExp(r'\d[\w.,/%+]*(?: ?[A-Za-z%/][\w.,/%+]*)+'), (m) => ltr(m[0]!));
