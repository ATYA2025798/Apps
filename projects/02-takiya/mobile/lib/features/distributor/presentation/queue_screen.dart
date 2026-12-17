import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';

final queueProvider = StreamProvider<List<Claim>>((ref) => ref.watch(dbProvider).watchQueue());

/// Claims waiting to upload, plus those the server answered with conflict / rejected.
class QueueScreen extends ConsumerWidget {
  const QueueScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final queue = ref.watch(queueProvider);
    final lastSync = ref.read(prefsProvider).lastSyncAt;
    return Scaffold(
      appBar: AppBar(title: Text(t.queue), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          ListTile(
            leading: const Icon(Icons.schedule_rounded),
            title: Text(lastSync == null ? t.neverSynced : t.lastSync(DateFormat.Hm().format(lastSync))),
            trailing: FilledButton.icon(
              onPressed: () => ref.read(syncNowProvider)(),
              icon: const Icon(Icons.sync_rounded),
              label: Text(t.syncNow),
            ),
          ),
          const Divider(height: 1),
          Expanded(
            child: queue.when(
              loading: () => const LoadingList(),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(queueProvider)),
              data: (items) => items.isEmpty
                  ? EmptyView(icon: Icons.cloud_done_rounded, message: t.queueEmpty)
                  : ListView.separated(
                      itemCount: items.length,
                      separatorBuilder: (_, _) => const Divider(height: 1),
                      itemBuilder: (_, i) => _QueueTile(items[i]),
                    ),
            ),
          ),
        ],
      ),
    );
  }
}

class _QueueTile extends ConsumerWidget {
  const _QueueTile(this.claim);

  final Claim claim;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final (icon, color, label) = switch (claim.syncStatus) {
      'conflict' => (Icons.warning_amber_rounded, AppTokens.warning, t.statusConflict),
      'rejected' => (Icons.error_outline_rounded, AppTokens.danger, t.statusRejected),
      _ => (Icons.cloud_upload_rounded, AppTokens.info, t.statusPending),
    };
    return FutureBuilder<Household?>(
      future: ref.read(dbProvider).householdById(claim.householdId),
      builder: (context, snap) {
        final h = snap.data;
        final detail = switch (claim.syncStatus) {
          'conflict' when claim.existingClaimedAt != null => t.conflictNote(DateFormat.Hm().format(claim.existingClaimedAt!.toLocal())),
          'rejected' => claim.lastError ?? '',
          _ => claim.lastError ?? '',
        };
        return ListTile(
          leading: Icon(icon, color: color),
          title: Text(h?.headName ?? '#${claim.householdId}'),
          subtitle: Text([label, if (detail.isNotEmpty) detail].join(' · ')),
          trailing: Text(DateFormat.Hm().format(claim.claimedAt.toLocal()), textDirection: TextDirection.ltr),
        );
      },
    );
  }
}
