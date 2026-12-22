import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/pack_scene.dart';
import '../../../core/util/money.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/theme/app_theme.dart';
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
    final c = context.ui;
    return Scaffold(
      appBar: ref.watch(_receiptProvider(id)).value == null ? AppBar(title: Text(t.receipt)) : null,
      body: switch (ref.watch(_receiptProvider(id))) {
        AsyncValue(:final value?) => _body(context, t, c, value),
        AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(_receiptProvider(id))),
        AsyncData() => EmptyView(icon: Icons.receipt_long_rounded, message: t.errorGeneric),
        _ => const LoadingList(),
      },
      bottomNavigationBar: ActionDock(
        children: [FilledButton(key: const Key('newDispense'), onPressed: () => context.go('/s/dispense'), child: Text(t.newDispense))],
      ),
    );
  }

  Widget _body(BuildContext context, AppLocalizations t, UiColors c, Receipt r) {
    final items = (jsonDecode(r.itemsJson) as List).cast<Map<String, dynamic>>();
    final boxes = [
      for (final i in items)
        for (var n = 0; n < (i['qty'] as int); n++) Pill(soon: expiryBand(i['expiry'] as String? ?? '') == ExpiryBand.d30),
    ].take(14).toList();
    return Column(
      children: [
        Stage(
          title: t.dispenseSaved,
          note: r.number == null ? t.waitingForSync : ltr(r.number!),
          scene: PackScene([for (var i = 0; i < (boxes.length > 7 ? 14 : 7); i++) i < boxes.length ? boxes[i] : null], leaving: true),
          sceneHeight: 130,
          footer: StageFigure(Money.format(r.totalMinor), t.total),
        ),
        Expanded(
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (r.hasConflict) ...[Notice(t.conflictNotice, icon: Icons.error_outline_rounded, color: c.bad), const SizedBox(height: 12)],
              Sheet(
                children: [
                  for (final i in items)
                    SheetRow(
                      title: dose('${i['name']}'),
                      facts: joinFacts('، ', [
                        t.packsN(i['qty'] as int),
                        if (i['batch_no'] != null) '${t.batch} ${ltr('${i['batch_no']}')}',
                      ]),
                      below: i['expiry'] == null ? null : LifeLine('${i['expiry']}'),
                      trailing: MoneyText((i['price'] as int) * (i['qty'] as int), style: UiType.amount.copyWith(color: c.ink)),
                    ),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }
}
