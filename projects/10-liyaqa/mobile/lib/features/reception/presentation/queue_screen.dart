import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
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
                      final (label, color, icon) = switch (c.syncStatus) {
                        'pending' => (t.syncPending, AppTokens.warning, Icons.schedule_rounded),
                        'error' => (t.syncError, AppTokens.danger, Icons.error_outline_rounded),
                        _ => (t.syncMismatch, AppTokens.info, Icons.compare_arrows_rounded),
                      };
                      final server = c.serverResult == null
                          ? null
                          : t.serverSays(
                              c.serverResult == 'allowed' ? t.allowed : denyReasonLabel(t, DenyReasonApi.fromApi(c.serverReason)),
                            );
                      return ListTile(
                        leading: Icon(icon, color: color),
                        title: Text(c.memberName ?? t.reasonUnknownCard),
                        subtitle: Text([label, ?server, ?c.lastError].join(' · ')),
                        trailing: Text(DateFormat('MM-dd HH:mm').format(c.checkedAt.toLocal()), textDirection: TextDirection.ltr),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}
