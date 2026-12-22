import 'package:flutter/services.dart' show SystemUiOverlayStyle;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import 'bill_card.dart';
import 'power_stage.dart';
import 'providers.dart';

/// «حسابي»: is there electricity now, what do I owe, and what was the last bill.
class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final a = ref.watch(accountProvider);
    final settings = IconButton(
      tooltip: t.settings,
      color: Colors.white,
      onPressed: () => context.go('/s/schedule/more'),
      icon: const Icon(Icons.settings_rounded),
    );
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        body: RefreshIndicator(
          onRefresh: () {
            ref.invalidate(scheduleProvider);
            return ref.refresh(accountProvider.future);
          },
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              PowerStage(connected: a.hasValue ? a.value!['status'] == 'active' : null, action: settings),
              switch (a) {
                AsyncData(:final value) => _Account(value),
                AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(accountProvider)),
                _ => const Padding(
                  padding: EdgeInsets.all(48),
                  child: Center(child: CircularProgressIndicator()),
                ),
              },
            ],
          ),
        ),
      ),
    );
  }
}

class _Account extends StatelessWidget {
  const _Account(this.value);

  final Map<String, dynamic> value;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    final balance = value['balance_minor'] as int;
    final status = value['status'] as String;
    final paid = (value['last_payment'] as Map?)?.cast<String, dynamic>();
    final bill = (value['last_bill'] as Map?)?.cast<String, dynamic>();
    return Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Sheet(
            children: [
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      balance > 0
                          ? t.youOwe
                          : balance < 0
                          ? t.youHaveCredit
                          : t.balance,
                      style: TextStyle(color: c.mute),
                    ),
                    Text(
                      Money.format(balance.abs()),
                      key: const Key('myBalance'),
                      textDirection: TextDirection.ltr,
                      style: MwType.figure.copyWith(fontSize: 38, color: balance > 0 ? c.ink : c.good),
                    ),
                  ],
                ),
              ),
              if (paid != null)
                ListTile(
                  title: Text(t.lastPaymentTitle),
                  subtitle: Text(DateFormat('yyyy-MM-dd').format(DateTime.parse(paid['paid_at'] as String).toLocal())),
                  trailing: Text(
                    Money.format(paid['amount_minor'] as int),
                    textDirection: TextDirection.ltr,
                    style: MwType.amount.copyWith(color: c.good),
                  ),
                ),
            ],
          ),
          if (bill != null) ...[
            const SizedBox(height: 16),
            Sheet(
              title: t.lastBill,
              children: [BillRow(bill: bill)],
            ),
          ],
          const SizedBox(height: 16),
          Sheet(
            title: t.subscription,
            children: [
              Fact(t.subscriberNo, value['account_no'] as String, ltr: true),
              Fact(t.state, '', trailing: StateWord(t.status(status), status == 'active' ? c.good : c.bad)),
              if (value['power_source'] != null) Fact(t.source, value['power_source'] as String),
            ],
          ),
        ],
      ),
    );
  }
}
