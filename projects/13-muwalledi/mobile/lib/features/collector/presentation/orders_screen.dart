import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';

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
                  separatorBuilder: (_, _) => const SizedBox(height: 8),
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
    final color = disconnect ? AppTokens.danger : AppTokens.success;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(disconnect ? Icons.power_off_rounded : Icons.power_rounded, color: color),
                const SizedBox(width: 8),
                Text(
                  t.orderType(order.type),
                  style: TextStyle(color: color, fontWeight: FontWeight.w800),
                ),
                const Spacer(),
                Text(order.accountNo),
              ],
            ),
            const SizedBox(height: 6),
            Text(order.subscriberName, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
            if (order.address != null || order.lineName != null) Text([order.lineName, order.address].whereType<String>().join(' · ')),
            if (order.reason != null) Text(order.reason!, style: const TextStyle(fontStyle: FontStyle.italic)),
            const SizedBox(height: 10),
            if (order.doneLocally)
              Row(children: [const Icon(Icons.schedule_send_rounded, size: 18), const SizedBox(width: 6), Text(t.doneWaitingSync)])
            else
              FilledButton.icon(
                key: Key('done-${order.id}'),
                style: FilledButton.styleFrom(backgroundColor: color),
                onPressed: () => _confirm(context, ref, t),
                icon: const Icon(Icons.check_rounded),
                label: Text(t.markDone),
              ),
          ],
        ),
      ),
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
    }
    notes.dispose();
  }
}
