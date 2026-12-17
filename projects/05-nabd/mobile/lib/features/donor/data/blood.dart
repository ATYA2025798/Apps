/// Client-side mirror of the server's red-cell compatibility table (spec §3) — used only for display
/// ("your blood can go to …"). Matching itself always happens on the server.
const bloodTypes = ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'];

/// Wraps [text] in Unicode LEFT-TO-RIGHT ISOLATE … POP DIRECTIONAL ISOLATE so a blood group keeps its
/// order ("O+", not "+O") inside right-to-left Arabic text.
String ltrIsolate(String text) => '\u2066$text\u2069';

final _bloodTypeInText = RegExp(r'(?<![A-Za-z\u2066])(AB|A|B|O)([+-])(?!\u2069)');

/// Isolates every blood group inside server-written text (e.g. the notification title "مطلوب O+ — حرج"),
/// so the bidi algorithm doesn't move the sign before the letter in RTL.
String isolateBloodTypes(String text) => text.replaceAllMapped(_bloodTypeInText, (m) => ltrIsolate('${m[1]}${m[2]}'));

const _redCells = <String, List<String>>{
  'O-': ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
  'O+': ['O+', 'A+', 'B+', 'AB+'],
  'A-': ['A-', 'A+', 'AB-', 'AB+'],
  'A+': ['A+', 'AB+'],
  'B-': ['B-', 'B+', 'AB-', 'AB+'],
  'B+': ['B+', 'AB+'],
  'AB-': ['AB-', 'AB+'],
  'AB+': ['AB+'],
};

List<String> redCellRecipients(String donor) => _redCells[donor] ?? const [];

bool canGiveRedCells(String donor, String recipient) => redCellRecipients(donor).contains(recipient);

/// Days left until [next] counted in calendar days from [today] (0 when eligible). Mirrors the server.
int daysUntil(DateTime? next, DateTime today) {
  if (next == null) return 0;
  final a = DateTime.utc(today.year, today.month, today.day);
  final b = DateTime.utc(next.year, next.month, next.day);
  final d = b.difference(a).inDays;
  return d < 0 ? 0 : d;
}

/// Progress of the waiting period for the countdown circle: 1.0 = eligible.
double waitingProgress({required int daysLeft, required int total}) {
  if (daysLeft <= 0 || total <= 0) return 1;
  return ((total - daysLeft) / total).clamp(0, 1).toDouble();
}
