import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/exchange_models.dart';

final boardProvider = FutureProvider.autoDispose<List<Offer>>((ref) => ref.read(exchangeRepositoryProvider).offers());
final myOffersProvider = FutureProvider.autoDispose<List<Offer>>((ref) => ref.read(exchangeRepositoryProvider).offers(mine: true));
final transfersProvider = FutureProvider.autoDispose<List<Transfer>>((ref) {
  // a request from another pharmacy shows up while the screen is open
  ref.listen(syncTickProvider, (_, _) => ref.invalidateSelf());
  return ref.read(exchangeRepositoryProvider).transfers();
});

/// Exchange between pharmacies: the board (other pharmacies' offers), my offers, and transfer requests.
class ExchangeScreen extends ConsumerWidget {
  const ExchangeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return DefaultTabController(
      length: 3,
      child: Scaffold(
        appBar: AppBar(
          title: Text(t.tabExchange),
          bottom: TabBar(
            labelColor: context.ui.ink,
            unselectedLabelColor: context.ui.mute,
            indicatorColor: context.ui.link,
            dividerColor: context.ui.line,
            tabs: [
              Tab(text: t.board),
              Tab(text: t.myOffers),
              Tab(text: t.requests),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            _Board(provider: boardProvider),
            _Board(provider: myOffersProvider),
            const _Transfers(),
          ],
        ),
      ),
    );
  }
}

class _Board extends ConsumerWidget {
  const _Board({required this.provider});

  final FutureProvider<List<Offer>> provider;

  Future<void> _request(BuildContext context, WidgetRef ref, Offer o) async {
    final t = AppLocalizations.of(context);
    final c = TextEditingController(text: '${o.quantity}');
    final qty = await showDialog<int>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(t.requestTransfer),
        content: TextField(
          key: const Key('requestQty'),
          controller: c,
          keyboardType: TextInputType.number,
          decoration: InputDecoration(labelText: t.quantityPacks, helperText: t.maxN(o.quantity)),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: Text(t.cancel)),
          FilledButton(onPressed: () => Navigator.pop(context, int.tryParse(normalizeDigits(c.text))), child: Text(t.send)),
        ],
      ),
    );
    if (qty == null || !context.mounted) return;
    try {
      await ref.read(exchangeRepositoryProvider).request(o.id, qty);
      ref.invalidate(transfersProvider);
      ref.invalidate(provider);
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.requestSent)));
    } catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    }
  }

  Future<void> _close(BuildContext context, WidgetRef ref, Offer o) async {
    final t = AppLocalizations.of(context);
    try {
      await ref.read(exchangeRepositoryProvider).closeOffer(o.id);
      ref.invalidate(provider);
    } catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return switch (ref.watch(provider)) {
      AsyncValue(:final value?) when value.isEmpty => EmptyView(icon: Icons.swap_horiz_rounded, message: t.noOffers),
      AsyncValue(:final value?) => RefreshIndicator(
        onRefresh: () => ref.refresh(provider.future),
        child: ListView.separated(
          padding: const EdgeInsets.all(16),
          itemCount: value.length,
          separatorBuilder: (_, _) => const SizedBox(height: 12),
          itemBuilder: (context, i) {
            final o = value[i];
            final c = context.ui;
            final waiting = o.pendingRequests ?? 0;
            return Sheet(
              children: [
                SheetRow(
                  title: dose(o.medicine),
                  facts: joinFacts('، ', [o.pharmacy, o.district, if (o.distanceKm != null) t.km(o.distanceKm!.toStringAsFixed(1))]),
                  below: o.expiryDate.isEmpty ? null : LifeLine(o.expiryDate),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                MoneyText(o.priceMinor, style: UiType.amount.copyWith(color: c.ink)),
                                const SizedBox(width: 10),
                                Flexible(
                                  child: Text(t.packsN(o.quantity), style: TextStyle(fontSize: 15, color: c.text)),
                                ),
                              ],
                            ),
                            Text(
                              joinFacts('، ', [
                                o.reason == 'near_expiry' ? t.reasonNearExpiry : t.reasonSurplus,
                                '${t.batch} ${ltr(o.batchNo)}',
                              ]),
                              style: UiType.label.copyWith(color: c.mute),
                            ),
                            if (o.mine && waiting > 0) StateWord('${t.requests}: $waiting', c.link),
                          ],
                        ),
                      ),
                      const SizedBox(width: 12),
                      o.mine
                          ? OutlinedButton(
                              onPressed: o.status == 'closed' ? null : () => _close(context, ref, o),
                              child: Text(t.closeOffer),
                            )
                          : FilledButton(
                              key: Key('request-${o.id}'),
                              onPressed: () => _request(context, ref, o),
                              child: Text(t.requestTransfer),
                            ),
                    ],
                  ),
                ),
              ],
            );
          },
        ),
      ),
      AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(provider)),
      _ => const LoadingList(),
    };
  }
}

