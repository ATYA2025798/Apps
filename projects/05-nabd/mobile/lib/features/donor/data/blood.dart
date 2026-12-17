/// Client-side mirror of the server's red-cell compatibility table (spec §3) — used only for display
/// ("your blood can go to …"). Matching itself always happens on the server.
const bloodTypes = ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'];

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
