import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/config.dart';
import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../../exchange/presentation/offer_dialog.dart';

final expiryDaysProvider = NotifierProvider<_Days, int>(_Days.new);

class _Days extends Notifier<int> {
  @override
  int build() => 90;

  void set(int v) => state = v;
}

final _expiringProvider = StreamProvider<List<(BatchRow, Medicine?)>>((ref) => ref.watch(dbProvider).watchExpiring(ref.watch(expiryDaysProvider)));

/// Value at risk of the listed batches (purchase price × packs), excluding already-expired ones.
int valueAtRisk(List<(BatchRow, Medicine?)> rows) =>
    rows.where((r) => expiryBand(r.$1.expiryDate) != ExpiryBand.expired).fold(0, (s, r) => s + r.$1.quantity * r.$1.purchasePriceMinor);

/// Expiry alerts computed from the local batches (works offline). Owners can offer a batch on the exchange board.
class ExpiryScreen extends ConsumerWidget {
  const ExpiryScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final days = ref.watch(expiryDaysProvider);
    final rows = ref.watch(_expiringProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.tabExpiry), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
            child: SegmentedButton<int>(
              segments: [for (final d in const [30, 90, 180]) ButtonSegment(value: d, label: Text(t.withinDays(d)))],
              selected: {days},
              onSelectionChanged: (s) => ref.read(expiryDaysProvider.notifier).set(s.first),
            ),
          ),
          Expanded(
            child: switch (rows) {
              AsyncValue(:final value?) when value.isEmpty => EmptyView(icon: Icons.verified_rounded, message: t.nothingExpiring),
              AsyncValue(:final value?) => RefreshIndicator(
                onRefresh: () => ref.read(syncNowProvider)(),
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Card(
                      color: AppTokens.accent.withValues(alpha: .12),
                      child: ListTile(
                        leading: const Icon(Icons.warning_amber_rounded, color: AppTokens.warning),
                        title: Text(t.valueAtRisk),
                        subtitle: Text(t.batchesCount(value.length)),
                        trailing: MoneyText(valueAtRisk(value), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
                      ),
                    ),
                    const SizedBox(height: 12),
                    for (final (b, m) in value)
                      Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: ListTile(
                          title: Text(m == null ? '#${b.medicineId}' : '${m.nameAr} ${m.strength}', style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('${t.batch} ${b.batchNo} · ${t.packsN(b.quantity)}'),
                              const SizedBox(height: 4),
                              ExpiryChip(b.expiryDate),
                            ],
                          ),
                          trailing: canOffer(b) && (ref.watch(currentUserProvider)?.isStaff ?? false)
                              ? IconButton(
                                  key: Key('offer-${b.id}'),
                                  tooltip: t.offerForExchange,
                                  onPressed: () => showOfferDialog(context, ref, b, m),
                                  icon: const Icon(Icons.swap_horiz_rounded, color: AppTokens.primary),
                                )
                              : null,
                        ),
                      ),
                  ],
                ),
              ),
              AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(_expiringProvider)),
              _ => const LoadingList(),
            },
          ),
        ],
      ),
    );
  }
}

/// Same rule as the server: at least 30 days left and free packs.
bool canOffer(BatchRow b) {
  final d = DateTime.tryParse(b.expiryDate);
  return d != null && daysUntil(d) >= AppConfig.exchangeMinDays && b.quantity - b.reservedQty > 0;
}
