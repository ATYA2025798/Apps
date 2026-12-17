import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';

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
      body: switch (row) {
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(subscriberProvider(id))),
        AsyncData(value: null) => EmptyView(icon: Icons.person_off_rounded, message: t.noResults),
        AsyncData(:final value?) => _Body(sub: value.$1, balance: value.$2, last: last),
        _ => const LoadingList(count: 2),
      },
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
    final metered = sub.billingType == 'metered';
    final canRead = metered && sub.meterId != null;
    final muted = TextStyle(color: Theme.of(context).colorScheme.onSurface.withValues(alpha: .7));
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(balance > 0 ? t.balance : t.credit, style: muted),
                BalanceText(balance, style: const TextStyle(fontSize: 34, fontWeight: FontWeight.w800)),
                if (sub.openBills > 0) Text(t.openBills(sub.openBills), style: muted),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),
        Card(
          child: Column(
            children: [
              ListTile(
                leading: const Icon(Icons.badge_rounded),
                title: Text(sub.accountNo),
                subtitle: Text(
                  '${t.billingType(sub.billingType)}${sub.amperes != null ? ' · ${t.amperes(sub.amperes!)}' : ''} · ${t.status(sub.status)}',
                ),
              ),
              ListTile(leading: const Icon(Icons.share_rounded), title: Text(t.line), subtitle: Text(sub.lineName)),
              if (sub.address != null)
                ListTile(leading: const Icon(Icons.place_rounded), title: Text(t.address), subtitle: Text(sub.address!)),
              if (metered)
                ListTile(
                  leading: const Icon(Icons.speed_rounded),
                  title: Text('${t.meter}: ${sub.meterSerial ?? '-'}'),
                  subtitle: Text(
                    last == null
                        ? t.noReading
                        : '${t.lastReading}: $last kWh${sub.lastReadAt != null ? ' · ${DateFormat('yyyy-MM-dd').format(sub.lastReadAt!.toLocal())}' : ''}',
                  ),
                ),
              if (sub.phone != null)
                ListTile(
                  leading: const Icon(Icons.phone_rounded),
                  title: Text(sub.phone!, textDirection: TextDirection.ltr),
                  trailing: IconButton(
                    tooltip: t.call,
                    icon: const Icon(Icons.call_rounded, color: AppTokens.success),
                    onPressed: () => launchUrl(Uri.parse('tel:${sub.phone}')),
                  ),
                ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        if (metered)
          FilledButton.icon(
            key: const Key('takeReading'),
            onPressed: canRead ? () => context.go('/c/route/sub/${sub.id}/reading') : null,
            icon: const Icon(Icons.photo_camera_rounded),
            label: Text(canRead ? t.takeReading : t.noMeter),
          ),
        const SizedBox(height: 12),
        FilledButton.icon(
          key: const Key('collectPayment'),
          style: FilledButton.styleFrom(backgroundColor: AppTokens.success),
          onPressed: () => context.go('/c/route/sub/${sub.id}/pay'),
          icon: const Icon(Icons.payments_rounded),
          label: Text(t.collectPayment),
        ),
      ],
    );
  }
}
