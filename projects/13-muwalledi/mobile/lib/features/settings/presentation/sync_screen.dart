import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';

final _pendingItems = StreamProvider<List<OutboxData>>((ref) => ref.watch(dbProvider).watchPendingItems());
final _problems = StreamProvider<List<OutboxData>>((ref) => ref.watch(dbProvider).watchProblems());

/// «طابور المزامنة»: what is waiting, what the server refused and why.
class SyncScreen extends ConsumerWidget {
  const SyncScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final pending = ref.watch(_pendingItems).value ?? const [];
    final problems = ref.watch(_problems).value ?? const [];
    final last = ref.watch(prefsProvider).lastSyncAt;
    return Scaffold(
      appBar: AppBar(title: Text(t.syncTitle)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(last == null ? t.neverSynced : t.lastSync(DateFormat('yyyy-MM-dd HH:mm').format(last))),
          const SizedBox(height: 12),
          FilledButton.icon(
            key: const Key('syncNowButton'),
            onPressed: () async {
              final messenger = ScaffoldMessenger.of(context);
              final s = await ref.read(syncNowProvider)();
              messenger.showSnackBar(SnackBar(content: Text(t.syncResult(s.name))));
            },
            icon: const Icon(Icons.sync_rounded),
            label: Text(t.syncNow),
          ),
          const SizedBox(height: 16),
          Text(t.pendingSync(pending.length), style: Theme.of(context).textTheme.titleMedium),
          if (pending.isEmpty) Padding(padding: const EdgeInsets.all(12), child: Text(t.queueEmpty)),
          for (final o in pending)
            ListTile(
              dense: true,
              leading: const Icon(Icons.schedule_send_rounded),
              title: Text(t.kind(o.kind)),
              subtitle: Text(DateFormat('yyyy-MM-dd HH:mm').format(o.createdAt)),
            ),
          if (problems.isNotEmpty) ...[
            const Divider(height: 32),
            Text(t.problems, style: Theme.of(context).textTheme.titleMedium?.copyWith(color: AppTokens.danger)),
            for (final o in problems)
              ListTile(
                leading: Icon(o.status == 'rejected' ? Icons.block_rounded : Icons.error_outline_rounded, color: AppTokens.danger),
                title: Text(t.kind(o.kind)),
                subtitle: Text(o.lastError ?? ''),
                trailing: o.status == 'rejected'
                    ? TextButton(onPressed: () => ref.read(dbProvider).retry(o.clientUuid), child: Text(t.retryItem))
                    : null,
              ),
          ],
          if (pending.isEmpty && problems.isEmpty) const EmptyView(icon: Icons.cloud_done_rounded, message: ''),
        ],
      ),
    );
  }
}
