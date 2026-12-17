import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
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
    final local = batch == null ? const <Claim>[] : (ref.watch(localClaimsProvider(batch.id)).value ?? const <Claim>[]);
    final pendingPortions = local.where((c) => c.syncStatus == 'pending').fold<int>(0, (a, c) => a + c.portions);
    final distributed = (today?.distributed ?? 0) + pendingPortions;
    final allocation = today?.allocation ?? 0;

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
                  if (hhCount == 0) ...[
                    Card(
                      child: ListTile(
                        leading: const Icon(Icons.download_rounded, color: AppTokens.warning),
                        title: Text(t.noHouseholds),
                      ),
                    ),
                    const SizedBox(height: 12),
                  ],
                  if (batch == null)
                    SizedBox(
                      height: 320,
                      child: EmptyView(icon: Icons.no_meals_rounded, message: '${t.noBatch}\n${t.noBatchHint}'),
                    )
                  else ...[
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                const Icon(Icons.soup_kitchen_rounded, color: AppTokens.primary, size: 32),
                                const SizedBox(width: 8),
                                Expanded(child: Text(batch.dish, style: Theme.of(context).textTheme.headlineSmall)),
                                Text(
                                  batch.date,
                                  textDirection: TextDirection.ltr,
                                  style: const TextStyle(color: AppTokens.muted),
                                ),
                              ],
                            ),
                            const SizedBox(height: 16),
                            Row(
                              children: [
                                _Stat(label: t.allocation, value: allocation),
                                _Stat(label: t.distributed, value: distributed, color: AppTokens.success),
                                _Stat(label: t.remaining, value: (allocation - distributed).clamp(0, 1 << 31), color: AppTokens.accent),
                              ],
                            ),
                            const SizedBox(height: 12),
                            LinearProgressIndicator(
                              value: allocation == 0 ? 0 : (distributed / allocation).clamp(0, 1),
                              minHeight: 8,
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 12),
                    Card(
                      child: ListTile(
                        leading: const Icon(Icons.timer_rounded),
                        title: Text(t.sessionCount),
                        subtitle: Text(t.sessionPortions(session.portions)),
                        trailing: Text(
                          '${session.claims}',
                          key: const Key('sessionCount'),
                          style: Theme.of(context).textTheme.headlineSmall?.copyWith(color: AppTokens.primary),
                        ),
                        onLongPress: () => ref.read(sessionProvider.notifier).reset(),
                      ),
                    ),
                    const SizedBox(height: 24),
                    SizedBox(
                      height: 96,
                      child: FilledButton.icon(
                        key: const Key('scanButton'),
                        onPressed: () => context.go('/distributor/scan'),
                        icon: const Icon(Icons.qr_code_scanner_rounded, size: 40),
                        label: Text(t.scan, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                      ),
                    ),
                    const SizedBox(height: 12),
                    OutlinedButton.icon(
                      key: const Key('searchButton'),
                      onPressed: () => context.go('/distributor/search'),
                      icon: const Icon(Icons.search_rounded),
                      label: Text(t.manualSearch),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.label, required this.value, this.color});

  final String label;
  final int value;
  final Color? color;

  @override
  Widget build(BuildContext context) => Expanded(
    child: Column(
      children: [
        Text(
          '$value',
          style: Theme.of(context).textTheme.headlineSmall?.copyWith(color: color, fontWeight: FontWeight.w800),
        ),
        Text(label, style: const TextStyle(color: AppTokens.muted, fontSize: 13)),
      ],
    ),
  );
}
