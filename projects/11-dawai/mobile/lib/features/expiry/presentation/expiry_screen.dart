import 'dart:math' as math;

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/config.dart';
import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/pack_scene.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../../exchange/presentation/offer_dialog.dart';

final expiryDaysProvider = NotifierProvider<_Days, int>(_Days.new);

class _Days extends Notifier<int> {
  @override
  int build() => 90;

  void set(int v) => state = v;
}

final _expiringProvider = StreamProvider<List<(BatchRow, Medicine?)>>(
  (ref) => ref.watch(dbProvider).watchExpiring(ref.watch(expiryDaysProvider)),
);

/// Value at risk of the listed batches (purchase price × packs), excluding already-expired ones.
int valueAtRisk(List<(BatchRow, Medicine?)> rows) =>
    rows.where((r) => expiryBand(r.$1.expiryDate) != ExpiryBand.expired).fold(0, (s, r) => s + r.$1.quantity * r.$1.purchasePriceMinor);

/// The batches of the next [days] as a pack: a pocket is a week, starting today, and the capsule grows with its cost.
List<Pill?> weeksOf(List<(BatchRow, Medicine?)> rows, int days) {
  final columns = days <= 30 ? 5 : 7;
  final pockets = ((days / 7).ceil() / columns).ceil() * columns;
  final cost = List.filled(pockets, 0);
  final soon = List.filled(pockets, false);
  for (final (b, _) in rows) {
    final d = DateTime.tryParse(b.expiryDate);
    final left = d == null ? -1 : daysUntil(d);
    if (left < 0 || left ~/ 7 >= pockets) continue;
    cost[left ~/ 7] += b.quantity * b.purchasePriceMinor;
    soon[left ~/ 7] = soon[left ~/ 7] || left <= 30;
  }
  final top = cost.fold(1, math.max);
  return [for (var i = 0; i < pockets; i++) cost[i] == 0 ? null : Pill(soon: soon[i], size: .15 + .85 * math.sqrt(cost[i] / top))];
}

/// Expiry alerts computed from the local batches (works offline). Owners can offer a batch on the exchange board.
class ExpiryScreen extends ConsumerWidget {
  const ExpiryScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final days = ref.watch(expiryDaysProvider);
    final rows = ref.watch(_expiringProvider);
    final all = rows.value ?? const <(BatchRow, Medicine?)>[];
    final expired = all.where((r) => expiryBand(r.$1.expiryDate) == ExpiryBand.expired).toList();
    final live = all.where((r) => expiryBand(r.$1.expiryDate) != ExpiryBand.expired).toList();
    final soon = live.where((r) => expiryBand(r.$1.expiryDate) == ExpiryBand.d30).length;
    final pack = weeksOf(all, days);
    final staff = ref.watch(currentUserProvider)?.isStaff ?? false;

    Widget row((BatchRow, Medicine?) r) {
      final (b, m) = r;
      return SheetRow(
        title: m == null ? '#${b.medicineId}' : dose('${m.nameAr} ${m.strength}'),
        facts: joinFacts('، ', [t.packsN(b.quantity), '${t.batch} ${ltr(b.batchNo)}', if (b.reservedQty > 0) t.reservedN(b.reservedQty)]),
        below: LifeLine(b.expiryDate),
        trailing: canOffer(b) && staff
            ? IconButton(
                key: Key('offer-${b.id}'),
                tooltip: t.offerForExchange,
                onPressed: () => showOfferDialog(context, ref, b, m),
                icon: Icon(Icons.swap_horiz_rounded, color: c.link),
              )
            : null,
      );
    }

    return Scaffold(
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.read(syncNowProvider)(),
              child: ListView(
                padding: EdgeInsets.zero,
                children: [
                  Stage(
                    title: t.tabExpiry,
                    note: t.packHint,
                    actions: const [SyncBadge()],
                    scene: PackScene(
                      pack,
                      columns: days <= 30 ? 5 : 7,
                      labels: [
                        for (var i = 0; i < pack.length; i++)
                          if (today().add(Duration(days: i * 7)) case final d) '${d.month}/${d.day}',
                      ],
                    ),
                    sceneHeight: switch (days) {
                      30 => 130,
                      90 => 160,
                      _ => 260,
                    },
                    footer: StageFigures([
                      StageFigure(Money.format(valueAtRisk(all)), t.valueAtRiskShort),
                      StageFigure('$soon', t.before30),
                    ]),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                    child: SegmentedButton<int>(
                      showSelectedIcon: false,
                      segments: [
                        for (final d in const [30, 90, 180]) ButtonSegment(value: d, label: Text(t.withinDays(d))),
                      ],
                      selected: {days},
                      onSelectionChanged: (s) => ref.read(expiryDaysProvider.notifier).set(s.first),
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: switch (rows) {
                      AsyncValue(:final value?) when value.isEmpty => EmptyView(
                        icon: Icons.event_available_rounded,
                        message: t.nothingExpiring,
                      ),
                      AsyncValue(hasValue: true) => Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          if (expired.isNotEmpty) ...[
                            Sheet(title: t.expiredHeld, children: [for (final r in expired) row(r)]),
                            const SizedBox(height: 16),
                          ],
                          if (live.isNotEmpty) Sheet(title: t.batchesCount(live.length), children: [for (final r in live) row(r)]),
                        ],
                      ),
                      AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(_expiringProvider)),
                      _ => const Center(child: CircularProgressIndicator()),
                    },
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Same rule as the server: at least 30 days left and free packs.
bool canOffer(BatchRow b) {
  final d = DateTime.tryParse(b.expiryDate);
  return b.id > 0 && d != null && daysUntil(d) >= AppConfig.exchangeMinDays && b.quantity - b.reservedQty > 0;
}
