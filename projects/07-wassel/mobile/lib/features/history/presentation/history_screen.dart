import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../core/widgets/surfaces.dart';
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
    final c = context.ui;
    TextStyle tab(FontWeight w) => TextStyle(fontFamily: Theme.of(context).textTheme.bodyMedium?.fontFamily, fontSize: 15, fontWeight: w);
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: Text(t.tabHistory),
          bottom: TabBar(
            labelColor: c.ink,
            unselectedLabelColor: c.mute,
            labelStyle: tab(FontWeight.w600),
            unselectedLabelStyle: tab(FontWeight.w500),
            indicatorColor: c.ink,
            indicatorSize: TabBarIndicatorSize.tab,
            dividerColor: Colors.transparent,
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
            _AsyncList<DriverOrder>(provider: (ref) => ref.watch(ordersHistoryProvider), itemBuilder: (o) => _Finished(o)),
          ],
        ),
      ),
    );
  }
}

class _Finished extends StatelessWidget {
  const _Finished(this.order);

  final DriverOrder order;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(
                child: Text(order.zone, style: UiType.row.copyWith(color: c.ink)),
              ),
              Plate(order.number),
            ],
          ),
          const SizedBox(height: 6),
          Row(
            children: [
              StatusChip(order.status),
              const SizedBox(width: 8),
              Expanded(
                child: Text(order.failureReasonLabel ?? order.merchantName, style: UiType.label.copyWith(color: c.mute)),
              ),
              if (order.collectedAmount != null) Amount(order.collectedAmount!),
            ],
          ),
        ],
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
              padding: const EdgeInsets.all(16),
              children: [
                Sheet(children: [for (final i in items) itemBuilder(i)]),
              ],
            ),
    );
  }
}
