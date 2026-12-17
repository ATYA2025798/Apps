import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../theme/app_tokens.dart';

Color attendanceColor(String? status) => switch (status) {
  'present' => AppTokens.attendancePresent,
  'late' => AppTokens.attendanceLate,
  'absent' => AppTokens.attendanceAbsent,
  'excused' => AppTokens.attendanceExcused,
  _ => AppTokens.muted,
};

Color sessionColor(String status) => switch (status) {
  'open' => AppTokens.success,
  'closed' => AppTokens.primary,
  'cancelled' => AppTokens.danger,
  _ => AppTokens.muted,
};

Color installmentColor(String state) => switch (state) {
  'paid' => AppTokens.success,
  'due_soon' => AppTokens.warning,
  'overdue' => AppTokens.danger,
  _ => AppTokens.muted,
};

/// Fallback label for an attendance method code when the server sent no `method_label`.
String attendanceMethodLabel(AppLocalizations t, String method) => switch (method) {
  'qr' => t.methodQr,
  'manual' => t.methodManual,
  'system' => t.methodSystem,
  _ => method,
};
