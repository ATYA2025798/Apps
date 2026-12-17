import 'package:material_ui/material_ui.dart';

import '../../features/reception/data/access_rules.dart';
import '../l10n/app_localizations.dart';
import '../theme/app_tokens.dart';

/// Localised labels and colours for API enums.
String subStatusLabel(AppLocalizations t, String? s) => switch (s) {
  'active' => t.statusActive,
  'frozen' => t.statusFrozen,
  'expired' => t.statusExpired,
  'cancelled' => t.statusCancelled,
  _ => '—',
};

Color subStatusColor(String? s) => switch (s) {
  'active' => AppTokens.subActive,
  'frozen' => AppTokens.subFrozen,
  'expired' => AppTokens.subExpired,
  _ => AppTokens.subCancelled,
};

String bookingStatusLabel(AppLocalizations t, String? s) => switch (s) {
  'booked' => t.bookingStatusBooked,
  'cancelled' => t.bookingStatusCancelled,
  'attended' => t.bookingStatusAttended,
  'no_show' => t.bookingStatusNoShow,
  _ => '—',
};

String denyReasonLabel(AppLocalizations t, DenyReason? r) => switch (r) {
  DenyReason.unknownCard => t.reasonUnknownCard,
  DenyReason.inactiveMember => t.reasonInactiveMember,
  DenyReason.noSubscription => t.reasonNoSubscription,
  DenyReason.notStarted => t.reasonNotStarted,
  DenyReason.expired => t.reasonExpired,
  DenyReason.frozen => t.reasonFrozen,
  DenyReason.cancelled => t.reasonCancelled,
  DenyReason.wrongSection => t.reasonWrongSection,
  DenyReason.outsideHours => t.reasonOutsideHours,
  null => t.allowed,
};

/// Minor units → "150.00 ILS" (JOD has 3 decimals).
String money(int minor, String currency) {
  final d = currency == 'JOD' ? 1000 : 100;
  return '${(minor / d).toStringAsFixed(currency == 'JOD' ? 3 : 2)} $currency';
}

class StatusChip extends StatelessWidget {
  const StatusChip({super.key, required this.label, required this.color});

  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
    decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(999)),
    child: Text(
      label,
      style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w700),
    ),
  );
}

/// Wraps dates / codes in an LTR isolate so "2026-12-30" is not reordered inside Arabic text.
String ltr(String s) => '\u2066$s\u2069';
