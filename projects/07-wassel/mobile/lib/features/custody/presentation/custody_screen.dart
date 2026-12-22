import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/cash_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../../orders/data/driver_order.dart';
import '../data/custody_repository.dart';

/// Loads custody from the server; falls back to the last cached numbers when offline. Reloads after every sync.
final custodyProvider = FutureProvider.autoDispose<({Custody custody, bool cached})>((ref) async {
  ref.watch(syncTickProvider);
  final repo = ref.read(custodyRepositoryProvider);
  try {
    return (custody: await repo.today(), cached: false);
  } catch (e) {
    final c = repo.cached;
    if (c == null) rethrow;
    return (custody: c, cached: true);
  }
});

/// Spec §6 "عهدتي اليوم": the cash on hand already split into what goes to the company and what stays with the driver.
class CustodyScreen extends ConsumerWidget {
  const CustodyScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final v = ref.watch(custodyProvider);
    if (v.value case final d?) {
      return Scaffold(
        body: RefreshIndicator(
          onRefresh: () => ref.refresh(custodyProvider.future),
          child: _CustodyBody(
            custody: d.custody,
            cached: d.cached,
            unsentCash: ref.watch(unsentCashProvider).value ?? 0,
            onRefresh: () => ref.invalidate(custodyProvider),
          ),
        ),
      );
    }
    return Scaffold(
      appBar: AppBar(title: Text(t.custodyTitle)),
      body: v.hasError ? ErrorView(error: v.error!, onRetry: () => ref.invalidate(custodyProvider)) : const LoadingList(count: 3),
    );
  }
}

class _CustodyBody extends StatelessWidget {
  const _CustodyBody({required this.custody, required this.cached, required this.unsentCash, required this.onRefresh});

  final Custody custody;
  final bool cached;
  final int unsentCash;
  final VoidCallback onRefresh;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = custody;
    final empty = c.open == null && c.closedToday.isEmpty;
    final owed = c.toHandOver < 0; // prepaid orders only: his commission is more than the cash he holds
    Widget figure(int agorot, String label, String key) => StageFigure(money(agorot), label, key: Key(key));
    return ListView(
      padding: const EdgeInsets.only(bottom: 24),
      children: [
        Stage(
          title: t.custodyTitle,
          note: c.open == null ? null : t.openSince(ltr(c.open!['date'] as String? ?? '')),
          actions: [IconButton(tooltip: t.syncNow, onPressed: onRefresh, icon: const Icon(Icons.refresh_rounded))],
          sceneHeight: 158,
          scene: c.cashOnHand <= 0
              ? null
              : CashScene(company: c.toHandOver, driver: c.commission, companyLabel: t.toHandOver, driverLabel: t.commission),
          footer: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(owed ? t.companyPaysYou : t.toHandOver, style: UiType.row.copyWith(color: Colors.white)),
                    FittedBox(
                      child: Amount(
                        c.toHandOver.abs(),
                        key: const Key('toHandOver'),
                        style: UiType.figure.copyWith(fontSize: 38),
                        color: Colors.white,
                      ),
                    ),
                    Text(owed ? t.companyPaysYouHint : t.toHandOverHint, style: UiType.label.copyWith(color: UiColors.nightText)),
                  ],
                ),
              ),
              const Divider(color: UiColors.nightLine),
              StageFigures([figure(c.cashOnHand, t.cashOnHand, 'cashOnHand'), figure(c.commission, t.commission, 'commission')]),
            ],
          ),
        ),
        const OfflineBanner(),
        Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (cached)
                Padding(
                  padding: const EdgeInsets.only(bottom: 16),
                  child: Notice(t.custodyCachedNote, icon: Icons.history_rounded, color: context.ui.warn),
                ),
              if (unsentCash > 0)
                Padding(
                  padding: const EdgeInsets.only(bottom: 16),
                  child: Notice(
                    t.unsentCash(ltr(money(unsentCash))),
                    key: const Key('unsentCash'),
                    icon: Icons.sync_problem_rounded,
                    color: context.ui.warn,
                  ),
                ),
              if (empty) EmptyView(icon: Icons.account_balance_wallet_rounded, message: t.noCustody),
              if (c.open != null)
                Sheet(
                  title: t.custodyOrders,
                  trailing: Text('${c.openOrders.length}', style: UiType.amount.copyWith(color: context.ui.mute)),
                  children: [for (final o in c.openOrders) _CollectedRow(o)],
                ),
              if (c.closedToday.isNotEmpty) ...[
                if (c.open != null) const SizedBox(height: 16),
                Sheet(
                  title: t.closedToday,
                  children: [for (final s in c.closedToday) SettlementTile(json: s)],
                ),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

class _CollectedRow extends StatelessWidget {
  const _CollectedRow(this.json);

  final Json json;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 11, 16, 11),
      child: Row(
        children: [
          Plate(json['number'] as String),
          const SizedBox(width: 12),
          Expanded(
            child: json['status'] == 'returned'
                ? Text(t.statusReturned, style: UiType.label.copyWith(color: c.warn))
                : Text(
                    '${t.commission} ${ltr(money(json['driver_commission'] as int? ?? 0))}',
                    style: UiType.label.copyWith(color: c.mute),
                  ),
          ),
          Amount(json['collected_amount'] as int? ?? 0),
        ],
      ),
    );
  }
}

/// One settlement (open or closed): what was due, what was received, and whether the two agree.
class SettlementTile extends StatelessWidget {
  const SettlementTile({super.key, required this.json});

  final Json json;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final diff = json['difference'] as int?;
    final received = json['received_amount'] as int?;
    Widget line(String label, int agorot) => Row(
      children: [
        Expanded(
          child: Text(label, style: UiType.label.copyWith(color: c.mute)),
        ),
        Amount(agorot, style: UiType.amount.copyWith(fontSize: 15)),
      ],
    );
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(ltr('${json['date']}'), style: UiType.row.copyWith(color: c.ink)),
              ),
              if (diff == null)
                Text('${json['status_label'] ?? ''}', style: UiType.label.copyWith(color: c.mute))
              else if (diff == 0)
                StateWord(t.matched, c.good)
              else
                StateWord('${t.difference} ${ltr(money(diff))}', diff < 0 ? c.bad : c.warn),
            ],
          ),
          Text(t.ordersCount(json['orders_count'] as int? ?? 0), style: UiType.label.copyWith(color: c.mute)),
          const SizedBox(height: 4),
          if (json['expected_handover'] case final int due when due < 0)
            line(t.companyPaysYou, -due)
          else
            line(t.toHandOver, json['expected_handover'] as int? ?? 0),
          if (received != null && received >= 0) line(t.received, received),
        ],
      ),
    );
  }
}
