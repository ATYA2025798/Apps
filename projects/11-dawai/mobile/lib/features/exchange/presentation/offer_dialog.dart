import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/state_views.dart';

/// Offer part of a batch on the exchange board (online).
Future<void> showOfferDialog(BuildContext context, WidgetRef ref, BatchRow b, Medicine? m) async {
  final t = AppLocalizations.of(context);
  final qty = TextEditingController(text: '${b.quantity - b.reservedQty}');
  final price = TextEditingController(text: (b.purchasePriceMinor / 100).toStringAsFixed(2));
  var reason = expiryBand(b.expiryDate) == ExpiryBand.ok ? 'surplus' : 'near_expiry';
  final form = GlobalKey<FormState>();
  final ok = await showDialog<bool>(
    context: context,
    builder: (context) => StatefulBuilder(
      builder: (context, setState) => AlertDialog(
        title: Text(t.offerForExchange),
        content: Form(
          key: form,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(joinFacts('، ', [if (m != null) dose('${m.nameAr} ${m.strength}'), '${t.batch} ${ltr(b.batchNo)}'])),
              const SizedBox(height: 12),
              TextFormField(
                key: const Key('offerQty'),
                controller: qty,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(labelText: t.quantityPacks),
                validator: (v) {
                  final n = int.tryParse(normalizeDigits(v ?? '')) ?? 0;
                  return n < 1 || n > b.quantity - b.reservedQty ? t.invalidQuantity : null;
                },
              ),
              const SizedBox(height: 12),
              TextFormField(
                key: const Key('offerPrice'),
                controller: price,
                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                decoration: InputDecoration(labelText: t.offerPrice, suffixText: '₪'),
                validator: (v) => Money.parse(v ?? '') == null ? t.invalidAmount : null,
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: reason,
                decoration: InputDecoration(labelText: t.reason),
                items: [
                  DropdownMenuItem(value: 'near_expiry', child: Text(t.reasonNearExpiry)),
                  DropdownMenuItem(value: 'surplus', child: Text(t.reasonSurplus)),
                ],
                onChanged: (v) => setState(() => reason = v ?? reason),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(t.cancel)),
          FilledButton(
            key: const Key('publishOffer'),
            onPressed: () {
              if (form.currentState!.validate()) Navigator.pop(context, true);
            },
            child: Text(t.publish),
          ),
        ],
      ),
    ),
  );
  if (ok != true || !context.mounted) return;
  try {
    await ref
        .read(exchangeRepositoryProvider)
        .createOffer(batchId: b.id, quantity: int.parse(normalizeDigits(qty.text)), priceMinor: Money.parse(price.text)!, reason: reason);
    if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.offerPublished)));
  } catch (e) {
    if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
  }
}
