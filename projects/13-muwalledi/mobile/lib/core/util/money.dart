/// Money in integer minor units (1 ₪ = 100 agorot) — same rules as the server.
abstract final class Money {
  /// "12.50 ₪" (Western digits, as the brand guide says for money).
  static String format(int minor, {String symbol = '₪'}) {
    final neg = minor < 0;
    final v = minor.abs();
    final s = '${v ~/ 100}.${(v % 100).toString().padLeft(2, '0')}';
    final grouped = s.replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d)\.)'), (_) => ',');
    return '${neg ? '-' : ''}$grouped $symbol';
  }

  /// Parses "12", "12.5", "12.50" (also Arabic-Indic digits and the Arabic decimal comma) to minor units; null if invalid.
  static int? parse(String input) {
    final s = normalizeDigits(input).replaceAll('٫', '.').replaceAll(',', '.');
    final m = RegExp(r'^(\d+)(?:\.(\d{0,2}))?$').firstMatch(s);
    if (m == null) return null;
    final frac = (m.group(2) ?? '').padRight(2, '0');
    return int.parse(m.group(1)!) * 100 + int.parse(frac);
  }
}

/// Converts Arabic-Indic / Persian digits to ASCII and trims spaces.
String normalizeDigits(String v) {
  const ar = '٠١٢٣٤٥٦٧٨٩';
  const fa = '۰۱۲۳۴۵۶۷۸۹';
  final b = StringBuffer();
  for (final ch in v.trim().split('')) {
    final i = ar.indexOf(ch);
    final j = fa.indexOf(ch);
    b.write(i >= 0 ? '$i' : (j >= 0 ? '$j' : ch));
  }
  return b.toString().replaceAll(' ', '');
}
