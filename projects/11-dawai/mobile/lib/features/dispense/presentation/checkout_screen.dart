import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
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

  Future<void> _confirm() async {
    final t = AppLocalizations.of(context);
    final cart = ref.read(cartProvider);
    if (cart.needsPrescription && !_prescription) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.prescriptionRequired)));
      return;
    }
    setState(() => _busy = true);
    final online = ref.read(connectivityProvider).value ?? false;
    final uuid = await ref.read(dispenseRepositoryProvider).checkout(cart, paymentMethod: _payment, withPrescription: _prescription, offline: !online);
    ref.read(cartProvider.notifier).set(const Cart());
    if (online) unawaited(ref.read(syncNowProvider)());
    if (mounted) context.go('/s/dispense/receipt/$uuid');
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final cart = ref.watch(cartProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.checkout)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          for (final l in cart.lines)
            Card(
              margin: const EdgeInsets.only(bottom: 12),
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(child: Text('${l.medicine.nameAr} ${l.medicine.strength} × ${l.qty}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16))),
                        MoneyText(l.totalMinor, style: const TextStyle(fontWeight: FontWeight.w700)),
                        IconButton(
                          tooltip: t.remove,
                          onPressed: () => ref.read(cartProvider.notifier).set(cart.remove(l.medicine.id)),
                          icon: const Icon(Icons.delete_outline_rounded),
                        ),
                      ],
                    ),
                    Text(t.fefoNote, style: const TextStyle(color: AppTokens.muted, fontSize: 12)),
                    const SizedBox(height: 6),
                    for (final a in l.fefo.allocations)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Wrap(
                          spacing: 8,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            Text('${t.batch} ${a.batchNo}', textDirection: TextDirection.ltr, style: const TextStyle(fontFamily: 'monospace')),
                            ExpiryChip(a.expiryDate),
                            Text('× ${a.qty}'),
                          ],
                        ),
                      ),
                    if (!l.fefo.complete) Text(t.shortfallWarning(l.fefo.shortfall), style: const TextStyle(color: AppTokens.danger)),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 8),
          Text(t.paymentMethod, style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: 8),
          SegmentedButton<String>(
            segments: [
              ButtonSegment(value: 'cash', label: Text(t.payCash), icon: const Icon(Icons.payments_rounded)),
              ButtonSegment(value: 'app', label: Text(t.payApp), icon: const Icon(Icons.phone_iphone_rounded)),
              ButtonSegment(value: 'insurance', label: Text(t.payInsurance), icon: const Icon(Icons.health_and_safety_rounded)),
            ],
            selected: {_payment},
            onSelectionChanged: (s) => setState(() => _payment = s.first),
          ),
          const SizedBox(height: 8),
          SwitchListTile(
            key: const Key('prescriptionSwitch'),
            contentPadding: EdgeInsets.zero,
            value: _prescription,
            onChanged: (v) => setState(() => _prescription = v),
            title: Text(t.withPrescription),
            subtitle: cart.needsPrescription ? Text(t.prescriptionRequired, style: const TextStyle(color: AppTokens.warning)) : null,
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Text(t.total, style: Theme.of(context).textTheme.titleMedium),
              const Spacer(),
              MoneyText(cart.totalMinor, style: Theme.of(context).textTheme.headlineSmall),
            ],
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton.icon(
            key: const Key('confirmDispense'),
            onPressed: _busy || cart.isEmpty ? null : _confirm,
            icon: const Icon(Icons.check_rounded),
            label: Text(t.confirmDispense),
          ),
        ),
      ),
    );
  }
}
