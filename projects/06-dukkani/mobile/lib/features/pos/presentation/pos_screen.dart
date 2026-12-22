import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/book.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/shelf_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import 'cart_sheet.dart';
import 'weight_dialog.dart';

final _catalogQuery = NotifierProvider<_Query, ({String text, int? category})>(_Query.new);

class _Query extends Notifier<({String text, int? category})> {
  @override
  ({String text, int? category}) build() => (text: '', category: null);

  void set({String? text, int? category, bool clearCategory = false}) =>
      state = (text: text ?? state.text, category: clearCategory ? null : (category ?? state.category));
}

final _productsStream = StreamProvider.autoDispose<List<Product>>((ref) {
  final q = ref.watch(_catalogQuery);
  return ref.watch(dbProvider).watchProducts(query: q.text, categoryId: q.category);
});

final _categoriesStream = StreamProvider.autoDispose<List<Category>>((ref) => ref.watch(dbProvider).watchCategories());

/// The till: search / scan / tap a product → cart bar at the bottom → checkout.
class PosScreen extends ConsumerWidget {
  const PosScreen({super.key});

  Future<void> add(BuildContext context, WidgetRef ref, Product p) async {
    int? qty;
    if (p.soldByWeight) {
      qty = await showWeightDialog(context, p);
      if (qty == null) return;
    }
    ref.read(cartProvider.notifier).set(ref.read(cartProvider).add(p, qtyMilli: qty));
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final user = ref.watch(currentUserProvider);
    final products = ref.watch(_productsStream);
    final cats = ref.watch(_categoriesStream).value ?? const [];
    final query = ref.watch(_catalogQuery);
    final cart = ref.watch(cartProvider);

    void pick(int? id) => ref.read(_catalogQuery.notifier).set(category: id, clearCategory: id == null);

    return Scaffold(
      body: Column(
        children: [
          Stage(
            title: user?.shop?.name ?? t.appName,
            actions: const [SyncBadge()],
            footer: ColoredBox(
              color: UiColors.stage,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 4, 16, 14),
                child: Row(
                  children: [
                    Expanded(
                      child: TextField(
                        key: const Key('productSearch'),
                        decoration: InputDecoration(
                          hintText: t.searchProducts,
                          prefixIcon: const Icon(Icons.search_rounded),
                          isDense: true,
                        ),
                        onChanged: (v) => ref.read(_catalogQuery.notifier).set(text: normalizeDigits(v).isEmpty ? '' : v),
                      ),
                    ),
                    const SizedBox(width: 10),
                    IconButton.filled(
                      key: const Key('scanButton'),
                      tooltip: t.scanBarcode,
                      style: IconButton.styleFrom(
                        backgroundColor: context.ui.action,
                        foregroundColor: Colors.white,
                        fixedSize: const Size.square(50),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppTheme.control)),
                      ),
                      icon: const Icon(Icons.barcode_reader),
                      onPressed: () => context.push('/pos/scan'),
                    ),
                  ],
                ),
              ),
            ),
          ),
          const AwningEdge(),
          const OfflineBanner(),
          if (cats.isNotEmpty)
            SizedBox(
              height: 52,
              child: ListView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: 10),
                children: [
                  _CategoryTab(t.all, selected: query.category == null, onTap: () => pick(null)),
                  for (final c in cats) _CategoryTab(c.name, selected: query.category == c.id, onTap: () => pick(c.id)),
                ],
              ),
            )
          else
            const SizedBox(height: 12),
          Expanded(
            child: products.when(
              loading: () => const LoadingList(),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_productsStream)),
              data: (list) => list.isEmpty
                  ? EmptyView(
                      icon: Icons.inventory_2_rounded,
                      message: query.text.isEmpty && query.category == null ? t.emptyCatalog : t.noResults,
                      action: query.text.isEmpty && query.category == null
                          ? FilledButton.icon(
                              onPressed: () => ref.read(syncNowProvider)(),
                              icon: const Icon(Icons.sync_rounded),
                              label: Text(t.syncNow),
                            )
                          : null,
                    )
                  : GridView.builder(
                      padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
                      gridDelegate: SliverGridDelegateWithMaxCrossAxisExtent(
                        maxCrossAxisExtent: 200,
                        mainAxisExtent: 68 + MediaQuery.textScalerOf(context).scale(62),
                        crossAxisSpacing: 10,
                        mainAxisSpacing: 10,
                      ),
                      itemCount: list.length,
                      itemBuilder: (_, i) => _ProductTile(
                        product: list[i],
                        inCart: cart.lines.where((l) => l.productId == list[i].id).firstOrNull?.qtyMilli ?? 0,
                        onTap: () => add(context, ref, list[i]),
                      ),
                    ),
            ),
          ),
          if (!cart.isEmpty) _CartBar(onOpen: () => showCartSheet(context)),
        ],
      ),
    );
  }
}

