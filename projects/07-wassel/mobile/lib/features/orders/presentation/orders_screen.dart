import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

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

/// "طلباتي": the driver's street with the parcels on board, the availability switch, then the orders by stage
/// (on the way first).
class OrdersScreen extends ConsumerWidget {
  const OrdersScreen({super.key});

  static const _stages = [OrderStatus.onTheWay, OrderStatus.pickedUp, OrderStatus.assigned];

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final orders = ref.watch(activeOrdersProvider);
    final auth = ref.watch(authProvider);
    final list = orders.value ?? const <DriverOrder>[];
    final toCollect = list.fold(0, (sum, o) => sum + o.amountToCollect);
    bool any(OrderStatus s) => list.any((o) => o.status == s);
    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () => ref.read(syncNowProvider)(),
        child: ListView(
          padding: const EdgeInsets.only(bottom: 24),
          children: [
            Stage(
              title: list.isEmpty ? t.tabOrders : t.ordersWithYou(list.length),
              note: toCollect == 0 ? null : t.collectTotal(ltr(money(toCollect))),
              actions: const [SyncBadge()],
              sceneHeight: MediaQuery.sizeOf(context).height < 700 ? 116 : 164, // small phones keep the first order in view
              scene: RoadScene(
                vehicle: auth is SignedIn ? auth.user.vehicleType : 'motorcycle',
                working: list.isNotEmpty,
                parcels: list.where((o) => o.status == OrderStatus.pickedUp || o.status == OrderStatus.onTheWay).length,
                stop: any(OrderStatus.onTheWay)
                    ? RoadStop.road
                    : any(OrderStatus.pickedUp)
                    ? RoadStop.shop
                    : RoadStop.before,
              ),
              footer: const _Availability(),
            ),
            const OfflineBanner(),
            const _Problems(),
            ...orders.when(
              loading: () => const [SizedBox(height: 420, child: LoadingList(count: 3))],
              error: (e, _) => [ErrorView(error: e, onRetry: () => ref.read(syncNowProvider)())],
              data: (_) => [
                if (list.isEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 16),
                    child: EmptyView(icon: Icons.inbox_rounded, message: '${t.noOrders}\n${t.noOrdersHint}'),
                  ),
                for (final s in _stages)
                  if (list.where((o) => o.status == s).toList() case final mine when mine.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                      child: Sheet(
                        title: statusLabel(t, s),
                        trailing: Text('${mine.length}', style: UiType.amount.copyWith(color: context.ui.mute)),
                        children: [for (final o in mine) OrderTile(order: o)],
                      ),
                    ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

/// The night strip under the road: the switch, and whether the customer can see the driver right now.
class _Availability extends ConsumerStatefulWidget {
  const _Availability();

  @override
  ConsumerState<_Availability> createState() => _AvailabilityState();
}

class _AvailabilityState extends ConsumerState<_Availability> {
  bool _busy = false;

  Future<void> _toggle(bool v) async {
    final t = AppLocalizations.of(context);
    setState(() => _busy = true);
    try {
      final status = await ref.read(custodyRepositoryProvider).setAvailable(v);
      ref.read(authProvider.notifier).setDriverStatus(status);
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final auth = ref.watch(authProvider);
    final on = (auth is SignedIn ? auth.user.driverStatus : 'offline') != 'offline';
    final tracking = ref.watch(trackingProvider).value ?? false;
    return Material(
      color: UiColors.night,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SwitchListTile(
            key: const Key('availableSwitch'),
            value: on,
            onChanged: _busy ? null : _toggle,
            activeThumbColor: Colors.white,
            activeTrackColor: const Color(0xFF2E8B5B),
            inactiveThumbColor: UiColors.nightText,
            inactiveTrackColor: UiColors.nightRaised,
            title: Text(t.available, style: UiType.row.copyWith(color: Colors.white)),
            subtitle: Text(on ? t.availableOn : t.availableOff, style: UiType.label.copyWith(color: UiColors.nightText)),
          ),
          const Divider(color: UiColors.nightLine),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 9, 16, 11),
            child: Row(
              children: [
                Icon(
                  tracking ? Icons.my_location_rounded : Icons.location_disabled_rounded,
                  size: 17,
                  color: tracking ? UiColors.go : UiColors.nightText,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    tracking ? t.trackingOn : t.trackingOffHint,
                    key: const Key('trackingText'),
                    style: UiType.label.copyWith(color: tracking ? UiColors.go : UiColors.nightText),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Changes the server refused (e.g. the dispatcher took the order back meanwhile).
class _Problems extends ConsumerWidget {
  const _Problems();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final problems = ref.watch(problemsProvider).value ?? const [];
    if (problems.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
      child: Sheet(
        title: t.problemsTitle,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
            child: Text(t.problemsHint, style: UiType.label.copyWith(color: context.ui.mute)),
          ),
          for (final p in problems)
            SheetRow(
              title: joinFacts('، ', [ltr('#${p.orderId}'), statusLabel(t, OrderStatus.from(p.status))]),
              below: p.lastError == null ? null : Text(p.lastError!, style: UiType.label.copyWith(color: context.ui.bad)),
              trailing: TextButton(onPressed: () => ref.read(dbProvider).dismissProblem(p.clientUuid), child: Text(t.dismiss)),
            ),
        ],
      ),
    );
  }
}

/// One order as a driver needs it: where, then from whom and how much to take.
class OrderTile extends StatelessWidget {
  const OrderTile({super.key, required this.order});

  final DriverOrder order;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return InkWell(
      key: Key('order-${order.id}'),
      onTap: () => context.go('/orders/${order.id}'),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    order.zone,
                    style: TextStyle(fontSize: 21, height: 1.45, fontWeight: FontWeight.w700, color: c.ink),
                  ),
                ),
                if (order.pending) ...[
                  Icon(Icons.cloud_upload_rounded, size: 18, color: c.warn, semanticLabel: t.waitingSync),
                  const SizedBox(width: 8),
                ],
                Plate(order.number),
              ],
            ),
            Text(
              order.addressDescription,
              maxLines: 3,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 15, height: 1.55, color: c.text),
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: Text(order.merchantName, style: UiType.label.copyWith(color: c.mute)),
                ),
                const SizedBox(width: 12),
                if (order.amountToCollect > 0)
                  Amount(order.amountToCollect, style: UiType.amount.copyWith(fontSize: 18, fontWeight: FontWeight.w700))
                else
                  Flexible(
                    child: Text(
                      t.prepaid,
                      textAlign: TextAlign.end,
                      style: UiType.label.copyWith(color: c.good),
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
