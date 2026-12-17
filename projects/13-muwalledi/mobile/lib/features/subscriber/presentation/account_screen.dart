import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import 'bill_card.dart';
import 'providers.dart';

/// «رصيدي وآخر فاتورة».
class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final a = ref.watch(accountProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.accountTitle),
        actions: [
          IconButton(tooltip: t.settings, onPressed: () => context.go('/s/schedule/more'), icon: const Icon(Icons.settings_rounded)),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(accountProvider.future),
        child: switch (a) {
          AsyncData(:final value) => ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Card(
                color: AppTokens.primary,
                child: Padding(
                  padding: const EdgeInsets.all(20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('${value['name']} · ${value['account_no']}', style: const TextStyle(color: Colors.white)),
                      const SizedBox(height: 8),
                      Text((value['balance_minor'] as int) > 0 ? t.youOwe : t.youHaveCredit, style: const TextStyle(color: Colors.white70)),
                      Text(
                        Money.format((value['balance_minor'] as int).abs()),
                        key: const Key('myBalance'),
                        textDirection: TextDirection.ltr,
                        style: const TextStyle(color: AppTokens.accent, fontSize: 38, fontWeight: FontWeight.w800),
                      ),
                      Text(
                        '${t.billingType(value['billing_type'] as String)} · ${t.status(value['status'] as String)} · ${value['power_source'] ?? ''}',
                        style: const TextStyle(color: Colors.white),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 12),
              if (value['last_payment'] != null)
                Builder(
                  builder: (_) {
                    final p = (value['last_payment'] as Map).cast<String, dynamic>();
                    return ListTile(
                      leading: const Icon(Icons.payments_rounded, color: AppTokens.success),
                      title: Text(
                        t.lastPayment(
                          Money.format(p['amount_minor'] as int),
                          DateFormat('yyyy-MM-dd').format(DateTime.parse(p['paid_at'] as String).toLocal()),
                        ),
                      ),
                      subtitle: Text(p['receipt_no'] as String? ?? ''),
                    );
                  },
                ),
              if (value['last_bill'] != null) ...[
                Text(t.lastBill, style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: 8),
                BillCard(bill: (value['last_bill'] as Map).cast<String, dynamic>()),
              ],
            ],
          ),
          AsyncError(:final error) => ListView(
            children: [
              const SizedBox(height: 60),
              ErrorView(error: error, onRetry: () => ref.invalidate(accountProvider)),
            ],
          ),
          _ => const LoadingList(count: 2),
        },
      ),
    );
  }
}

class BalanceLine extends StatelessWidget {
  const BalanceLine(this.minor, {super.key});

  final int minor;

  @override
  Widget build(BuildContext context) => BalanceText(minor);
}
