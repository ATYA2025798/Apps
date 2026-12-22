import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/sync_widgets.dart';
import 'subscriber_screen.dart';

final ordersProvider = StreamProvider<List<Order>>((ref) => ref.watch(dbProvider).watchOrders());

/// «أوامر القطع والوصل» approved by the owner for my lines; completing works offline.
class OrdersScreen extends ConsumerWidget {
  const OrdersScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final orders = ref.watch(ordersProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.tabOrders), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.read(syncNowProvider)(),
              child: switch (orders) {
                AsyncData(:final value) when value.isEmpty => ListView(
                  children: [
                    const SizedBox(height: 80),
                    EmptyView(icon: Icons.task_alt_rounded, message: t.ordersEmpty),
                  ],
                ),
                AsyncData(:final value) => ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: value.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 12),
                  itemBuilder: (_, i) => _OrderCard(order: value[i]),
                ),
                AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(ordersProvider)),
                _ => const LoadingList(),
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _OrderCard extends ConsumerWidget {
  const _OrderCard({required this.order});

  final Order order;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final disconnect = order.type == 'disconnect';
    final c = context.mw;
    // Today's balance on this phone: the reason was written when the order was made, and he may have paid since.
    final row = ref.watch(subscriberProvider(order.subscriberId)).value;
    return Sheet(
      divided: false,
      children: [
        Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(order.subscriberName, style: MwType.row.copyWith(fontSize: 17, color: c.ink)),
                  ),
                  const SizedBox(width: 12),
                  StateWord(t.orderType(order.type), disconnect ? c.bad : c.good),
                ],
              ),
              Text(
                joinFacts(t.listSeparator, [order.accountNo, order.lineName, order.address]),
                style: MwType.label.copyWith(color: c.mute),
              ),
              if (order.reason != null)
                Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text(order.reason!, textDirection: directionOf(order.reason!)),
                ),
              if (row != null)
                InkWell(
                  key: Key('order-sub-${order.id}'),
                  onTap: () => context.go('/c/route/sub/${order.subscriberId}'),
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(minHeight: 48),
                    child: Row(
                      children: [
                        Text(t.balanceNow, style: TextStyle(color: c.mute)),
                        const SizedBox(width: 8),
                        Expanded(child: BalanceText(row.$2)),
                        Icon(Icons.arrow_forward_ios_rounded, size: 16, color: c.mute),
                      ],
                    ),
                  ),
                ),
              const SizedBox(height: 8),
              if (order.doneLocally)
                StateWord(t.doneWaitingSync, c.warn)
              else
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton(key: Key('done-${order.id}'), onPressed: () => _confirm(context, ref, t), child: Text(t.markDone)),
                ),
            ],
          ),
        ),
      ],
    );
  }

  Future<void> _confirm(BuildContext context, WidgetRef ref, AppLocalizations t) async {
    final notes = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text(t.confirmOrder(t.orderType(order.type), order.subscriberName)),
        content: TextField(
          controller: notes,
          decoration: InputDecoration(labelText: t.notes),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t.cancel)),
          FilledButton(key: const Key('confirmDone'), onPressed: () => Navigator.pop(c, true), child: Text(t.markDone)),
        ],
      ),
    );
    if (ok == true) {
      await ref.read(collectorRepositoryProvider).completeOrder(order, notes: notes.text.trim().isEmpty ? null : notes.text.trim());
      unawaited(ref.read(syncNowProvider)());
    }
    notes.dispose();
  }
}
