import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/surfaces.dart';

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
    final c = context.mw;
    return Scaffold(
      appBar: AppBar(title: Text(t.syncTitle)),
      bottomNavigationBar: ActionDock(
        children: [
          FilledButton(
            key: const Key('syncNowButton'),
            onPressed: () async {
              final messenger = ScaffoldMessenger.of(context);
              final s = await ref.read(syncNowProvider)();
              messenger.showSnackBar(SnackBar(content: Text(t.syncResult(s.name))));
            },
            child: Text(t.syncNow),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Sheet(
            title: t.pendingSync(pending.length),
            children: [
              Padding(
                padding: const EdgeInsets.all(16),
                child: Text(
                  last == null ? t.neverSynced : t.lastSync(DateFormat('yyyy-MM-dd HH:mm').format(last)),
                  style: TextStyle(color: c.mute),
                ),
              ),
              if (pending.isEmpty && problems.isEmpty) Padding(padding: const EdgeInsets.all(16), child: Text(t.syncProblemsNone)),
              for (final o in pending) Fact(t.kind(o.kind), DateFormat('yyyy-MM-dd HH:mm').format(o.createdAt), ltr: true),
            ],
          ),
          if (problems.isNotEmpty) ...[
            const SizedBox(height: 16),
            Sheet(
              title: t.problems,
              children: [
                for (final o in problems)
                  ListTile(
                    leading: Icon(o.status == 'rejected' ? Icons.block_rounded : Icons.error_outline_rounded, color: c.bad),
                    title: Text(t.kind(o.kind)),
                    subtitle: Text(o.lastError ?? ''),
                    trailing: o.status == 'rejected'
                        ? TextButton(onPressed: () => ref.read(dbProvider).retry(o.clientUuid), child: Text(t.retryItem))
                        : null,
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}
