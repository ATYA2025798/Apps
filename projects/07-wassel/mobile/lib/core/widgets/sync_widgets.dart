import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../theme/app_theme.dart';
import 'surfaces.dart';

/// Shown only without a connection: what happens to the changes made meanwhile.
class OfflineBanner extends ConsumerWidget {
  const OfflineBanner({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final online = ref.watch(connectivityProvider).value ?? true;
    if (online) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
      child: Notice(AppLocalizations.of(context).offlineBanner, icon: Icons.wifi_off_rounded, color: context.ui.warn),
    );
  }
}

/// App-bar action: pending outbox count; tap to sync now.
class SyncBadge extends ConsumerWidget {
  const SyncBadge({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final pending = ref.watch(pendingCountProvider).value ?? 0;
    return IconButton(
      tooltip: pending > 0 ? t.pendingSync(pending) : t.syncNow,
      onPressed: () => ref.read(syncNowProvider)(),
      icon: Badge(
        isLabelVisible: pending > 0,
        label: Text('$pending'),
        backgroundColor: const Color(0xFFB3261E),
        textColor: Colors.white,
        child: const Icon(Icons.sync_rounded),
      ),
    );
  }
}
