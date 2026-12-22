import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/road_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/driver_order.dart';
import 'order_actions.dart';

/// Order details: the road with the vehicle at this order's stage, the descriptive address in big type, call and map
/// buttons, and one big button for the next step (spec §6 "تغيير الحالة بخطوات").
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
    final order = value.value;
    if (order != null) return _Order(order: order);
    return Scaffold(
      appBar: AppBar(actions: const [SyncBadge()]),
      body: value.when(
        loading: () => const LoadingList(count: 2),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(orderProvider(widget.orderId))),
        data: (_) => EmptyView(icon: Icons.inventory_2_rounded, message: t.noOrders),
      ),
    );
  }
}

class _Order extends ConsumerWidget {
  const _Order({required this.order});

  final DriverOrder order;

  Future<void> _open(String url) async {
    await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
  }

  RoadStop get _stop => switch (order.status) {
    OrderStatus.newOrder || OrderStatus.assigned => RoadStop.before,
    OrderStatus.pickedUp || OrderStatus.returned => RoadStop.shop,
    OrderStatus.onTheWay => RoadStop.road,
    OrderStatus.delivered || OrderStatus.failed => RoadStop.door,
  };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final auth = ref.watch(authProvider);
    final next = order.status.nextStep;
    const gap = SizedBox(height: 16);
    return Scaffold(
      body: ListView(
        padding: const EdgeInsets.only(bottom: 24),
        children: [
          Stage(
            back: true,
            title: order.zone,
            actions: const [SyncBadge()],
            sceneHeight: 140,
            scene: RoadScene(
              vehicle: auth is SignedIn ? auth.user.vehicleType : 'motorcycle',
              stop: _stop,
              working: order.status.isActive,
              parcels: order.status == OrderStatus.assigned || order.status == OrderStatus.delivered ? 0 : 1,
            ),
          ),
          const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // ---- deliver to: the description is the main information ----
                Sheet(
                  divided: false,
                  children: [
                    Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Row(
                            children: [
                              Plate(order.number),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Align(
                                  alignment: AlignmentDirectional.centerEnd,
                                  child: StatusChip(order.status, pending: order.pending),
                                ),
                              ),
                            ],
                          ),
                          if (order.pending) Text(t.waitingSync, style: UiType.label.copyWith(color: c.warn)),
                          const SizedBox(height: 12),
                          Text(
                            order.addressDescription,
                            key: const Key('addressDescription'),
                            style: TextStyle(fontSize: 21, height: 1.5, fontWeight: FontWeight.w600, color: c.ink),
                          ),
                          const SizedBox(height: 4),
                          Text(order.customerName, style: TextStyle(fontSize: 15, color: c.text)),
                          if (!order.hasPin) ...[const SizedBox(height: 4), Text(t.noPin, style: UiType.label.copyWith(color: c.mute))],
                          const SizedBox(height: 14),
                          Row(
                            children: [
                              if (order.customerPhone != null)
                                Expanded(
                                  flex: 3,
                                  child: OutlinedButton.icon(
                                    key: const Key('callCustomer'),
                                    onPressed: () => _open('tel:${order.customerPhone}'),
                                    icon: const Icon(Icons.call_rounded, size: 20),
                                    label: Text(t.callCustomer),
                                  ),
                                ),
                              if (order.hasPin && order.mapsUrl != null) ...[
                                if (order.customerPhone != null) const SizedBox(width: 12),
                                Expanded(
                                  flex: 2,
                                  child: Tooltip(
                                    message: t.openMaps,
                                    child: OutlinedButton.icon(
                                      key: const Key('openMaps'),
                                      onPressed: () => _open(order.mapsUrl!),
                                      icon: const Icon(Icons.map_rounded, size: 20),
                                      label: Text(t.openMapsShort),
                                    ),
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                if ((order.notes ?? '').isNotEmpty) ...[gap, Notice(order.notes!, icon: Icons.sticky_note_2_rounded, color: c.warn)],
                if (order.attempts > 0) ...[
                  gap,
                  Notice(
                    joinFacts('، ', [t.previousAttempts(order.attempts), order.failureReasonLabel]),
                    icon: Icons.report_rounded,
                    color: c.bad,
                  ),
                ],
                gap,
                // ---- money, then where the parcel comes from ----
                Sheet(
                  children: [
                    SheetRow(
                      title: t.toCollect,
                      facts: order.feePayer == 'customer' && order.amountToCollect > 0
                          ? t.feeIncluded(ltr(money(order.deliveryFee)))
                          : null,
                      trailing: order.amountToCollect > 0
                          ? Amount(order.amountToCollect, key: const Key('amountToCollect'), style: UiType.figure.copyWith(fontSize: 26))
                          : Text(
                              t.prepaid,
                              key: const Key('amountToCollect'),
                              style: UiType.label.copyWith(color: c.good),
                            ),
                    ),
                    SheetRow(
                      title: '${t.pickupFrom} ${order.merchantName}',
                      facts: order.pickupAddress,
                      trailing: order.merchantPhone == null
                          ? null
                          : IconButton(
                              tooltip: t.callMerchant,
                              color: c.ink,
                              onPressed: () => _open('tel:${order.merchantPhone}'),
                              icon: const Icon(Icons.call_rounded),
                            ),
                    ),
                  ],
                ),
                if (order.events.isNotEmpty) ...[
                  gap,
                  Sheet(
                    title: t.timeline,
                    divided: false,
                    children: [const SizedBox(height: 6), _Timeline(order.events), const SizedBox(height: 6)],
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
      // ---- the next step, reachable with one thumb ----
      bottomNavigationBar: !order.status.isActive
          ? null
          : ActionDock(
              children: [
                FilledButton(
                  key: const Key('nextStep'),
                  style: goButton,
                  onPressed: () {
                    if (next == OrderStatus.delivered) {
                      context.go('/orders/${order.id}/deliver');
                    } else if (next != null) {
                      performStep(context, ref, order, next);
                    }
                  },
                  child: Text(switch (next) {
                    OrderStatus.pickedUp => t.actionPickUp,
                    OrderStatus.onTheWay => t.actionStart,
                    _ => t.actionDeliver,
                  }, textAlign: TextAlign.center),
                ),
                if (order.status.canFail && order.status != OrderStatus.assigned)
                  OutlinedButton(
                    key: const Key('failButton'),
                    onPressed: () => showFailSheet(context, ref, order),
                    style: OutlinedButton.styleFrom(foregroundColor: c.bad),
                    child: Text(t.actionFail, textAlign: TextAlign.center),
                  ),
              ],
            ),
    );
  }
}

/// What happened to the order, one stop after the other along a single line.
class _Timeline extends StatelessWidget {
  const _Timeline(this.events);

  final List<Json> events;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return Column(
      children: [
        for (final (i, e) in events.indexed)
          if (OrderStatus.from(e['status'] as String) case final s)
            IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SizedBox(width: 16),
                  SizedBox(
                    width: 14,
                    child: Stack(
                      alignment: Alignment.topCenter,
                      children: [
                        Positioned(
                          top: i == 0 ? 17 : 0,
                          bottom: i == events.length - 1 ? null : 0,
                          height: i == events.length - 1 ? 17 : null,
                          width: 3,
                          child: ColoredBox(color: c.text),
                        ),
                        Positioned(
                          top: 11,
                          child: Container(
                            width: 13,
                            height: 13,
                            decoration: BoxDecoration(shape: BoxShape.circle, color: s == OrderStatus.failed ? c.bad : c.ink),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(vertical: 6),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(statusLabel(t, s), style: TextStyle(fontSize: 15, height: 1.5, color: c.ink)),
                          if (e['reason_label'] != null || e['note'] != null)
                            Text(
                              joinFacts('، ', [e['reason_label'] as String?, e['note'] as String?]),
                              style: UiType.label.copyWith(color: s == OrderStatus.failed ? c.bad : c.mute),
                            ),
                        ],
                      ),
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsetsDirectional.only(top: 8, end: 16),
                    child: Text(clock(e['happened_at'] as String?), style: UiType.label.copyWith(color: c.mute)),
                  ),
                ],
              ),
            ),
      ],
    );
  }
}
