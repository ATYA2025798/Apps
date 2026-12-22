import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/pack_scene.dart';
import '../../../core/util/money.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/money_text.dart';
import '../data/fefo.dart';

/// Shows the automatic FEFO allocation per line (which batch, which expiry) before confirming.
class CheckoutScreen extends ConsumerStatefulWidget {
  const CheckoutScreen({super.key});

  @override
  ConsumerState<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends ConsumerState<CheckoutScreen> {
  String _payment = 'cash';
  bool _prescription = false;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _refreshStock());
  }

  /// The cart may be older than the stock (a sync brought a colleague's sales, midnight passed): show the batches and
  /// prices of now before confirming.
  Future<void> _refreshStock() async {
    final repo = ref.read(dispenseRepositoryProvider);
    var cart = ref.read(cartProvider);
    final lines = [for (final l in cart.lines) await repo.line(l.medicine, l.qty)];
    if (mounted && identical(cart, ref.read(cartProvider))) ref.read(cartProvider.notifier).set(Cart(lines));
  }

  Future<void> _confirm() async {
    final t = AppLocalizations.of(context);
    final cart = ref.read(cartProvider);
    if (cart.needsPrescription && !_prescription) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.prescriptionRequired)));
      return;
    }
    setState(() => _busy = true);
    final online = ref.read(connectivityProvider).value ?? false;
    final uuid = await ref.read(dispenseRepositoryProvider).checkout(cart, paymentMethod: _payment, withPrescription: _prescription);
    ref.read(cartProvider.notifier).set(const Cart());
    if (online) unawaited(ref.read(syncNowProvider)());
    if (mounted) context.go('/s/dispense/receipt/$uuid');
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final cart = ref.watch(cartProvider);
    return Scaffold(
      body: Column(
        children: [
          Stage(
            title: t.checkout,
            note: t.fefoNote,
            back: true,
            scene: PackScene(pocketsOf(cart)),
            sceneHeight: cart.packs > 14 ? 190 : 130,
            footer: StageFigures([StageFigure(Money.format(cart.totalMinor), t.total), StageFigure('${cart.packs}', t.quantityPacks)]),
          ),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                for (final l in cart.lines) ...[
                  Sheet(
                    children: [
                      SheetRow(
                        title: dose('${l.medicine.nameAr} ${l.medicine.strength}'),
                        facts: joinFacts('، ', [t.packsN(l.qty), if (l.medicine.prescriptionOnly) t.prescriptionOnly]),
                        trailing: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            MoneyText(l.totalMinor, style: UiType.amount.copyWith(color: c.ink)),
                            IconButton(
                              tooltip: t.remove,
                              onPressed: () => ref.read(cartProvider.notifier).set(cart.remove(l.medicine.id)),
                              icon: Icon(Icons.close_rounded, color: c.mute),
                            ),
                          ],
                        ),
                      ),
                      for (final a in l.fefo.allocations)
                        Padding(
                          padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Expanded(
                                    child: Text('${t.batch} ${ltr(a.batchNo)}', style: UiType.label.copyWith(color: c.text)),
                                  ),
                                  Text(
                                    t.packsN(a.qty),
                                    style: UiType.label.copyWith(color: c.ink, fontWeight: FontWeight.w600),
                                  ),
                                ],
                              ),
                              LifeLine(a.expiryDate),
                            ],
                          ),
                        ),
                      if (!l.fefo.complete)
                        Padding(
                          padding: const EdgeInsets.all(12),
                          child: Notice(t.shortfallWarning(l.fefo.shortfall), icon: Icons.error_outline_rounded, color: c.bad),
                        ),
                    ],
                  ),
                  const SizedBox(height: 12),
                ],
                Sheet(
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(t.paymentMethod, style: TextStyle(fontSize: 14, color: c.mute)),
                          const SizedBox(height: 8),
                          SegmentedButton<String>(
                            showSelectedIcon: false,
                            segments: [
                              ButtonSegment(value: 'cash', label: Text(t.payCash)),
                              ButtonSegment(value: 'app', label: Text(t.payApp)),
                              ButtonSegment(value: 'insurance', label: Text(t.payInsurance)),
                            ],
                            selected: {_payment},
                            onSelectionChanged: (s) => setState(() => _payment = s.first),
                          ),
                        ],
                      ),
                    ),
                    SwitchListTile(
                      key: const Key('prescriptionSwitch'),
                      value: _prescription,
                      onChanged: (v) => setState(() => _prescription = v),
                      title: Text(t.withPrescription),
                      subtitle: cart.needsPrescription && !_prescription
                          ? Text(t.prescriptionRequired, style: TextStyle(color: c.bad))
                          : null,
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: ActionDock(
        children: [
          FilledButton(
            key: const Key('confirmDispense'),
            onPressed: _busy || cart.isEmpty ? null : _confirm,
            child: Text(t.confirmDispense),
          ),
        ],
      ),
    );
  }
}

/// The cart as a pack: one capsule per box, amber when its batch expires within 30 days. Shows the first 28 boxes.
List<Pill?> pocketsOf(Cart cart) {
  final boxes = [
    for (final l in cart.lines)
      for (final a in l.fefo.allocations)
        for (var i = 0; i < a.qty; i++) Pill(soon: expiryBand(a.expiryDate) == ExpiryBand.d30),
  ].take(28).toList();
  final rows = boxes.length <= 7 ? 1 : (boxes.length / 7).ceil();
  return [for (var i = 0; i < rows * 7; i++) i < boxes.length ? boxes[i] : null];
}
