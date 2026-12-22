import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../theme/app_theme.dart';

/// Amber is attendance and nothing else; a late student did attend.
Color attendanceColor(BuildContext context, String? status) => switch (status) {
  'present' || 'late' => UiColors.here,
  'absent' => context.ui.bad,
  _ => context.ui.edge,
};

Color sessionColor(BuildContext context, String status) => switch (status) {
  'open' => context.ui.good,
  'cancelled' => context.ui.bad,
  _ => context.ui.edge,
};

Color installmentColor(BuildContext context, String state) => switch (state) {
  'paid' => context.ui.good,
  'due_soon' => context.ui.warn,
  'overdue' => context.ui.bad,
  _ => context.ui.edge,
};

/// Fallback label for an attendance method code when the server sent no `method_label`.
String attendanceMethodLabel(AppLocalizations t, String method) => switch (method) {
  'qr' => t.methodQr,
  'manual' => t.methodManual,
  'system' => t.methodSystem,
  _ => method,
};
