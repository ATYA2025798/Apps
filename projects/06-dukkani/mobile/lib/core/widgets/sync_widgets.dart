import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../theme/app_theme.dart';
import 'surfaces.dart';

class OfflineBanner extends ConsumerWidget {
  const OfflineBanner({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final online = ref.watch(connectivityProvider).value ?? true;
    if (online) return const SizedBox.shrink();
    final c = context.ui;
    return ColoredBox(
      color: c.card,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
        child: Notice(AppLocalizations.of(context).offlineBanner, icon: Icons.wifi_off_rounded, color: c.warn),
      ),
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
      key: const Key('syncBadge'),
      tooltip: pending > 0 ? t.pendingSync(pending) : t.syncNow,
      onPressed: () async {
        final messenger = ScaffoldMessenger.of(context);
        final s = await ref.read(syncNowProvider)();
        messenger.showSnackBar(SnackBar(content: Text(t.syncResult(s.name))));
      },
      icon: Badge(
        isLabelVisible: pending > 0,
        label: Text('$pending'),
        backgroundColor: const Color(0xFFC9480C),
        textColor: Colors.white,
        child: const Icon(Icons.sync_rounded),
      ),
    );
  }
}
