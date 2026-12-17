import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../data/cart.dart';

Future<void> showCartSheet(BuildContext context) => showModalBottomSheet<void>(
  context: context,
  isScrollControlled: true,
  showDragHandle: true,
  builder: (_) => const FractionallySizedBox(heightFactor: .85, child: CartSheet()),
);

/// Cart lines with +/- (pieces) or weight edit, discount, then "Pay".
class CartSheet extends ConsumerWidget {
  const CartSheet({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final cart = ref.watch(cartProvider);
    final set = ref.read(cartProvider.notifier).set;
    if (cart.isEmpty) {
      return Center(child: Text(t.cartEmpty));
    }
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Row(
            children: [
              Expanded(child: Text(t.cart, style: Theme.of(context).textTheme.titleMedium)),
              TextButton.icon(onPressed: () => set(cart.clear()), icon: const Icon(Icons.delete_sweep_rounded), label: Text(t.clearCart)),
            ],
          ),
        ),
        Expanded(
          child: ListView.separated(
            itemCount: cart.lines.length,
            separatorBuilder: (_, _) => const Divider(),
            itemBuilder: (_, i) => _LineTile(line: cart.lines[i]),
          ),
        ),
        const Divider(),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
          child: Row(
            children: [
              Expanded(child: Text(t.subtotal)),
              MoneyText(cart.subtotalMinor),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Row(
            children: [
              Expanded(
                child: TextButton.icon(
                  style: TextButton.styleFrom(alignment: AlignmentDirectional.centerStart, padding: EdgeInsets.zero),
                  key: const Key('discountButton'),
                  onPressed: () async {
                    final v = await _askDiscount(context, cart.discountMinor);
                    if (v != null) set(ref.read(cartProvider).withDiscount(v));
                  },
                  icon: const Icon(Icons.local_offer_rounded, size: 18),
                  label: Text(t.discount),
                ),
              ),
              MoneyText(-cart.discountMinor),
            ],
          ),
        ),
        SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
            child: FilledButton(
              key: const Key('payButton'),
              onPressed: () {
                Navigator.pop(context);
                context.push('/pos/checkout');
              },
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(t.pay, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                  const SizedBox(width: 12),
                  MoneyText(cart.totalMinor, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }

  Future<int?> _askDiscount(BuildContext context, int current) {
    final t = AppLocalizations.of(context);
    final c = TextEditingController(text: current == 0 ? '' : (current / 100).toStringAsFixed(2));
    return showDialog<int>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(t.discount),
        content: TextField(
          key: const Key('discountField'),
          controller: c,
          autofocus: true,
          textDirection: TextDirection.ltr,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: const InputDecoration(suffixText: '₪'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: Text(t.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, Money.parse(c.text.isEmpty ? '0' : c.text)), child: Text(t.save)),
        ],
      ),
    );
  }
}

class _LineTile extends ConsumerWidget {
  const _LineTile({required this.line});

  final CartLine line;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final cart = ref.watch(cartProvider);
    final set = ref.read(cartProvider.notifier).set;
    return ListTile(
      title: Text(line.name, maxLines: 2, overflow: TextOverflow.ellipsis),
      subtitle: Text(
        '${Qty.display(line.qtyMilli)} ${line.byWeight ? t.kg : ''} × ${Money.format(line.unitPriceMinor)}',
        textDirection: TextDirection.rtl,
      ),
      trailing: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (!line.byWeight) ...[
            IconButton(
              tooltip: t.decrease,
              onPressed: () => set(cart.increment(line.productId, -1)),
              icon: const Icon(Icons.remove_circle_outline_rounded),
            ),
            Text(Qty.display(line.qtyMilli), style: const TextStyle(fontWeight: FontWeight.w800)),
            IconButton(
              key: Key('inc-${line.productId}'),
              tooltip: t.increase,
              onPressed: () => set(cart.increment(line.productId, 1)),
              icon: const Icon(Icons.add_circle_outline_rounded),
            ),
          ] else
            IconButton(tooltip: t.remove, onPressed: () => set(cart.remove(line.productId)), icon: const Icon(Icons.close_rounded)),
          SizedBox(
            width: 84,
            child: MoneyText(line.totalMinor, style: const TextStyle(fontWeight: FontWeight.w700)),
          ),
        ],
      ),
    );
  }
}
