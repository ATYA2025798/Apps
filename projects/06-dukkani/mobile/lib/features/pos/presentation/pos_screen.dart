import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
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

    return Scaffold(
      appBar: AppBar(
        title: Text(user?.shop?.name ?? t.appName, overflow: TextOverflow.ellipsis),
        actions: [
          IconButton(
            key: const Key('scanButton'),
            tooltip: t.scanBarcode,
            icon: const Icon(Icons.qr_code_scanner_rounded),
            onPressed: () => context.push('/pos/scan'),
          ),
          const SyncBadge(),
        ],
      ),
      body: Column(
        children: [
          const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 4),
            child: TextField(
              key: const Key('productSearch'),
              decoration: InputDecoration(hintText: t.searchProducts, prefixIcon: const Icon(Icons.search_rounded), isDense: true),
              onChanged: (v) => ref.read(_catalogQuery.notifier).set(text: normalizeDigits(v).isEmpty ? '' : v),
            ),
          ),
          if (cats.isNotEmpty)
            SizedBox(
              height: 48,
              child: ListView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                children: [
                  Padding(
                    padding: const EdgeInsetsDirectional.only(end: 6),
                    child: ChoiceChip(
                      label: Text(t.all),
                      selected: query.category == null,
                      onSelected: (_) => ref.read(_catalogQuery.notifier).set(clearCategory: true),
                    ),
                  ),
                  for (final c in cats)
                    Padding(
                      padding: const EdgeInsetsDirectional.only(end: 6),
                      child: ChoiceChip(
                        label: Text(c.name),
                        selected: query.category == c.id,
                        onSelected: (_) => ref.read(_catalogQuery.notifier).set(category: c.id),
                      ),
                    ),
                ],
              ),
            ),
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
                      padding: const EdgeInsets.fromLTRB(12, 4, 12, 12),
                      gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
                        maxCrossAxisExtent: 180,
                        mainAxisExtent: 128,
                        crossAxisSpacing: 8,
                        mainAxisSpacing: 8,
                      ),
                      itemCount: list.length,
                      itemBuilder: (_, i) => _ProductTile(
                        product: list[i],
                        inCart: cart.lines.any((l) => l.productId == list[i].id),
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

class _ProductTile extends StatelessWidget {
  const _ProductTile({required this.product, required this.onTap, required this.inCart});

  final Product product;
  final VoidCallback onTap;
  final bool inCart;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final low = product.stockMilli <= product.lowStockMilli;
    final scheme = Theme.of(context).colorScheme;
    return Card(
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppTokens.radiusMD),
        side: BorderSide(color: inCart ? scheme.primary : scheme.outlineVariant, width: inCart ? 2 : 1),
      ),
      child: InkWell(
        key: Key('product-${product.id}'),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Text(
                  product.name,
                  maxLines: 3,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontWeight: FontWeight.w700, height: 1.25),
                ),
              ),
              Row(
                children: [
                  Expanded(
                    child: MoneyText(
                      product.priceMinor,
                      style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16, color: scheme.primary),
                    ),
                  ),
                  if (product.soldByWeight) Icon(Icons.scale_rounded, size: 18, semanticLabel: t.byWeight, color: scheme.onSurfaceVariant),
                ],
              ),
              Text(
                '${t.stock}: ${Qty.display(product.stockMilli)}',
                style: TextStyle(
                  fontSize: 12,
                  color: low ? scheme.error : scheme.onSurfaceVariant,
                  fontWeight: low ? FontWeight.w700 : null,
                ),
              ),
            ],
          ),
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
      color: AppTokens.accent,
      child: SafeArea(
        top: false,
        child: InkWell(
          key: const Key('cartBar'),
          onTap: onOpen,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Row(
              children: [
                Badge(
                  label: Text('${cart.lines.length}'),
                  backgroundColor: AppTokens.primary,
                  child: const Icon(Icons.shopping_basket_rounded, color: Colors.white),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Text(
                    t.cart,
                    style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w700),
                  ),
                ),
                MoneyText(
                  cart.totalMinor,
                  style: const TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w800),
                ),
                const SizedBox(width: 8),
                const Icon(Icons.keyboard_arrow_up_rounded, color: Colors.white),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
