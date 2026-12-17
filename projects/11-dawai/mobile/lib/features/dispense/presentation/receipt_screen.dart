import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';

final _receiptProvider = StreamProvider.family<Receipt?, String>(
  (ref, id) => (ref.watch(dbProvider).select(ref.watch(dbProvider).receipts)..where((r) => r.clientUuid.equals(id))).watchSingleOrNull(),
);

class ReceiptScreen extends ConsumerWidget {
  const ReceiptScreen({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final r = ref.watch(_receiptProvider(id));
    return Scaffold(
      appBar: AppBar(title: Text(t.receipt)),
      body: switch (r) {
        AsyncValue(:final value?) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            const Icon(Icons.check_circle_rounded, color: AppTokens.success, size: 64),
            const SizedBox(height: 8),
            Text(t.dispenseSaved, textAlign: TextAlign.center, style: Theme.of(context).textTheme.titleMedium),
            Text(value.number ?? t.waitingForSync, textAlign: TextAlign.center, style: const TextStyle(color: AppTokens.muted)),
            if (value.hasConflict)
              Padding(padding: const EdgeInsets.only(top: 8), child: Text(t.conflictNotice, textAlign: TextAlign.center, style: const TextStyle(color: AppTokens.danger))),
            const SizedBox(height: 16),
            for (final i in (jsonDecode(value.itemsJson) as List).cast<Map<String, dynamic>>())
              ListTile(
                dense: true,
                title: Text('${i['name']} × ${i['qty']}'),
                subtitle: i['batch_no'] == null ? null : Text('${t.batch} ${i['batch_no']} · ${i['expiry']}'),
                trailing: MoneyText((i['price'] as int) * (i['qty'] as int)),
              ),
            const Divider(),
            ListTile(title: Text(t.total, style: const TextStyle(fontWeight: FontWeight.w700)), trailing: MoneyText(value.totalMinor, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18))),
          ],
        ),
        AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(_receiptProvider(id))),
        AsyncData() => EmptyView(icon: Icons.receipt_long_rounded, message: t.errorGeneric),
        _ => const LoadingList(),
      },
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton.icon(key: const Key('newDispense'), onPressed: () => context.go('/s/dispense'), icon: const Icon(Icons.add_rounded), label: Text(t.newDispense)),
        ),
      ),
    );
  }
}
