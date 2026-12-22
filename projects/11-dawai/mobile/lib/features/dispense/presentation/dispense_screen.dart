import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/pack_scene.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/scanner_screen.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import 'checkout_screen.dart' show pocketsOf;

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
    final c = context.ui;
    final list = ref.watch(_stockedProvider);
    final cart = ref.watch(cartProvider);
    return Scaffold(
      body: LayoutBuilder(
        builder: (context, box) => Column(
          children: [
            Stage(
              title: t.tabDispense,
              note: t.cartHint,
              actions: const [SyncBadge()],
              // The keyboard leaves no room for it.
              scene: box.maxHeight < 560 ? null : PackScene(pocketsOf(cart)),
              sceneHeight: cart.packs > 14 ? 170 : 116,
            ),
            const OfflineBanner(),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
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
                    style: IconButton.styleFrom(
                      minimumSize: const Size(56, 56),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppTheme.control)),
                    ),
                    onPressed: () => _scan(context, ref),
                    icon: const Icon(Icons.qr_code_scanner_rounded),
                  ),
                ],
              ),
            ),
            Divider(color: c.line),
            Expanded(
              child: switch (list) {
                AsyncValue(:final value?) when value.isEmpty => EmptyView(
                  icon: Icons.medication_outlined,
                  message: ref.watch(_queryProvider).trim().isEmpty ? t.noLocalCatalog : t.noResults,
                ),
                AsyncValue(:final value?) => ListView.separated(
                  padding: EdgeInsets.zero,
                  itemCount: value.length,
                  separatorBuilder: (_, _) => const Divider(),
                  itemBuilder: (context, i) => _MedicineRow(
                    value[i],
                    inCart: cart.qtyOf(value[i].medicine.id),
                    onStep: (delta) => _add(context, ref, value[i].medicine, value[i].available, delta: delta),
                  ),
                ),
                AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(_stockedProvider)),
                _ => const LoadingList(),
              },
            ),
          ],
        ),
      ),
      bottomNavigationBar: cart.isEmpty
          ? null
          : ActionDock(
              children: [
                FilledButton(
                  key: const Key('checkoutFab'),
                  onPressed: () => context.push('/s/dispense/checkout'),
                  child: Row(children: [Text(t.checkout), const Spacer(), MoneyText(cart.totalMinor)]),
                ),
              ],
            ),
    );
  }
}

class _MedicineRow extends StatelessWidget {
  const _MedicineRow(this.stock, {required this.inCart, required this.onStep});

  final StockedMedicine stock;
  final int inCart;
  final void Function(int delta) onStep;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final m = stock.medicine;
    final has = stock.available > 0;
    return Material(
      color: inCart > 0 ? c.select : c.card,
      child: SheetRow(
        key: Key('med-${m.id}'),
        onTap: has ? () => onStep(1) : null,
        title: dose('${m.nameAr} ${m.strength}'),
        facts: joinFacts('، ', [
          m.ingredientNameAr ?? m.ingredientName,
          m.formLabel ?? m.form,
          t.availableN(stock.available),
          if (m.prescriptionOnly) t.prescriptionOnly,
        ]),
        below: stock.nearestExpiry == null ? null : LifeLine(stock.nearestExpiry!, showDate: false),
        trailing: inCart > 0
            ? Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  IconButton(
                    tooltip: t.less,
                    onPressed: () => onStep(-1),
                    icon: Icon(Icons.remove_rounded, color: c.link),
                  ),
                  ConstrainedBox(
                    constraints: const BoxConstraints(minWidth: 22),
                    child: Text(
                      '$inCart',
                      textAlign: TextAlign.center,
                      style: UiType.amount.copyWith(fontSize: 18, color: c.ink),
                    ),
                  ),
                  IconButton(
                    tooltip: t.more,
                    onPressed: () => onStep(1),
                    icon: Icon(Icons.add_rounded, color: c.link),
                  ),
                ],
              )
            : (has ? Icon(Icons.add_rounded, color: c.mute) : null),
      ),
    );
  }
}
