/// Money in integer agorot (1 ₪ = 100) and quantities in thousandths ("milli") — same rules as the server.
abstract final class Money {
  /// "12.50 ₪" (Western digits, as the brand guide says for money).
  static String format(int minor, {String symbol = '₪'}) {
    final neg = minor < 0;
    final v = minor.abs();
    final s = '${v ~/ 100}.${(v % 100).toString().padLeft(2, '0')}';
    final grouped = s.replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d)\.)'), (_) => ',');
    return '${neg ? '-' : ''}$grouped $symbol';
  }

  /// Parses "12", "12.5", "12.50" (also Arabic-Indic digits and the Arabic decimal comma) to agorot; null if invalid.
  static int? parse(String input) {
    final s = normalizeDigits(input).replaceAll('٫', '.').replaceAll(',', '.');
    final m = RegExp(r'^(\d+)(?:\.(\d{0,2}))?$').firstMatch(s);
    if (m == null) return null;
    final frac = (m.group(2) ?? '').padRight(2, '0');
    return int.parse(m.group(1)!) * 100 + int.parse(frac);
  }

  /// qty (thousandths) × unit price → line total, rounded half-up (identical to Money::lineTotal on the server).
  static int lineTotal(int qtyMilli, int unitMinor) => (qtyMilli * unitMinor + 500) ~/ 1000;

  /// ILS agorot for an amount in USD cents at [rate] (ILS per 1 USD), half-up.
  static int usdToIls(int cents, double rate) => (cents * rate).round();

  /// USD cents needed to cover [ilsMinor] at [rate], rounded up to the cent.
  static int ilsToUsdCeil(int ilsMinor, double rate) => rate <= 0 ? 0 : (ilsMinor / rate).ceil();
}

abstract final class Qty {
  static int? parse(String input) {
    final s = normalizeDigits(input).replaceAll('٫', '.').replaceAll(',', '.');
    final m = RegExp(r'^(\d+)(?:\.(\d{0,3}))?$').firstMatch(s);
    if (m == null) return null;
    return int.parse(m.group(1)!) * 1000 + int.parse((m.group(2) ?? '').padRight(3, '0'));
  }

  /// 1250 → "1.25", 3000 → "3".
  static String display(int milli) {
    final neg = milli < 0;
    final v = milli.abs();
    final frac = (v % 1000).toString().padLeft(3, '0').replaceFirst(RegExp(r'0+$'), '');
    return '${neg ? '-' : ''}${v ~/ 1000}${frac.isEmpty ? '' : '.$frac'}';
  }

  /// Wire format the API expects: "1.250".
  static String wire(int milli) => '${milli ~/ 1000}.${(milli % 1000).toString().padLeft(3, '0')}';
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