/// A category name; the chosen one stands on an orange line.
class _CategoryTab extends StatelessWidget {
  const _CategoryTab(this.label, {required this.selected, required this.onTap});

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return Semantics(
      selected: selected,
      button: true,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 6),
          child: DecoratedBox(
            decoration: BoxDecoration(
              border: Border(bottom: BorderSide(color: selected ? c.action : Colors.transparent, width: 3)),
            ),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 6),
              child: Center(
                child: Text(
                  label,
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                    color: selected ? c.ink : c.mute,
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// A product on the counter: its name, then the price tag on the shelf edge under it.
class _ProductTile extends StatelessWidget {
  const _ProductTile({required this.product, required this.onTap, required this.inCart});

  final Product product;
  final VoidCallback onTap;
  final int inCart;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final low = product.stockMilli <= product.lowStockMilli;
    return Material(
      color: c.card,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppTheme.card),
        side: BorderSide(color: inCart > 0 ? c.action : c.line, width: inCart > 0 ? 2 : 1),
      ),
      child: InkWell(
        key: Key('product-${product.id}'),
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Expanded(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(12, 10, 12, 4),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Text(
                        product.name,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: UiType.row.copyWith(fontSize: 15, color: c.ink),
                      ),
                    ),
                    if (inCart > 0)
                      DecoratedBox(
                        decoration: BoxDecoration(color: c.action, borderRadius: BorderRadius.circular(3)),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 1),
                          child: Text(Qty.display(inCart), style: UiType.amount.copyWith(fontSize: 14, color: c.onAction)),
                        ),
                      ),
                  ],
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: Align(
                alignment: AlignmentDirectional.centerStart,
                child: StockCount(stockMilli: product.stockMilli, low: low, unit: product.soldByWeight ? t.kg : ''),
              ),
            ),
            const SizedBox(height: 8),
            DecoratedBox(
              decoration: BoxDecoration(
                color: c.fill,
                border: Border(top: BorderSide(color: c.line)),
              ),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                child: Row(
                  children: [
                    Expanded(
                      child: Align(
                        alignment: AlignmentDirectional.centerStart,
                        child: MoneyText(
                          product.priceMinor,
                          style: UiType.amount.copyWith(fontSize: 17, fontWeight: FontWeight.w700, color: c.ink),
                        ),
                      ),
                    ),
                    if (product.soldByWeight)
                      Text(
                        t.kg,
                        semanticsLabel: t.byWeight,
                        style: UiType.label.copyWith(color: c.mute),
                      ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _CartBar extends ConsumerWidget {
  const _CartBar({required this.onOpen});

  final VoidCallback onOpen;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final cart = ref.watch(cartProvider);
    return Material(
      color: UiColors.night,
      child: InkWell(
        key: const Key('cartBar'),
        onTap: onOpen,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(t.cart, style: UiType.row.copyWith(color: Colors.white)),
                    Text(t.itemsCount(cart.lines.length), style: UiType.label.copyWith(color: UiColors.nightText)),
                  ],
                ),
              ),
              MoneyText(cart.totalMinor, style: UiType.figure.copyWith(fontSize: 26, color: Colors.white)),
              const SizedBox(width: 6),
              const Icon(Icons.keyboard_arrow_up_rounded, color: UiColors.nightText),
            ],
          ),
        ),
      ),
    );
  }
}
