import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/providers.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/debts_repository.dart';

final _customer = StreamProvider.autoDispose.family<(Customer, int)?, String>((ref, key) {
  final db = ref.watch(dbProvider);
  // re-emits when the outbox changes too (pending payments)
  return db.watchCustomers().map((rows) => rows.where((r) => r.$1.key == key).firstOrNull);
});

final _statement = FutureProvider.autoDispose.family<({int balance, List<StatementEntry> entries}), int>(
  (ref, serverId) => ref.read(debtsRepositoryProvider).statement(serverId),
);

/// One customer: balance, pay, WhatsApp statement, and the ledger lines (online).
class CustomerScreen extends ConsumerWidget {
  const CustomerScreen({super.key, required this.customerKey});

  final String customerKey;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final v = ref.watch(_customer(customerKey));
    return Scaffold(
      appBar: AppBar(title: Text(v.value?.$1.name ?? t.customer), actions: const [SyncBadge()]),
      body: v.when(
        loading: () => const LoadingList(count: 2),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_customer(customerKey))),
        data: (row) {
          if (row == null) return EmptyView(icon: Icons.person_off_rounded, message: t.notFound);
          final (c, bal) = row;
          return RefreshIndicator(
            onRefresh: () async {
              await ref.read(syncNowProvider)();
              if (c.serverId != null) ref.invalidate(_statement(c.serverId!));
            },
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                const OfflineBanner(),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      children: [
                        Text(t.balance, style: Theme.of(context).textTheme.titleMedium),
                        MoneyText(bal, colored: true, style: Theme.of(context).textTheme.displaySmall),
                        Text(bal > 0 ? t.owes : (bal < 0 ? t.inCredit : t.settled)),
                        if (c.creditLimitMinor != null) ...[
                          const SizedBox(height: 8),
                          Text('${t.limit}: ${Money.format(c.creditLimitMinor!)}', textDirection: TextDirection.rtl),
                        ],
                        if (c.phone != null) Text(c.phone!, textDirection: TextDirection.ltr),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: FilledButton.icon(
                        key: const Key('recordPayment'),
                        onPressed: () => _pay(context, ref, c),
                        icon: const Icon(Icons.payments_rounded),
                        label: Text(t.recordPayment),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        key: const Key('whatsapp'),
                        onPressed: c.whatsappUrl == null
                            ? null
                            : () => launchUrl(Uri.parse(c.whatsappUrl!), mode: LaunchMode.externalApplication),
                        icon: const Icon(Icons.chat_rounded),
                        label: Text(t.whatsapp),
                      ),
                    ),
                  ],
                ),
                if (c.whatsappUrl == null)
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(c.phone == null ? t.noPhoneForWhatsapp : t.whatsappAfterSync, style: Theme.of(context).textTheme.bodySmall),
                  ),
                const SizedBox(height: 16),
                Text(t.statement, style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: 8),
                if (c.serverId == null)
                  EmptyView(icon: Icons.cloud_upload_rounded, message: t.notSyncedYet)
                else
                  _StatementList(serverId: c.serverId!),
              ],
            ),
          );
        },
      ),
    );
  }

  Future<void> _pay(BuildContext context, WidgetRef ref, Customer c) async {
    final t = AppLocalizations.of(context);
    final rate = ref.read(prefsProvider).usdRate;
    final amount = TextEditingController();
    var usd = false;
    final res = await showDialog<(int, int, bool)>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setD) {
          final minor = Money.parse(amount.text);
          final ils = minor == null ? null : (usd && rate != null ? Money.usdToIls(minor, rate) : minor);
          return AlertDialog(
            title: Text(t.recordPayment),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (rate != null)
                  SegmentedButton<bool>(
                    segments: [
                      ButtonSegment(value: false, label: Text('₪ ${t.shekel}')),
                      ButtonSegment(value: true, label: Text('\$ ${t.dollar}')),
                    ],
                    selected: {usd},
                    onSelectionChanged: (s) => setD(() => usd = s.first),
                  ),
                const SizedBox(height: 12),
                TextField(
                  key: const Key('paymentAmount'),
                  controller: amount,
                  autofocus: true,
                  textDirection: TextDirection.ltr,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  decoration: InputDecoration(labelText: t.amount, suffixText: usd ? '\$' : '₪'),
                  onChanged: (_) => setD(() {}),
                ),
                if (usd && ils != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 8),
                    child: Text('= ${Money.format(ils)}', textDirection: TextDirection.ltr),
                  ),
              ],
            ),
            actions: [
              TextButton(onPressed: () => Navigator.pop(ctx), child: Text(t.cancel)),
              FilledButton(
                key: const Key('paymentOk'),
                onPressed: minor == null || minor <= 0 ? null : () => Navigator.pop(ctx, (minor, ils!, usd)),
                child: Text(t.save),
              ),
            ],
          );
        },
      ),
    );
    if (res == null) return;
    await ref
        .read(debtsRepositoryProvider)
        .recordPayment(c, amountMinor: res.$1, ilsMinor: res.$2, currency: res.$3 ? 'USD' : 'ILS', rate: res.$3 ? rate : null);
    if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.paymentSaved)));
    if (ref.read(connectivityProvider).value ?? false) {
      unawaited(ref.read(syncNowProvider)().then((_) => c.serverId == null ? null : ref.invalidate(_statement(c.serverId!))));
    }
  }
}

class _StatementList extends ConsumerWidget {
  const _StatementList({required this.serverId});

  final int serverId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final s = ref.watch(_statement(serverId));
    return s.when(
      loading: () => const Padding(
        padding: EdgeInsets.all(24),
        child: Center(child: CircularProgressIndicator()),
      ),
      error: (e, _) => e is ApiException && e.kind == ApiErrorKind.network
          ? EmptyView(icon: Icons.wifi_off_rounded, message: t.statementOffline)
          : ErrorView(error: e, onRetry: () => ref.invalidate(_statement(serverId))),
      data: (st) => st.entries.isEmpty
          ? EmptyView(icon: Icons.menu_book_rounded, message: t.noEntries)
          : Card(
              child: Column(
                children: [
                  for (final e in st.entries)
                    ListTile(
                      dense: true,
                      title: Text(
                        '${e.isReversal ? '${t.reversal} — ' : ''}${_type(t, e.type)}${e.saleNumber == null ? '' : ' · ${e.saleNumber}'}',
                      ),
                      subtitle: Text(_date(e.occurredAt)),
                      trailing: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            '${e.amountMinor > 0 ? '+' : ''}${Money.format(e.amountMinor)}',
                            textDirection: TextDirection.ltr,
                            style: TextStyle(
                              fontWeight: FontWeight.w800,
                              color: e.amountMinor > 0 ? Theme.of(context).colorScheme.error : const Color(0xFF15803D),
                            ),
                          ),
                          Text(
                            Money.format(e.balanceAfterMinor),
                            textDirection: TextDirection.ltr,
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                        ],
                      ),
                    ),
                ],
              ),
            ),
    );
  }

  static String _type(AppLocalizations t, String type) => switch (type) {
    'debt' => t.typeDebt,
    'payment' => t.typePayment,
    _ => t.typeAdjustment,
  };

  static String _date(DateTime d) {
    final l = d.toLocal();
    String two(int n) => n.toString().padLeft(2, '0');
    return '${l.year}-${two(l.month)}-${two(l.day)} ${two(l.hour)}:${two(l.minute)}';
  }
}
