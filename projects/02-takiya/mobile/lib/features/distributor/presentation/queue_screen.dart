import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';

final queueProvider = StreamProvider<List<Claim>>((ref) => ref.watch(dbProvider).watchQueue());

/// Claims waiting to upload, plus those the server answered with conflict / rejected.
class QueueScreen extends ConsumerWidget {
  const QueueScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final queue = ref.watch(queueProvider);
    ref.watch(todayVersionProvider); // the time of the last sync
    final lastSync = ref.read(prefsProvider).lastSyncAt;
    return Scaffold(
      appBar: AppBar(title: Text(t.queue)),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: queue.when(
              loading: () => const LoadingList(),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(queueProvider)),
              data: (items) => items.isEmpty
                  ? EmptyView(icon: Icons.cloud_done_rounded, message: t.queueEmpty)
                  : ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        Sheet(children: [for (final c in items) _QueueTile(c)]),
                      ],
                    ),
            ),
          ),
          ActionDock(
            children: [
              Text(
                lastSync == null ? t.neverSynced : t.lastSync(DateFormat.Hm().format(lastSync)),
                style: TextStyle(fontSize: 14, color: context.ui.mute),
              ),
              FilledButton.icon(
                onPressed: () => ref.read(syncNowProvider)(),
                icon: const Icon(Icons.sync_rounded, size: 20),
                label: Text(t.syncNow),
              ),
            ],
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
    final (color, label) = switch (claim.syncStatus) {
      'conflict' => (context.ui.warn, t.statusConflict),
      'rejected' => (context.ui.bad, t.statusRejected),
      _ => (context.ui.mute, t.statusPending),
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
        return SheetRow(
          title: h?.headName ?? '#${claim.householdId}',
          facts: joinFacts('', [detail]),
          below: claim.syncStatus != 'rejected'
              ? StateWord(label, color)
              : Row(
                  children: [
                    Expanded(child: StateWord(label, color)),
                    TextButton(
                      key: Key('retry-${claim.clientUuid}'),
                      onPressed: () async {
                        await ref.read(dbProvider).retryClaim(claim.clientUuid);
                        unawaited(ref.read(pushNowProvider)());
                      },
                      child: Text(t.retry),
                    ),
                  ],
                ),
          trailing: Text(
            DateFormat.Hm().format(claim.claimedAt.toLocal()),
            textDirection: TextDirection.ltr,
            style: UiType.amount.copyWith(color: context.ui.ink),
          ),
        );
      },
    );
  }
}
