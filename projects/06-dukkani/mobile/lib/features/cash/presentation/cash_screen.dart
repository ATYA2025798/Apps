import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/cash_repository.dart';

final _current = FutureProvider.autoDispose<CashSession?>((ref) {
  reloadAfterSync(ref);
  return ref.read(cashRepositoryProvider).current();
});

/// Open the drawer with a float, close it with the counted cash → difference vs expected (needs the network).
class CashScreen extends ConsumerWidget {
  const CashScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final s = ref.watch(_current);
    final c = context.ui;
    Widget money(String label, int minor) => Fact(label, Money.format(minor), ltr: true);

    Future<void> close() async {
      // Sales still on this phone are not in the expected cash: closing now would show their money as a surplus.
      await ref.read(syncNowProvider)();
      final unsent = await ref.read(dbProvider).pendingCount();
      if (!context.mounted) return;
      if (unsent > 0) {
        final anyway = await showDialog<bool>(
          context: context,
          builder: (ctx) => AlertDialog(
            content: Text(t.closeWithUnsent(unsent)),
            actions: [
              TextButton(key: const Key('closeAnyway'), onPressed: () => Navigator.pop(ctx, true), child: Text(t.closeAnyway)),
              FilledButton(onPressed: () => Navigator.pop(ctx, false), child: Text(t.cancel)),
            ],
          ),
        );
        if (anyway != true || !context.mounted) return;
      }
      final v = await _amount(context, t.countedCash);
      if (v == null || !context.mounted) return;
      final closed = await _run(context, ref, () => ref.read(cashRepositoryProvider).close(v));
      if (closed == null || !context.mounted) return;
      final d = closed.differenceMinor ?? 0;
      await showDialog<void>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: Text(t.sessionClosed),
          contentPadding: const EdgeInsets.fromLTRB(8, 12, 8, 0),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              money(t.expectedCash, closed.expectedMinor),
              const Divider(),
              money(t.countedCash, closed.countedMinor ?? 0),
              const Divider(),
              Fact(
                t.difference,
                Money.format(d),
                ltr: true,
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: d == 0 ? c.good : c.bad),
              ),
            ],
          ),
          actions: [FilledButton(onPressed: () => Navigator.pop(ctx), child: Text(t.ok))],
        ),
      );
    }

    final session = s.value;
    return Scaffold(
      bottomNavigationBar: !s.hasValue || s.hasError
          ? null
          : ActionDock(
              children: [
                if (session == null)
                  FilledButton(
                    key: const Key('openSession'),
                    onPressed: () => _amount(context, t.openingFloat).then((v) async {
                      if (v == null || !context.mounted) return;
                      await _run(context, ref, () => ref.read(cashRepositoryProvider).open(v));
                    }),
                    child: Text(t.openSession),
                  )
                else
                  FilledButton(key: const Key('closeSession'), onPressed: close, child: Text(t.closeSession)),
              ],
            ),
      body: Column(
        children: [
          Stage(
            back: true,
            title: t.cashSession,
            footer: session == null
                ? null
                : ColoredBox(
                    color: UiColors.stage,
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(20, 4, 20, 18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(t.drawerNow, style: const TextStyle(fontSize: 14, color: UiColors.nightText)),
                          MoneyText(session.expectedMinor, style: UiType.figure.copyWith(fontSize: 40, height: 1.2, color: Colors.white)),
                        ],
                      ),
                    ),
                  ),
          ),
          Expanded(
            child: s.when(
              loading: () => const LoadingList(count: 1),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_current)),
              data: (session) => session == null
                  ? EmptyView(icon: Icons.point_of_sale_rounded, message: t.noOpenSession)
                  : ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        Sheet(
                          children: [
                            Fact(t.openedAt, _time(session.openedAt), ltr: true),
                            money(t.openingFloat, session.openingMinor),
                            Fact(t.salesInSession, '${session.salesCount}'),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Text(t.expectedNote, style: UiType.label.copyWith(color: c.mute)),
                      ],
                    ),
            ),
          ),
        ],
      ),
    );
  }

  Future<CashSession?> _run(BuildContext context, WidgetRef ref, Future<CashSession> Function() f) async {
    final t = AppLocalizations.of(context);
    try {
      await ref.read(syncNowProvider)(); // expected cash counts only synced sales
      final s = await f();
      ref.invalidate(_current);
      return s;
    } catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
      return null;
    }
  }

  Future<int?> _amount(BuildContext context, String label) {
    final t = AppLocalizations.of(context);
    final c = TextEditingController();
    return showDialog<int>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(label),
        content: TextField(
          key: const Key('cashAmount'),
          controller: c,
          autofocus: true,
          textDirection: TextDirection.ltr,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: const InputDecoration(suffixText: '₪'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: Text(t.cancel)),
          FilledButton(key: const Key('cashAmountOk'), onPressed: () => Navigator.pop(ctx, Money.parse(c.text)), child: Text(t.save)),
        ],
      ),
    );
  }

  static String _time(DateTime d) {
    final l = d.toLocal();
    return '${l.hour.toString().padLeft(2, '0')}:${l.minute.toString().padLeft(2, '0')}';
  }
}
