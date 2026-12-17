import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../../orders/data/driver_order.dart';
import '../data/custody_repository.dart';

/// Loads custody from the server; falls back to the last cached numbers when offline.
final custodyProvider = FutureProvider.autoDispose<({Custody custody, bool cached})>((ref) async {
  final repo = ref.read(custodyRepositoryProvider);
  try {
    return (custody: await repo.today(), cached: false);
  } catch (e) {
    final c = repo.cached;
    if (c == null) rethrow;
    return (custody: c, cached: true);
  }
});

/// Spec §6 "عهدتي اليوم": cash on hand, commission, what to hand over.
class CustodyScreen extends ConsumerWidget {
  const CustodyScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final v = ref.watch(custodyProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.custodyTitle),
        actions: [IconButton(onPressed: () => ref.invalidate(custodyProvider), icon: const Icon(Icons.refresh_rounded))],
      ),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: v.when(
              loading: () => const LoadingList(count: 3),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(custodyProvider)),
              data: (d) => RefreshIndicator(
                onRefresh: () => ref.refresh(custodyProvider.future),
                child: _CustodyBody(custody: d.custody, cached: d.cached),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _CustodyBody extends StatelessWidget {
  const _CustodyBody({required this.custody, required this.cached});

  final Custody custody;
  final bool cached;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final c = custody;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (cached)
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Text(t.custodyCachedNote, style: const TextStyle(color: AppTokens.warning)),
          ),
        Card(
          color: AppTokens.accent,
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  t.toHandOver,
                  style: const TextStyle(color: AppTokens.primary, fontWeight: FontWeight.w700),
                ),
                Text(
                  money(c.toHandOver),
                  key: const Key('toHandOver'),
                  textDirection: TextDirection.ltr,
                  style: theme.textTheme.displaySmall?.copyWith(color: AppTokens.primary),
                ),
                Text(t.toHandOverHint, style: const TextStyle(color: Colors.white70, fontSize: 13)),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: _Figure(label: t.cashOnHand, value: money(c.cashOnHand), keyName: 'cashOnHand'),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _Figure(label: t.commission, value: money(c.commission), keyName: 'commission'),
            ),
          ],
        ),
        const SizedBox(height: 16),
        if (c.open == null && c.closedToday.isEmpty) EmptyView(icon: Icons.account_balance_wallet_rounded, message: t.noCustody),
        if (c.open != null) ...[
          Text('${t.custodyOrders} (${c.openOrders.length})', style: theme.textTheme.titleMedium),
          Text(t.openSince(c.open!['date'] as String? ?? ''), style: const TextStyle(color: AppTokens.muted)),
          for (final o in c.openOrders)
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: Icon(
                o['status'] == 'returned' ? Icons.undo_rounded : Icons.check_circle_rounded,
                color: o['status'] == 'returned' ? AppTokens.statusReturned : AppTokens.success,
              ),
              title: Text(o['number'] as String, textDirection: TextDirection.ltr, textAlign: TextAlign.start),
              subtitle: Text('${t.commission}: ${money(o['driver_commission'] as int? ?? 0)}'),
              trailing: Text(
                money(o['collected_amount'] as int? ?? 0),
                textDirection: TextDirection.ltr,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
        ],
        if (c.closedToday.isNotEmpty) ...[
          const SizedBox(height: 12),
          Text(t.closedToday, style: theme.textTheme.titleMedium),
          for (final s in c.closedToday) SettlementTile(json: s),
        ],
      ],
    );
  }
}

class _Figure extends StatelessWidget {
  const _Figure({required this.label, required this.value, required this.keyName});

  final String label;
  final String value;
  final String keyName;

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(color: AppTokens.muted)),
          Text(
            value,
            key: Key(keyName),
            textDirection: TextDirection.ltr,
            style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w900),
          ),
        ],
      ),
    ),
  );
}

/// One settlement (open or closed) with received amount and difference.
class SettlementTile extends StatelessWidget {
  const SettlementTile({super.key, required this.json});

  final Json json;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final diff = json['difference'] as int?;
    return Card(
      margin: const EdgeInsets.only(top: 8),
      child: ListTile(
        title: Text('${json['date']} · ${json['status_label'] ?? ''}'),
        subtitle: Text(
          '${t.ordersCount(json['orders_count'] as int? ?? 0)} · ${t.toHandOver}: ${money(json['expected_handover'] as int? ?? 0)}'
          '${json['received_amount'] == null ? '' : ' · ${t.received}: ${money(json['received_amount'] as int)}'}',
        ),
        trailing: diff == null
            ? null
            : Text(
                '${t.difference}\n${money(diff)}',
                textAlign: TextAlign.center,
                style: TextStyle(fontWeight: FontWeight.w700, color: diff < 0 ? AppTokens.danger : (diff > 0 ? AppTokens.success : null)),
              ),
      ),
    );
  }
}
