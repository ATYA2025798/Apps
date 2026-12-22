import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/book.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/debts_repository.dart';

final _customer = StreamProvider.autoDispose.family<(Customer, int)?, String>((ref, key) {
  final db = ref.watch(dbProvider);
  // re-emits when the outbox changes too (pending payments)
  return db.watchCustomers().map((rows) => rows.where((r) => r.$1.key == key).firstOrNull);
});

final _statement = FutureProvider.autoDispose.family<({int balance, List<StatementEntry> entries}), int>(
  (ref, serverId) {
    reloadAfterSync(ref);
    return ref.read(debtsRepositoryProvider).statement(serverId);
  },
);

/// One customer: balance, pay, WhatsApp statement, and the ledger lines (online).
class CustomerScreen extends ConsumerWidget {
  const CustomerScreen({super.key, required this.customerKey});

  final String customerKey;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final v = ref.watch(_customer(customerKey));
    final c = v.value?.$1;
    return Scaffold(
      bottomNavigationBar: c == null
          ? null
          : ActionDock(
              children: [
                FilledButton(key: const Key('recordPayment'), onPressed: () => _pay(context, ref, c), child: Text(t.recordPayment)),
                OutlinedButton(
                  key: const Key('whatsapp'),
                  onPressed: c.whatsappUrl == null ? null : () => _whatsapp(context, ref, c),
                  child: Text(t.whatsapp),
                ),
              ],
            ),
      body: v.when(
        loading: () => const SafeArea(child: LoadingList(count: 2)),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_customer(customerKey))),
        data: (row) {
          if (row == null) {
            return Scaffold(
              appBar: AppBar(title: Text(t.customer)),
              body: EmptyView(icon: Icons.person_off_rounded, message: t.notFound),
            );
          }
          final (c, bal) = row;
          return RefreshIndicator(
            onRefresh: () async {
              await ref.read(syncNowProvider)();
              if (c.serverId != null) ref.invalidate(_statement(c.serverId!));
            },
            child: ListView(
              padding: EdgeInsets.zero,
              children: [
                Stage(
                  back: true,
                  title: c.name,
                  note: c.phone == null ? null : ltr(c.phone!),
                  actions: const [SyncBadge()],
                  footer: ColoredBox(
                    color: UiColors.stage,
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(20, 8, 20, 18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(
                            bal > 0 ? t.owes : (bal < 0 ? t.inCredit : t.settled),
                            style: const TextStyle(fontSize: 14, color: UiColors.nightText),
                          ),
                          Align(
                            alignment: AlignmentDirectional.centerStart,
                            child: MoneyText(bal.abs(), style: UiType.figure.copyWith(fontSize: 40, height: 1.2, color: Colors.white)),
                          ),
                          if (c.creditLimitMinor != null) ...[
                            const SizedBox(height: 10),
                            CreditBar(balance: bal, limit: c.creditLimitMinor!, onNight: true),
                          ],
                        ],
                      ),
                    ),
                  ),
                ),
                const OfflineBanner(),
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      if (c.whatsappUrl == null)
                        Padding(
                          padding: const EdgeInsets.only(bottom: 14),
                          child: Text(
                            c.phone == null ? t.noPhoneForWhatsapp : t.whatsappAfterSync,
                            style: UiType.label.copyWith(color: context.ui.mute),
                          ),
                        ),
                      if (c.serverId == null)
                        EmptyView(icon: Icons.cloud_upload_rounded, message: t.notSyncedYet)
                      else
                        _StatementList(serverId: c.serverId!),
                    ],
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  /// The message text (with the balance) is written by the server, so what was just recorded here must reach it first:
  /// a customer who paid a minute ago must not receive the old balance.
  Future<void> _whatsapp(BuildContext context, WidgetRef ref, Customer c) async {
    final t = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final db = ref.read(dbProvider);
    if ((await db.pendingEffects()).containsKey(c.key)) {
      await ref.read(syncNowProvider)();
      if ((await db.pendingEffects()).containsKey(c.key)) {
        messenger.showSnackBar(SnackBar(content: Text(t.whatsappNeedsSync)));
        return;
      }
    }
    final url = (await db.customerByKey(c.key))?.whatsappUrl ?? c.whatsappUrl!;
    await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
  }

  Future<void> _pay(BuildContext context, WidgetRef ref, Customer c) async {
    final t = AppLocalizations.of(context);
    final balance = await ref.read(dbProvider).effectiveBalance(c);
    if (!context.mounted) return;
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
                if (ils != null && ils > 0)
                  Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Text(
                      ils > balance
                          ? t.paymentOverDebt(amountIn(balance > 0 ? balance : 0), amountIn(ils - balance))
                          : t.balanceAfter(amountIn(balance - ils)),
                      key: const Key('balanceAfterPayment'),
                      style: TextStyle(color: ils > balance ? ctx.ui.bad : ctx.ui.mute),
                    ),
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
          : BookPage(
              title: t.statement,
              children: [
                for (final e in st.entries)
                  BookLine(
                    title: joinFacts(' ', [if (e.isReversal) t.reversal, _type(t, e.type), e.saleNumber]),
                    facts: ltr(_date(e.occurredAt)),
                    value: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Text(
                          '${e.amountMinor > 0 ? '+' : ''}${Money.format(e.amountMinor)}',
                          textDirection: TextDirection.ltr,
                          style: UiType.amount.copyWith(color: e.amountMinor > 0 ? context.ui.ink : context.ui.good),
                        ),
                        Text(t.balanceAfter(amountIn(e.balanceAfterMinor)), style: UiType.label.copyWith(color: context.ui.mute)),
                      ],
                    ),
                  ),
              ],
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
