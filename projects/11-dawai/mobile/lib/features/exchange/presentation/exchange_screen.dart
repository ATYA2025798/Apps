import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../data/exchange_models.dart';

final boardProvider = FutureProvider.autoDispose<List<Offer>>((ref) => ref.read(exchangeRepositoryProvider).offers());
final myOffersProvider = FutureProvider.autoDispose<List<Offer>>((ref) => ref.read(exchangeRepositoryProvider).offers(mine: true));
final transfersProvider = FutureProvider.autoDispose<List<Transfer>>((ref) => ref.read(exchangeRepositoryProvider).transfers());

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
            labelColor: Colors.white,
            unselectedLabelColor: Colors.white70,
            indicatorColor: AppTokens.accent,
            tabs: [Tab(text: t.board), Tab(text: t.myOffers), Tab(text: t.requests)],
          ),
        ),
        body: TabBarView(children: [_Board(provider: boardProvider), _Board(provider: myOffersProvider), const _Transfers()]),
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
        content: TextField(key: const Key('requestQty'), controller: c, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: t.quantityPacks, helperText: t.maxN(o.quantity))),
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
          separatorBuilder: (_, _) => const SizedBox(height: 8),
          itemBuilder: (context, i) {
            final o = value[i];
            return Card(
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(o.medicine, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                    Text('${o.pharmacy}${o.district == null ? '' : ' · ${o.district}'}${o.distanceKm == null ? '' : ' · ${t.km(o.distanceKm!.toStringAsFixed(1))}'}'),
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 8,
                      runSpacing: 4,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Text('${t.batch} ${o.batchNo}'),
                        if (o.expiryDate.isNotEmpty) ExpiryChip(o.expiryDate),
                        Text(t.packsN(o.quantity), style: const TextStyle(fontWeight: FontWeight.w700)),
                        MoneyText(o.priceMinor),
                        Text(o.reason == 'near_expiry' ? t.reasonNearExpiry : t.reasonSurplus, style: const TextStyle(color: AppTokens.muted)),
                        if (o.mine && (o.pendingRequests ?? 0) > 0) Badge(label: Text('${o.pendingRequests}'), child: const Icon(Icons.inbox_rounded)),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Align(
                      alignment: AlignmentDirectional.centerEnd,
                      child: o.mine
                          ? OutlinedButton(onPressed: o.status == 'closed' ? null : () => _close(context, ref, o), child: Text(t.closeOffer))
                          : FilledButton(key: Key('request-${o.id}'), onPressed: () => _request(context, ref, o), child: Text(t.requestTransfer)),
                    ),
                  ],
                ),
              ),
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
          separatorBuilder: (_, _) => const SizedBox(height: 8),
          itemBuilder: (context, i) {
            final tr = value[i];
            return Card(
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Icon(tr.outgoing ? Icons.north_east_rounded : Icons.south_west_rounded, color: tr.outgoing ? AppTokens.warning : AppTokens.info),
                        const SizedBox(width: 8),
                        Expanded(child: Text(tr.medicine, style: const TextStyle(fontWeight: FontWeight.w700))),
                        Chip(label: Text(t.transferStatus(tr.status))),
                      ],
                    ),
                    Text(tr.outgoing ? t.toPharmacy(tr.toPharmacy) : t.fromPharmacy(tr.fromPharmacy)),
                    Text('${t.batch} ${tr.batchNo} · ${t.packsN(tr.quantity)}'),
                    if (tr.expiryDate.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 4), child: ExpiryChip(tr.expiryDate)),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 8,
                      children: [
                        for (final a in tr.actions)
                          a == 'reject' || a == 'cancel'
                              ? OutlinedButton(key: Key('$a-${tr.id}'), onPressed: () => _act(context, ref, tr, a), child: Text(label(a)))
                              : FilledButton(key: Key('$a-${tr.id}'), onPressed: () => _act(context, ref, tr, a), child: Text(label(a))),
                        if (tr.otherPhone != null)
                          IconButton(tooltip: t.call, onPressed: () => launchUrl(Uri(scheme: 'tel', path: tr.otherPhone)), icon: const Icon(Icons.call_rounded)),
                      ],
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      ),
      AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(transfersProvider)),
      _ => const LoadingList(),
    };
  }
}
