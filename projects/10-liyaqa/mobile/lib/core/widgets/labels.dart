import 'package:intl/intl.dart' show DateFormat, NumberFormat;
import 'package:material_ui/material_ui.dart';

import '../../features/reception/data/access_rules.dart';
import '../l10n/app_localizations.dart';
import '../theme/app_theme.dart';
import '../util/bidi.dart';

export '../util/bidi.dart';

/// Localised labels and colours for API enums.
String subStatusLabel(AppLocalizations t, String? s) => switch (s) {
  'active' => t.statusActive,
  'frozen' => t.statusFrozen,
  'expired' => t.statusExpired,
  'cancelled' => t.statusCancelled,
  _ => '',
};

Color subStatusColor(BuildContext context, String? s) => switch (s) {
  'active' => context.ui.good,
  'frozen' => Theme.of(context).brightness == Brightness.dark ? const Color(0xFF8FB3CF) : const Color(0xFF33658A),
  'expired' => context.ui.warn,
  _ => context.ui.mute,
};

Color bookingStatusColor(BuildContext context, String? s) => switch (s) {
  'attended' || 'booked' => context.ui.good,
  'no_show' => context.ui.bad,
  _ => context.ui.mute,
};
String bookingStatusLabel(AppLocalizations t, String? s) => switch (s) {
  'booked' => t.bookingStatusBooked,
  'cancelled' => t.bookingStatusCancelled,
  'attended' => t.bookingStatusAttended,
  'no_show' => t.bookingStatusNoShow,
  _ => '',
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

/// Minor units as "20 ₪": no empty decimals (JOD has 3).
String money(int minor, String currency) {
  final d = currency == 'JOD' ? 1000 : 100;
  final n = NumberFormat.decimalPatternDigits(locale: 'en', decimalDigits: minor % d == 0 ? 0 : (d == 1000 ? 3 : 2)).format(minor / d);
  return ltr(
    '$n ${switch (currency) {
      'ILS' => '₪',
      'USD' => r'$',
      _ => currency,
    }}',
  );
}

/// "السبت 20/12" for a date like 2026-12-20.
String dayTitle(BuildContext context, String ymd) {
  final d = DateTime.parse(ymd);
  return '${DateFormat.EEEE(Localizations.localeOf(context).languageCode).format(d)} ${ltr('${d.day}/${d.month}')}';
}
