import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';

final subscriberProvider = StreamProvider.family<(RouteSubscriber, int)?, int>((ref, id) {
  final db = ref.watch(dbProvider);
  return db.watchRoute().map((rows) => rows.where((r) => r.$1.id == id).firstOrNull);
});

final lastKnownProvider = StreamProvider.family<int?, int>((ref, id) {
  final db = ref.watch(dbProvider);
  return db.watchRoute().asyncMap((_) => db.lastKnownValue(id));
});

/// «بطاقة المشترك»: balance (with pending local payments), last reading, and the two field actions.
class SubscriberScreen extends ConsumerWidget {
  const SubscriberScreen({super.key, required this.id});

  final int id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final row = ref.watch(subscriberProvider(id));
    final last = ref.watch(lastKnownProvider(id)).value;
    return Scaffold(
      appBar: AppBar(title: Text(row.value?.$1.name ?? '')),
      bottomNavigationBar: row.value == null ? null : _Actions(sub: row.value!.$1),
      body: switch (row) {
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(subscriberProvider(id))),
        AsyncData(value: null) => EmptyView(icon: Icons.person_off_rounded, message: t.noResults),
        AsyncData(:final value?) => _Body(sub: value.$1, balance: value.$2, last: last),
        _ => const LoadingList(count: 2),
      },
    );
  }
}

class _Actions extends StatelessWidget {
  const _Actions({required this.sub});

  final RouteSubscriber sub;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final metered = sub.billingType == 'metered';
    final canRead = metered && sub.meterId != null;
    return ActionDock(
      children: [
        if (metered)
          OutlinedButton(
            key: const Key('takeReading'),
            onPressed: canRead ? () => context.go('/c/route/sub/${sub.id}/reading') : null,
            child: Text(t.takeReading, textAlign: TextAlign.center),
          ),
        FilledButton(
          key: const Key('collectPayment'),
          onPressed: () => context.go('/c/route/sub/${sub.id}/pay'),
          child: Text(t.collectPayment, textAlign: TextAlign.center),
        ),
      ],
    );
  }
}

class _Body extends StatelessWidget {
  const _Body({required this.sub, required this.balance, required this.last});

  final RouteSubscriber sub;
  final int balance;
  final int? last;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    final metered = sub.billingType == 'metered';
    final muted = TextStyle(color: c.mute, fontSize: 14);
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Sheet(
          children: [
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(balance < 0 ? t.credit : t.balance, style: muted),
                  BalanceText(balance, style: MwType.figure, word: false),
                  if (sub.openBills > 0) Text(t.openBills(sub.openBills), style: muted),
                ],
              ),
            ),
            if (metered) ...[
              Fact(t.lastReading, last == null ? t.noReading : '$last kWh', ltr: last != null),
              if (last != null && sub.lastReadAt != null)
                Fact(t.date, DateFormat('yyyy-MM-dd').format(sub.lastReadAt!.toLocal()), ltr: true),
            ],
          ],
        ),
        const SizedBox(height: 16),
        Sheet(
          children: [
            Fact(t.subscriberNo, sub.accountNo, ltr: true),
            Fact(t.subscription, sub.amperes != null ? t.amperes(sub.amperes!) : t.billingType(sub.billingType)),
            Fact(t.state, '', trailing: StateWord(t.status(sub.status), sub.status == 'active' ? c.good : c.bad)),
            Fact(t.line, sub.lineName),
            if (sub.address != null) Fact(t.address, sub.address!),
            if (metered) Fact(t.meter, sub.meterSerial ?? t.noMeter, ltr: sub.meterSerial != null),
            if (sub.phone != null)
              Fact(
                t.phone,
                sub.phone!,
                ltr: true,
                trailing: IconButton(
                  tooltip: t.call,
                  icon: Icon(Icons.call_rounded, color: Theme.of(context).colorScheme.primary),
                  onPressed: () => launchUrl(Uri.parse('tel:${sub.phone}')),
                ),
              ),
          ],
        ),
      ],
    );
  }
}
