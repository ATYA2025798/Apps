import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/access_rules.dart';
import 'reception_providers.dart';

/// "طابور المزامنة": scans not uploaded yet, refused by the server, or where the server decided differently
/// (e.g. the member renewed/froze after this device's last pull).
class QueueScreen extends ConsumerWidget {
  const QueueScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final items = ref.watch(queueProvider).value;
    return Scaffold(
      appBar: AppBar(title: Text(t.queue), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: items == null
                ? const LoadingList()
                : items.isEmpty
                ? EmptyView(icon: Icons.cloud_done_rounded, message: t.queueEmpty)
                : ListView.separated(
                    itemCount: items.length,
                    separatorBuilder: (_, _) => const Divider(height: 1),
                    itemBuilder: (_, i) {
                      final c = items[i];
                      final (label, color) = switch (c.syncStatus) {
                        'pending' => (t.syncPending, context.ui.warn),
                        'error' => (t.syncError, context.ui.bad),
                        final s when s.startsWith('held:') => (t.syncHeld, context.ui.warn),
                        _ => (t.syncMismatch, context.ui.ink),
                      };
                      final server = c.serverResult == null
                          ? null
                          : t.serverSays(
                              c.serverResult == 'allowed' ? t.allowed : denyReasonLabel(t, DenyReasonApi.fromApi(c.serverReason)),
                            );
                      return SheetRow(
                        title: c.memberName ?? t.reasonUnknownCard,
                        facts: joinFacts('، ', [server, c.lastError]),
                        below: StateWord(label, color),
                        trailing: Text(
                          DateFormat('d/M HH:mm', 'en').format(c.checkedAt.toLocal()),
                          textDirection: TextDirection.ltr,
                          style: UiType.label.copyWith(color: context.ui.mute),
                        ),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}
