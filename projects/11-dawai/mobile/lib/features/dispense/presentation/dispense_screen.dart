import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/scanner_screen.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';

final _queryProvider = NotifierProvider<_Query, String>(_Query.new);

class _Query extends Notifier<String> {
  @override
  String build() => '';

  void set(String v) => state = v;
}

final _stockedProvider = StreamProvider<List<StockedMedicine>>((ref) {
  final q = ref.watch(_queryProvider);
  return ref.watch(dbProvider).watchStocked(query: q);
});

/// Point of dispensing: search the local catalogue or scan the box, tap to add; FEFO is automatic. Works offline.
class DispenseScreen extends ConsumerWidget {
  const DispenseScreen({super.key});

  Future<void> _add(BuildContext context, WidgetRef ref, Medicine m, int available, {int delta = 1}) async {
    final t = AppLocalizations.of(context);
    final cart = ref.read(cartProvider);
    final qty = cart.qtyOf(m.id) + delta;
    if (qty > available) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.notEnoughLocal(available))));
      return;
    }
    final line = await ref.read(dispenseRepositoryProvider).line(m, qty);
    ref.read(cartProvider.notifier).set(ref.read(cartProvider).put(line));
  }

  Future<void> _scan(BuildContext context, WidgetRef ref) async {
    final t = AppLocalizations.of(context);
    final code = await scanBarcode(context);
    if (code == null || !context.mounted) return;
    final m = await ref.read(dbProvider).medicineByBarcode(code);
    if (!context.mounted) return;
    if (m == null) {
      unawaited(HapticFeedback.heavyImpact());
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.barcodeUnknown(code))));
      return;
    }
    final stock = await ref.read(dbProvider).sellableByMedicine();
    if (!context.mounted) return;
    await _add(context, ref, m, stock[m.id]?.$1 ?? 0);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final list = ref.watch(_stockedProvider);
    final cart = ref.watch(cartProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.tabDispense), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    key: const Key('dispenseSearch'),
                    onChanged: ref.read(_queryProvider.notifier).set,
                    decoration: InputDecoration(hintText: t.searchMedicineHint, prefixIcon: const Icon(Icons.search_rounded)),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton.filled(
                  key: const Key('scanButton'),
                  tooltip: t.scanBarcode,
                  style: IconButton.styleFrom(minimumSize: const Size(56, 56)),
                  onPressed: () => _scan(context, ref),
                  icon: const Icon(Icons.qr_code_scanner_rounded),
                ),
              ],
            ),
          ),
          Expanded(
            child: switch (list) {
              AsyncValue(:final value?) when value.isEmpty => EmptyView(icon: Icons.medication_rounded, message: t.noLocalCatalog),
              AsyncValue(:final value?) => ListView.separated(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
                itemCount: value.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (context, i) {
                  final s = value[i];
                  final inCart = cart.qtyOf(s.medicine.id);
                  return Card(
                    child: ListTile(
                      key: Key('med-${s.medicine.id}'),
                      enabled: s.available > 0,
                      onTap: s.available > 0 ? () => _add(context, ref, s.medicine, s.available) : null,
                      title: Text('${s.medicine.nameAr} ${s.medicine.strength}', style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('${s.medicine.ingredientNameAr ?? s.medicine.ingredientName ?? ''} · ${s.medicine.formLabel ?? s.medicine.form}'),
                          const SizedBox(height: 4),
                          Wrap(
                            spacing: 6,
                            runSpacing: 4,
                            children: [
                              Text(t.inStockN(s.available), style: TextStyle(color: s.available > 0 ? AppTokens.success : AppTokens.muted, fontWeight: FontWeight.w600)),
                              if (s.nearestExpiry != null) ExpiryChip(s.nearestExpiry!),
                              if (s.medicine.prescriptionOnly) Text('℞ ${t.prescriptionOnly}', style: const TextStyle(color: AppTokens.warning)),
                            ],
                          ),
                        ],
                      ),
                      trailing: inCart > 0
                          ? Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                IconButton(tooltip: t.less, onPressed: () => _add(context, ref, s.medicine, s.available, delta: -1), icon: const Icon(Icons.remove_circle_outline_rounded)),
                                Text('$inCart', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
                                IconButton(tooltip: t.more, onPressed: () => _add(context, ref, s.medicine, s.available), icon: const Icon(Icons.add_circle_rounded)),
                              ],
                            )
                          : const Icon(Icons.add_rounded),
                    ),
                  );
                },
              ),
              AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(_stockedProvider)),
              _ => const LoadingList(),
            },
          ),
        ],
      ),
      floatingActionButton: cart.isEmpty
          ? null
          : FloatingActionButton.extended(
              key: const Key('checkoutFab'),
              onPressed: () => context.push('/s/dispense/checkout'),
              icon: const Icon(Icons.shopping_bag_rounded),
              label: Row(children: [Text('${t.checkout} · ${cart.packs}  '), MoneyText(cart.totalMinor, style: const TextStyle(fontWeight: FontWeight.w800))]),
            ),
    );
  }
}
