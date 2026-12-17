import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/driver_order.dart';

/// "طلباتي": the availability switch, the location-sharing indicator and the active orders (on the way first).
class OrdersScreen extends ConsumerWidget {
  const OrdersScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final orders = ref.watch(activeOrdersProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.tabOrders), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          const _AvailabilityCard(),
          const _ProblemsCard(),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.read(syncNowProvider)(),
              child: orders.when(
                loading: () => const LoadingList(),
                error: (e, _) => ErrorView(error: e, onRetry: () => ref.read(syncNowProvider)()),
                data: (list) => list.isEmpty
                    ? ListView(
                        children: [
                          const SizedBox(height: 60),
                          EmptyView(icon: Icons.inbox_rounded, message: '${t.noOrders}\n${t.noOrdersHint}'),
                        ],
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                        itemCount: list.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 12),
                        itemBuilder: (_, i) => OrderCard(order: list[i]),
                      ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _AvailabilityCard extends ConsumerStatefulWidget {
  const _AvailabilityCard();

  @override
  ConsumerState<_AvailabilityCard> createState() => _AvailabilityCardState();
}

class _AvailabilityCardState extends ConsumerState<_AvailabilityCard> {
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
    final status = auth is SignedIn ? auth.user.driverStatus : 'offline';
    final on = status != 'offline';
    final tracking = ref.watch(trackingProvider).value ?? false;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
      child: Card(
        color: on ? AppTokens.primary : null,
        child: Column(
          children: [
            SwitchListTile(
              key: const Key('availableSwitch'),
              value: on,
              onChanged: _busy ? null : _toggle,
              title: Text(
                t.available,
                style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 18, color: AppTokens.onPrimary),
              ),
              subtitle: Text(on ? t.availableOn : t.availableOff, style: TextStyle(color: on ? AppTokens.onPrimary : null)),
              secondary: Icon(on ? Icons.toggle_on_rounded : Icons.toggle_off_rounded, size: 36, color: on ? AppTokens.onPrimary : null),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
              child: Row(
                children: [
                  Icon(
                    tracking ? Icons.my_location_rounded : Icons.location_disabled_rounded,
                    size: 18,
                    color: on ? AppTokens.onPrimary : AppTokens.muted,
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      tracking ? t.trackingOn : t.trackingOffHint,
                      key: const Key('trackingText'),
                      style: TextStyle(
                        fontSize: 13,
                        color: on ? AppTokens.onPrimary : AppTokens.muted,
                        fontWeight: tracking ? FontWeight.w700 : null,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Changes the server refused (e.g. the dispatcher took the order back meanwhile).
class _ProblemsCard extends ConsumerWidget {
  const _ProblemsCard();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final problems = ref.watch(problemsProvider).value ?? const [];
    if (problems.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
      child: Card(
        color: AppTokens.danger.withValues(alpha: .08),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            ListTile(
              leading: const Icon(Icons.error_outline_rounded, color: AppTokens.danger),
              title: Text(t.problemsTitle, style: const TextStyle(fontWeight: FontWeight.w700)),
              subtitle: Text(t.problemsHint),
            ),
            for (final p in problems)
              ListTile(
                dense: true,
                title: Text('#${p.orderId} → ${p.status}', textDirection: TextDirection.ltr, textAlign: TextAlign.start),
                subtitle: Text(p.lastError ?? ''),
                trailing: TextButton(onPressed: () => ref.read(dbProvider).dismissProblem(p.clientUuid), child: Text(t.dismiss)),
              ),
          ],
        ),
      ),
    );
  }
}

class OrderCard extends StatelessWidget {
  const OrderCard({super.key, required this.order});

  final DriverOrder order;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final theme = Theme.of(context);
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        key: Key('order-${order.id}'),
        onTap: () => context.go('/orders/${order.id}'),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Text(
                    order.number,
                    textDirection: TextDirection.ltr,
                    style: theme.textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w900),
                  ),
                  const SizedBox(width: 8),
                  // Expanded + Align: with large system text the chip shrinks (label ellipsised) instead of overflowing.
                  Expanded(
                    child: Align(
                      alignment: AlignmentDirectional.centerEnd,
                      child: StatusChip(order.status, pending: order.pending),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(order.zone, style: theme.textTheme.titleLarge),
              Text(order.addressDescription, style: theme.textTheme.bodyLarge, maxLines: 3, overflow: TextOverflow.ellipsis),
              const SizedBox(height: 8),
              Row(
                children: [
                  const Icon(Icons.storefront_rounded, size: 18, color: AppTokens.muted),
                  const SizedBox(width: 4),
                  Expanded(
                    child: Text(order.merchantName, style: const TextStyle(color: AppTokens.muted)),
                  ),
                  Text(
                    order.amountToCollect > 0 ? money(order.amountToCollect) : t.prepaid,
                    textDirection: TextDirection.ltr,
                    style: theme.textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w900),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
