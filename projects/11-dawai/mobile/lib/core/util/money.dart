/// Money in integer agorot (1 ₪ = 100) — same rules as the server.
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

/// "2027-03-01" (local calendar date, no time).
String ymd(DateTime d) => '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

DateTime today() {
  final n = DateTime.now();
  return DateTime(n.year, n.month, n.day);
}

/// Whole days from [from] (default today) to [date]; negative when already past.
int daysUntil(DateTime date, {DateTime? from}) {
  final a = from ?? today();
  return DateTime(date.year, date.month, date.day).difference(DateTime(a.year, a.month, a.day)).inDays;
}
