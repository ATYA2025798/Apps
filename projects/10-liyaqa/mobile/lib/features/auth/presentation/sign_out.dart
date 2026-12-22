import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';

/// Signs out. Unsent check-ins are uploaded first; if some are still left, says how many before leaving.
Future<void> signOut(BuildContext context, WidgetRef ref) async {
  final t = AppLocalizations.of(context);
  final auth = ref.read(authProvider.notifier), db = ref.read(dbProvider), push = ref.read(pushNowProvider);
  if (await db.pendingCount() > 0) {
    if (!context.mounted) return;
    final navigator = Navigator.of(context, rootNavigator: true);
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => PopScope(
        canPop: false,
        child: AlertDialog(
          content: Row(
            children: [
              const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2)),
              const SizedBox(width: 16),
              Expanded(child: Text(t.uploadingFirst)),
            ],
          ),
        ),
      ),
    ).ignore();
    try {
      await push().timeout(const Duration(seconds: 10));
    } catch (_) {
      // no connection: the count below says what is left
    }
    navigator.pop();
    final left = await db.pendingCount();
    if (left > 0) {
      if (!context.mounted) return;
      final leave = await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
          content: Text(t.logoutConfirm(left)),
          actions: [
            TextButton(onPressed: () => Navigator.pop(c, true), child: Text(t.logout)),
            FilledButton(key: const Key('stay'), onPressed: () => Navigator.pop(c, false), child: Text(t.stay)),
          ],
        ),
      );
      if (leave != true) return;
    }
  }
  await auth.logout();
}
