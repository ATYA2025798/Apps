import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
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
    final c = context.ui;
    return Column(
      children: [
        Padding(
          padding: const EdgeInsetsDirectional.fromSTEB(16, 0, 8, 4),
          child: Row(
            children: [
              Expanded(child: Text(t.cart, style: Theme.of(context).textTheme.titleMedium)),
              TextButton(
                style: TextButton.styleFrom(foregroundColor: c.bad),
                onPressed: () => set(cart.clear()),
                child: Text(t.clearCart),
              ),
            ],
          ),
        ),
        Divider(color: c.line),
        Expanded(
          child: ListView.separated(
            itemCount: cart.lines.length,
            separatorBuilder: (_, _) => const Divider(),
            itemBuilder: (_, i) => _LineTile(line: cart.lines[i]),
          ),
        ),
        Divider(color: c.line),
        const SizedBox(height: 4),
        if (cart.discountMinor > 0) _SumLine(t.subtotal, cart.subtotalMinor),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Row(
            children: [
              TextButton(
                key: const Key('discountButton'),
                style: TextButton.styleFrom(padding: EdgeInsets.zero),
                onPressed: () async {
                  final v = await _askDiscount(context, cart.discountMinor);
                  if (v != null) set(ref.read(cartProvider).withDiscount(v));
                },
                child: Text(t.discount),
              ),
              const Spacer(),
              if (cart.discountMinor > 0) MoneyText(-cart.discountMinor, style: UiType.amount.copyWith(color: c.good)),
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
                  Text(t.pay, style: const TextStyle(fontSize: 17)),
                  const SizedBox(width: 12),
                  MoneyText(cart.totalMinor, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700)),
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

class _SumLine extends StatelessWidget {
  const _SumLine(this.label, this.minor);

  final String label;
  final int minor;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
    child: Row(
      children: [
        Expanded(
          child: Text(label, style: TextStyle(color: context.ui.mute)),
        ),
        MoneyText(minor, style: UiType.amount.copyWith(color: context.ui.ink)),
      ],
    ),
  );
}

class _LineTile extends ConsumerWidget {
  const _LineTile({required this.line});

  final CartLine line;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final cart = ref.watch(cartProvider);
    final set = ref.read(cartProvider.notifier).set;
    final c = context.ui;
    return Padding(
      padding: const EdgeInsetsDirectional.fromSTEB(16, 12, 16, 12),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  line.name,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: UiType.row.copyWith(color: c.ink),
                ),
                Text(
                  line.byWeight
                      ? '${ltr(Qty.display(line.qtyMilli))} ${t.kg} × ${amountIn(line.unitPriceMinor)}'
                      : amountIn(line.unitPriceMinor),
                  style: UiType.label.copyWith(color: c.mute),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          if (!line.byWeight)
            DecoratedBox(
              decoration: BoxDecoration(
                border: Border.all(color: c.edge),
                borderRadius: BorderRadius.circular(AppTheme.control),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  IconButton(
                    tooltip: t.decrease,
                    onPressed: () => set(cart.increment(line.productId, -1)),
                    icon: Icon(line.qtyMilli <= 1000 ? Icons.delete_outline_rounded : Icons.remove_rounded, size: 20, color: c.text),
                  ),
                  ConstrainedBox(
                    constraints: const BoxConstraints(minWidth: 22),
                    child: Text(
                      Qty.display(line.qtyMilli),
                      textAlign: TextAlign.center,
                      style: UiType.amount.copyWith(fontSize: 17, color: c.ink),
                    ),
                  ),
                  IconButton(
                    key: Key('inc-${line.productId}'),
                    tooltip: t.increase,
                    onPressed: () => set(cart.increment(line.productId, 1)),
                    icon: Icon(Icons.add_rounded, size: 20, color: c.link),
                  ),
                ],
              ),
            )
          else
            IconButton(
              tooltip: t.remove,
              onPressed: () => set(cart.remove(line.productId)),
              icon: Icon(Icons.delete_outline_rounded, size: 20, color: c.text),
            ),
          SizedBox(
            width: 92,
            child: Align(
              alignment: AlignmentDirectional.centerEnd,
              child: FittedBox(
                child: MoneyText(line.totalMinor, style: UiType.amount.copyWith(color: c.ink)),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
