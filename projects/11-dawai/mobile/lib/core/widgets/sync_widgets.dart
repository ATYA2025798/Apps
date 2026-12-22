import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../theme/app_theme.dart';

class OfflineBanner extends ConsumerWidget {
  const OfflineBanner({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final online = ref.watch(connectivityProvider).value ?? true;
    if (online) return const SizedBox.shrink();
    final c = context.ui;
    return Material(
      color: c.select,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        child: Row(
          children: [
            Icon(Icons.wifi_off_rounded, color: c.ink, size: 18),
            const SizedBox(width: 8),
            Expanded(
              child: Text(AppLocalizations.of(context).offlineBanner, style: TextStyle(color: c.ink, fontSize: 13)),
            ),
          ],
        ),
      ),
    );
  }
}

/// How many operations still wait to be sent; tap to sync now.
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
        backgroundColor: Colors.white,
        textColor: UiColors.night,
        child: const Icon(Icons.sync_rounded),
      ),
    );
  }
}
