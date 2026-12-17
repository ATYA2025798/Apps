import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/driver_order.dart';
import 'order_actions.dart';

/// Order details: the descriptive address in big type, call buttons, maps button when there is a pin,
/// and one big button for the next step (spec §6 "تغيير الحالة بخطوات").
class OrderDetailScreen extends ConsumerStatefulWidget {
  const OrderDetailScreen({super.key, required this.orderId});

  final int orderId;

  @override
  ConsumerState<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends ConsumerState<OrderDetailScreen> {
  @override
  void initState() {
    super.initState();
    // Refresh details (history) in the background; offline the cached copy is shown.
    unawaited(ref.read(ordersRepositoryProvider).fetch(widget.orderId).then<void>((_) {}, onError: (_) {}));
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(orderProvider(widget.orderId));
    return Scaffold(
      appBar: AppBar(title: Text(value.value?.number ?? ''), actions: const [SyncBadge()]),
      body: value.when(
        loading: () => const LoadingList(count: 2),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(orderProvider(widget.orderId))),
        data: (o) => o == null ? EmptyView(icon: Icons.inventory_2_rounded, message: t.noOrders) : _Body(order: o),
      ),
    );
  }
}

class _Body extends ConsumerWidget {
  const _Body({required this.order});

  final DriverOrder order;

  Future<void> _open(String url) async {
    await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final next = order.status.nextStep;
    return Column(
      children: [
        const OfflineBanner(),
        Expanded(
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Wrap(
                spacing: 8,
                runSpacing: 4,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  StatusChip(order.status, pending: order.pending),
                  if (order.pending) Text(t.waitingSync),
                ],
              ),
              const SizedBox(height: 12),
              // ---- deliver to: the description is the main information ----
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(t.deliverTo, style: const TextStyle(color: AppTokens.muted)),
                      Text(order.zone, style: theme.textTheme.titleLarge),
                      const SizedBox(height: 4),
                      Text(
                        order.addressDescription,
                        key: const Key('addressDescription'),
                        style: theme.textTheme.headlineSmall?.copyWith(height: 1.4),
                      ),
                      const SizedBox(height: 12),
                      Text('${t.customer}: ${order.customerName}', style: theme.textTheme.titleMedium),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: [
                          if (order.customerPhone != null)
                            FilledButton.icon(
                              key: const Key('callCustomer'),
                              onPressed: () => _open('tel:${order.customerPhone}'),
                              icon: const Icon(Icons.call_rounded),
                              label: Text(t.callCustomer),
                            ),
                          if (order.hasPin && order.mapsUrl != null)
                            OutlinedButton.icon(
                              key: const Key('openMaps'),
                              onPressed: () => _open(order.mapsUrl!),
                              icon: const Icon(Icons.map_rounded),
                              label: Text(t.openMaps),
                            )
                          else
                            Padding(
                              padding: const EdgeInsets.symmetric(vertical: 8),
                              child: Text(t.noPin, style: const TextStyle(color: AppTokens.muted)),
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 12),
              // ---- money ----
              Card(
                child: ListTile(
                  leading: const Icon(Icons.payments_rounded, size: 32),
                  title: Text(t.toCollect),
                  subtitle: order.feePayer == 'customer' && order.amountToCollect > 0
                      ? Text(t.feeIncluded(money(order.deliveryFee)))
                      : null,
                  trailing: Text(
                    order.amountToCollect > 0 ? money(order.amountToCollect) : t.prepaid,
                    key: const Key('amountToCollect'),
                    textDirection: TextDirection.ltr,
                    style: theme.textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w900),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              // ---- pick up from ----
              Card(
                child: ListTile(
                  leading: const Icon(Icons.storefront_rounded),
                  title: Text('${t.pickupFrom}: ${order.merchantName}'),
                  subtitle: Text(order.pickupAddress ?? ''),
                  trailing: order.merchantPhone == null
                      ? null
                      : IconButton(
                          tooltip: t.callMerchant,
                          onPressed: () => _open('tel:${order.merchantPhone}'),
                          icon: const Icon(Icons.call_rounded),
                        ),
                ),
              ),
              if ((order.notes ?? '').isNotEmpty || order.attempts > 0) ...[
                const SizedBox(height: 12),
                Card(
                  color: AppTokens.primary100,
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if ((order.notes ?? '').isNotEmpty)
                          Text('${t.notes}: ${order.notes}', style: const TextStyle(color: AppTokens.onSurface)),
                        if (order.attempts > 0)
                          Text(
                            '${t.previousAttempts(order.attempts)}${order.failureReasonLabel == null ? '' : ' — ${order.failureReasonLabel}'}',
                            style: const TextStyle(color: AppTokens.danger, fontWeight: FontWeight.w700),
                          ),
                      ],
                    ),
                  ),
                ),
              ],
              if (order.events.isNotEmpty) ...[
                const SizedBox(height: 16),
                Text(t.timeline, style: theme.textTheme.titleMedium),
                for (final e in order.events)
                  ListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    leading: Icon(
                      statusIcon(OrderStatus.from(e['status'] as String)),
                      color: statusColor(OrderStatus.from(e['status'] as String)),
                    ),
                    title: Text(statusLabel(t, OrderStatus.from(e['status'] as String))),
                    subtitle: e['reason_label'] == null && e['note'] == null
                        ? null
                        : Text([e['reason_label'], e['note']].whereType<String>().join(' — ')),
                    trailing: Text(_hm(e['happened_at'] as String?), textDirection: TextDirection.ltr),
                  ),
              ],
            ],
          ),
        ),
        // ---- the next step, reachable with one thumb ----
        if (order.status.isActive)
          SafeArea(
            top: false,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
              child: Row(
                children: [
                  Expanded(
                    flex: 3,
                    child: FilledButton.icon(
                      key: const Key('nextStep'),
                      onPressed: () {
                        if (next == OrderStatus.delivered) {
                          context.go('/orders/${order.id}/deliver');
                        } else if (next != null) {
                          performStep(context, ref, order, next);
                        }
                      },
                      icon: Icon(next == null ? Icons.check_rounded : statusIcon(next)),
                      label: Text(switch (next) {
                        OrderStatus.pickedUp => t.actionPickUp,
                        OrderStatus.onTheWay => t.actionStart,
                        _ => t.actionDeliver,
                      }),
                    ),
                  ),
                  if (order.status.canFail && order.status != OrderStatus.assigned) ...[
                    const SizedBox(width: 8),
                    Expanded(
                      flex: 2,
                      child: OutlinedButton(
                        key: const Key('failButton'),
                        onPressed: () => showFailSheet(context, ref, order),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppTokens.danger,
                          side: const BorderSide(color: AppTokens.danger),
                        ),
                        child: Text(t.actionFail, textAlign: TextAlign.center),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
      ],
    );
  }

  static String _hm(String? iso) {
    final d = DateTime.tryParse(iso ?? '')?.toLocal();
    return d == null ? '' : '${d.hour.toString().padLeft(2, '0')}:${d.minute.toString().padLeft(2, '0')}';
  }
}
