import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';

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
    return Scaffold(
      appBar: AppBar(title: Text(t.syncQueue)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: const Icon(Icons.cloud_upload_rounded),
                  title: Text(t.pendingItems),
                  trailing: Text('$pending', key: const Key('pendingCount'), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
                ),
                ListTile(
                  leading: const Icon(Icons.schedule_rounded),
                  title: Text(t.lastSync),
                  trailing: Text(last == null ? '—' : _fmt(last), textDirection: TextDirection.ltr),
                ),
                ListTile(leading: const Icon(Icons.info_outline_rounded), title: Text(t.syncResult(status.name))),
              ],
            ),
          ),
          const SizedBox(height: 12),
          FilledButton.icon(key: const Key('syncNowButton'), onPressed: () => ref.read(syncNowProvider)(), icon: const Icon(Icons.sync_rounded), label: Text(t.syncNow)),
          const SizedBox(height: 16),
          if (items.isEmpty) EmptyView(icon: Icons.check_circle_rounded, message: t.queueEmpty),
          for (final o in items)
            Card(
              margin: const EdgeInsets.only(bottom: 8),
              child: ListTile(
                leading: Icon(
                  o.status == 'rejected' ? Icons.block_rounded : (o.conflict ? Icons.report_problem_rounded : Icons.hourglass_bottom_rounded),
                  color: o.status == 'rejected' ? AppTokens.danger : (o.conflict ? AppTokens.warning : AppTokens.muted),
                ),
                title: Text('${o.kind == 'dispense' ? t.kindDispense : t.kindReceipt} · ${o.label}'),
                subtitle: Text(
                  o.status == 'rejected' ? (o.lastError ?? t.rejected) : (o.conflict ? t.conflictNotice : '${_fmt(o.createdAt)}${o.attempts > 0 ? ' · ${o.lastError ?? ''}' : ''}'),
                ),
                trailing: o.status == 'rejected'
                    ? PopupMenuButton<String>(
                        onSelected: (v) => v == 'retry' ? ref.read(dbProvider).retryRejected(o.clientUuid) : ref.read(dbProvider).discard(o.clientUuid),
                        itemBuilder: (_) => [PopupMenuItem(value: 'retry', child: Text(t.retry)), PopupMenuItem(value: 'discard', child: Text(t.discard))],
                      )
                    : null,
              ),
            ),
        ],
      ),
    );
  }

  static String _fmt(DateTime d) {
    final l = d.toLocal();
    String two(int n) => n.toString().padLeft(2, '0');
    return '${l.month}/${l.day} ${two(l.hour)}:${two(l.minute)}';
  }
}
