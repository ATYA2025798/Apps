import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';

final _queue = StreamProvider.autoDispose<List<OutboxData>>((ref) => ref.watch(dbProvider).watchQueue());

/// The sync queue: what is waiting to be sent, what the server refused (with its reason) and dispenses
/// accepted with a stock conflict (the owner reviews them on the dashboard).
class SyncScreen extends ConsumerWidget {
  const SyncScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final pending = ref.watch(pendingCountProvider).value ?? 0;
    final last = ref.watch(prefsProvider).lastSyncAt;
    final status = ref.watch(syncStatusProvider);
    final items = ref.watch(_queue).value ?? const [];
    final c = context.ui;
    return Scaffold(
      appBar: AppBar(title: Text(t.syncQueue)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Sheet(
            children: [
              SheetRow(
                title: t.pendingItems,
                facts: status.name == 'idle' && last == null ? null : t.syncResult(status.name),
                trailing: Text(
                  '$pending',
                  key: const Key('pendingCount'),
                  style: UiType.figure.copyWith(fontSize: 26, color: c.ink),
                ),
              ),
              Fact(t.lastSync, last == null ? t.neverSynced : _fmt(last), ltr: last != null),
            ],
          ),
          const SizedBox(height: 16),
          if (items.isEmpty)
            EmptyView(icon: Icons.cloud_done_outlined, message: t.queueEmpty)
          else
            Sheet(
              children: [
                for (final o in items)
                  SheetRow(
                    title: o.kind == 'dispense' ? t.kindDispense : t.kindReceipt,
                    facts: joinFacts('، ', [dose(o.label), ltr(_fmt(o.createdAt))]),
                    below: o.status == 'rejected'
                        ? StateWord(o.lastError ?? t.rejected, c.bad)
                        : (o.conflict
                              ? StateWord(t.conflictNotice, c.bad)
                              : StateWord(o.attempts > 0 ? (o.lastError ?? t.pendingItems) : t.pendingItems, c.edge)),
                    trailing: o.status == 'rejected'
                        ? PopupMenuButton<String>(
                            onSelected: (v) => v == 'retry'
                                ? ref.read(dbProvider).retryRejected(o.clientUuid)
                                : ref.read(dbProvider).discard(o.clientUuid),
                            itemBuilder: (_) => [
                              PopupMenuItem(value: 'retry', child: Text(t.retry)),
                              PopupMenuItem(value: 'discard', child: Text(t.discard)),
                            ],
                          )
                        : null,
                  ),
              ],
            ),
        ],
      ),
      bottomNavigationBar: ActionDock(
        children: [FilledButton(key: const Key('syncNowButton'), onPressed: () => ref.read(syncNowProvider)(), child: Text(t.syncNow))],
      ),
    );
  }

  static String _fmt(DateTime d) {
    final l = d.toLocal();
    String two(int n) => n.toString().padLeft(2, '0');
    return '${l.month}/${l.day} ${two(l.hour)}:${two(l.minute)}';
  }
}