class _Transfers extends ConsumerWidget {
  const _Transfers();

  Future<void> _act(BuildContext context, WidgetRef ref, Transfer tr, String action) async {
    final t = AppLocalizations.of(context);
    try {
      await ref.read(exchangeRepositoryProvider).act(tr.id, action);
      ref.invalidate(transfersProvider);
      if (action == 'receive' || action == 'ship') await ref.read(syncNowProvider)(); // refresh local stock
    } catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    String label(String a) => switch (a) {
      'accept' => t.actAccept,
      'reject' => t.actReject,
      'ship' => t.actShip,
      'receive' => t.actReceive,
      _ => t.actCancel,
    };
    return switch (ref.watch(transfersProvider)) {
      AsyncValue(:final value?) when value.isEmpty => EmptyView(icon: Icons.local_shipping_rounded, message: t.noRequests),
      AsyncValue(:final value?) => RefreshIndicator(
        onRefresh: () => ref.refresh(transfersProvider.future),
        child: ListView.separated(
          padding: const EdgeInsets.all(16),
          itemCount: value.length,
          separatorBuilder: (_, _) => const SizedBox(height: 12),
          itemBuilder: (context, i) {
            final tr = value[i];
            final c = context.ui;
            return Sheet(
              children: [
                SheetRow(
                  title: dose(tr.medicine),
                  facts: joinFacts('، ', [
                    tr.outgoing ? t.toPharmacy(tr.toPharmacy) : t.fromPharmacy(tr.fromPharmacy),
                    t.packsN(tr.quantity),
                    '${t.batch} ${ltr(tr.batchNo)}',
                  ]),
                  below: tr.expiryDate.isEmpty ? null : LifeLine(tr.expiryDate),
                  trailing: StateWord(t.transferStatus(tr.status), switch (tr.status) {
                    'received' => c.good,
                    'rejected' || 'cancelled' => c.bad,
                    'accepted' || 'shipped' => c.link,
                    _ => c.edge,
                  }),
                ),
                if (tr.actions.isNotEmpty || tr.otherPhone != null)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
                    child: Row(
                      children: [
                        for (final a in tr.actions) ...[
                          Expanded(
                            child: a == 'reject' || a == 'cancel'
                                ? OutlinedButton(key: Key('$a-${tr.id}'), onPressed: () => _act(context, ref, tr, a), child: Text(label(a)))
                                : FilledButton(key: Key('$a-${tr.id}'), onPressed: () => _act(context, ref, tr, a), child: Text(label(a))),
                          ),
                          const SizedBox(width: 8),
                        ],
                        if (tr.actions.isEmpty) const Spacer(),
                        if (tr.otherPhone != null)
                          IconButton(
                            tooltip: t.call,
                            onPressed: () => launchUrl(Uri(scheme: 'tel', path: tr.otherPhone)),
                            icon: Icon(Icons.call_rounded, color: c.link),
                          ),
                      ],
                    ),
                  ),
              ],
            );
          },
        ),
      ),
      AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(transfersProvider)),
      _ => const LoadingList(),
    };
  }
}
