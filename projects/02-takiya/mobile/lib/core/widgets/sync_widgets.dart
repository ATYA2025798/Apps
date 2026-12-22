import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../theme/app_theme.dart';
import '../theme/app_tokens.dart';

class OfflineBanner extends ConsumerWidget {
  const OfflineBanner({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final online = ref.watch(connectivityProvider).value ?? true;
    if (online) return const SizedBox.shrink();
    return Material(
      color: AppTokens.warning,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        child: Row(
          children: [
            const Icon(Icons.wifi_off_rounded, color: Colors.white, size: 18),
            const SizedBox(width: 8),
            Expanded(
              child: Text(AppLocalizations.of(context).offlineBanner, style: const TextStyle(color: Colors.white, fontSize: 13)),
            ),
          ],
        ),
      ),
    );
  }
}

/// App-bar action: pending count badge; tap to sync now.
class SyncBadge extends ConsumerWidget {
  const SyncBadge({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final pending = ref.watch(pendingCountProvider).value ?? 0;
    return IconButton(
      tooltip: pending > 0 ? t.pendingSync(pending) : t.syncNow,
      onPressed: () async {
        await ref.read(syncNowProvider)();
      },
      icon: Badge(
        isLabelVisible: pending > 0,
        label: Text('$pending'),
        backgroundColor: UiColors.hot,
        textColor: UiColors.night,
        child: const Icon(Icons.sync_rounded),
      ),
    );
  }
}
