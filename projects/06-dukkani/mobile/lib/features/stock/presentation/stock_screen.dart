import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/book.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/shelf_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';

final _stockFilter = NotifierProvider<_SF, ({String q, bool lowOnly})>(_SF.new);

class _SF extends Notifier<({String q, bool lowOnly})> {
  @override
  ({String q, bool lowOnly}) build() => (q: '', lowOnly: false);

  void set({String? q, bool? lowOnly}) => state = (q: q ?? state.q, lowOnly: lowOnly ?? state.lowOnly);
}

final _stockList = StreamProvider.autoDispose<List<Product>>((ref) {
  final f = ref.watch(_stockFilter);
  return ref.watch(dbProvider).watchProducts(query: f.q, lowOnly: f.lowOnly);
});

final _allProducts = StreamProvider.autoDispose<List<Product>>((ref) => ref.watch(dbProvider).watchProducts());
final _allCategories = StreamProvider.autoDispose<List<Category>>((ref) => ref.watch(dbProvider).watchCategories());

/// Stock levels from the last sync (minus what this phone sold since). The owner can record damage / count corrections.
class StockScreen extends ConsumerWidget {
  const StockScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final f = ref.watch(_stockFilter);
    final list = ref.watch(_stockList);
    final isOwner = ref.watch(currentUserProvider)?.isOwner ?? false;
    final c = context.ui;
    final all = ref.watch(_allProducts).value ?? const [];
    final cats = ref.watch(_allCategories).value ?? const [];
    final bays = ShelfScene.baysOf(cats, all);
    final low = all.where((p) => p.stockMilli <= p.lowStockMilli).length;

    return Scaffold(
      body: list.when(
        loading: () => const SafeArea(child: LoadingList()),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_stockList)),
        data: (rows) => CustomScrollView(
          slivers: [
            SliverToBoxAdapter(
              child: Stage(
                title: t.stock,
                note: all.isEmpty ? null : t.lowCount(low),
                actions: const [SyncBadge()],
                scene: bays.isEmpty ? null : ShelfScene(bays: bays, replay: bays.length),
                sceneHeight: bays.length > 3 ? 210 : 150,
              ),
            ),
            const SliverToBoxAdapter(child: OfflineBanner()),
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 4),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    TextField(
                      decoration: InputDecoration(hintText: t.searchProducts, prefixIcon: const Icon(Icons.search_rounded), isDense: true),
                      onChanged: (v) => ref.read(_stockFilter.notifier).set(q: v),
                    ),
                    const SizedBox(height: 4),
                    FilterChip(
                      key: const Key('lowOnlyChip'),
                      label: Text(t.lowStockOnly),
                      selected: f.lowOnly,
                      onSelected: (v) => ref.read(_stockFilter.notifier).set(lowOnly: v),
                    ),
                  ],
                ),
              ),
            ),
            if (rows.isEmpty)
              SliverFillRemaining(
                hasScrollBody: false,
                child: EmptyView(icon: Icons.inventory_rounded, message: f.lowOnly ? t.noLowStock : t.emptyCatalog),
              )
            else
              SliverPadding(
                padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                sliver: DecoratedSliver(
                  decoration: BoxDecoration(
                    color: c.card,
                    border: Border.all(color: c.line),
                    borderRadius: BorderRadius.circular(AppTheme.card),
                  ),
                  sliver: SliverList.separated(
                    itemCount: rows.length,
                    separatorBuilder: (_, _) => const Divider(),
                    itemBuilder: (_, i) {
                      final p = rows[i];
                      return Material(
                        type: MaterialType.transparency,
                        child: SheetRow(
                          title: p.name,
                          facts: joinFacts('، ', [
                            amountIn(p.priceMinor),
                            if (isOwner && p.costMinor != null) '${t.costLabel}${amountIn(p.costMinor!)}',
                          ]),
                          trailing: StockCount(
                            stockMilli: p.stockMilli,
                            low: p.stockMilli <= p.lowStockMilli,
                            unit: p.soldByWeight ? t.kg : '',
                          ),
                          onTap: isOwner ? () => _adjust(context, ref, p) : null,
                        ),
                      );
                    },
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Future<void> _adjust(BuildContext context, WidgetRef ref, Product p) async {
    final t = AppLocalizations.of(context);
    final qty = TextEditingController();
    final note = TextEditingController();
    var reason = 'damage';
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setD) => AlertDialog(
          title: Text(p.name),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              SegmentedButton<String>(
                segments: [
                  ButtonSegment(value: 'damage', label: Text(t.damage)),
                  ButtonSegment(value: 'adjust', label: Text(t.countFix)),
                ],
                selected: {reason},
                onSelectionChanged: (s) => setD(() => reason = s.first),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: qty,
                textDirection: TextDirection.ltr,
                keyboardType: const TextInputType.numberWithOptions(decimal: true, signed: true),
                decoration: InputDecoration(labelText: t.quantity, helperText: reason == 'adjust' ? t.countFixHelp : null),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: note,
                decoration: InputDecoration(labelText: t.note),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(t.cancel)),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(t.save)),
          ],
        ),
      ),
    );
    if (ok != true || !context.mounted) return;
    try {
      await ref
          .read(stockRepositoryProvider)
          .adjust(p.id, reason: reason, qty: normalizeDigits(qty.text), note: note.text.isEmpty ? null : note.text);
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.saved)));
    } catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    }
  }
}
