import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/kitchen_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/today.dart';
import 'session.dart';

final todayProvider = Provider<Today?>((ref) {
  ref.watch(todayVersionProvider);
  ref.watch(pointProvider);
  return ref.read(distributorRepositoryProvider).today;
});

final localClaimsProvider = StreamProvider.family<List<Claim>, int>((ref, batchId) => ref.watch(dbProvider).watchLocalClaims(batchId));

final householdsCountProvider = StreamProvider<int>((ref) => ref.watch(dbProvider).watchHouseholdsCount());

/// Meals handed out at my point (the server's count plus what this phone has not sent yet) against its share.
final pointFiguresProvider = Provider<({int distributed, int allocation})>((ref) {
  final today = ref.watch(todayProvider);
  final batch = today?.batch;
  final local = batch == null ? const <Claim>[] : (ref.watch(localClaimsProvider(batch.id)).value ?? const <Claim>[]);
  final pending = local.where((c) => c.syncStatus == 'pending').fold<int>(0, (a, c) => a + c.portions);
  return (distributed: (today?.distributed ?? 0) + pending, allocation: today?.allocation ?? 0);
});

class DistributorHomeScreen extends ConsumerWidget {
  const DistributorHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    ref.watch(autoSyncProvider);
    final t = AppLocalizations.of(context);
    final today = ref.watch(todayProvider);
    final batch = today?.batch;
    final session = ref.watch(sessionProvider);
    final hhCount = ref.watch(householdsCountProvider).value ?? 0;
    final (:distributed, :allocation) = ref.watch(pointFiguresProvider);
    final waiting = (allocation - distributed).clamp(0, 1 << 31);
    final over = distributed - allocation;

    if (batch == null) {
      return Scaffold(
        appBar: AppBar(title: Text(today?.pointName ?? t.home), actions: const [SyncBadge()]),
        body: Column(
          children: [
            const OfflineBanner(),
            Expanded(
              child: RefreshIndicator(
                onRefresh: () => ref.read(syncNowProvider)(),
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    if (hhCount == 0) Notice(t.noHouseholds, icon: Icons.download_rounded, color: context.ui.warn),
                    SizedBox(
                      height: 320,
                      child: EmptyView(icon: Icons.no_meals_rounded, message: '${t.noBatch}\n${t.noBatchHint}'),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      );
    }

    return Scaffold(
      body: Column(
        children: [
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.read(syncNowProvider)(),
              child: ListView(
                padding: EdgeInsets.zero,
                children: [
                  Stage(
                    title: today?.pointName ?? t.home,
                    note: joinFacts('، ', [batch.dish, ltr(batch.date)]),
                    actions: const [SyncBadge()],
                    scene: KitchenScene(portions: allocation, waiting: waiting),
                    sceneHeight: 236,
                    footer: StageFigures([
                      StageFigure('$waiting', t.remaining, color: UiColors.hot),
                      StageFigure('$distributed', t.distributed),
                      StageFigure('$allocation', t.allocation),
                    ]),
                  ),
                  const OfflineBanner(),
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        // Yesterday's batch still open: every family of the queue would be refused as "already received".
                        if (batch.date.compareTo(DateFormat('yyyy-MM-dd', 'en').format(DateTime.now())) < 0) ...[
                          Notice(t.oldBatch(ltr(batch.date)), icon: Icons.event_busy_rounded, color: context.ui.warn),
                          const SizedBox(height: 12),
                        ],
                        if (over > 0) ...[
                          Notice(t.overAllocation(over), icon: Icons.warning_amber_rounded, color: context.ui.warn),
                          const SizedBox(height: 12),
                        ],
                        if (hhCount == 0) ...[
                          Notice(t.noHouseholds, icon: Icons.download_rounded, color: context.ui.warn),
                          const SizedBox(height: 12),
                        ],
                        Sheet(
                          children: [
                            GestureDetector(
                              onLongPress: () => ref.read(sessionProvider.notifier).reset(),
                              child: SheetRow(
                                title: t.sessionCount,
                                facts: t.sessionPortions(session.portions),
                                trailing: Text(
                                  '${session.claims}',
                                  key: const Key('sessionCount'),
                                  style: UiType.figure.copyWith(fontSize: 26, color: context.ui.ink),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          // Used hundreds of times in an hour, standing up, one-handed: always in the same place under the thumb.
          ActionDock(
            children: [
              SizedBox(
                height: 72,
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Expanded(
                      child: FilledButton.icon(
                        key: const Key('scanButton'),
                        onPressed: () => context.go('/distributor/scan'),
                        icon: const Icon(Icons.qr_code_scanner_rounded, size: 30),
                        label: Text(t.scan, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700)),
                      ),
                    ),
                    const SizedBox(width: 12),
                    // Lost card or broken camera: one tap away, never the first choice.
                    SizedBox(
                      width: 104,
                      child: OutlinedButton(
                        key: const Key('searchButton'),
                        style: OutlinedButton.styleFrom(padding: EdgeInsets.zero),
                        onPressed: () => context.go('/distributor/search'),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(Icons.search_rounded, size: 24),
                            Text(t.manualSearch, style: const TextStyle(fontSize: 14, height: 1.4)),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
