import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_chip.dart';
import '../../custody/presentation/custody_screen.dart';
import '../../orders/data/driver_order.dart';

final settlementsHistoryProvider = FutureProvider.autoDispose<List<Json>>((ref) => ref.read(custodyRepositoryProvider).settlements());
final ordersHistoryProvider = FutureProvider.autoDispose<List<DriverOrder>>((ref) => ref.read(ordersRepositoryProvider).history());

/// Spec §6 "سجل": past settlements and finished orders.
class HistoryScreen extends ConsumerWidget {
  const HistoryScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: Text(t.tabHistory),
          bottom: TabBar(
            labelColor: AppTokens.primary,
            unselectedLabelColor: Colors.white70,
            indicatorColor: AppTokens.primary,
            tabs: [
              Tab(text: t.settlementsTab),
              Tab(text: t.ordersTab),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            _AsyncList<Json>(
              provider: (ref) => ref.watch(settlementsHistoryProvider),
              itemBuilder: (s) => SettlementTile(json: s),
            ),
            _AsyncList<DriverOrder>(
              provider: (ref) => ref.watch(ordersHistoryProvider),
              itemBuilder: (o) => Card(
                margin: const EdgeInsets.only(top: 8),
                child: ListTile(
                  title: Text('${o.number} · ${o.zone}'),
                  // The collected amount lives in the subtitle (which grows the tile); in the trailing slot under the
                  // chip it overflowed the tile height with Cairo's tall line box.
                  subtitle: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(o.failureReasonLabel ?? o.merchantName),
                      if (o.collectedAmount != null) Text(money(o.collectedAmount!), textDirection: TextDirection.ltr),
                    ],
                  ),
                  trailing: StatusChip(o.status),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _AsyncList<T> extends ConsumerWidget {
  const _AsyncList({required this.provider, required this.itemBuilder});

  final AsyncValue<List<T>> Function(WidgetRef ref) provider;
  final Widget Function(T) itemBuilder;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return provider(ref).when(
      loading: () => const LoadingList(),
      error: (e, _) => ErrorView(
        error: e,
        onRetry: () {
          ref.invalidate(settlementsHistoryProvider);
          ref.invalidate(ordersHistoryProvider);
        },
      ),
      data: (items) => items.isEmpty
          ? EmptyView(icon: Icons.history_rounded, message: t.noHistory)
          : ListView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
              children: [for (final i in items) itemBuilder(i)],
            ),
    );
  }
}
