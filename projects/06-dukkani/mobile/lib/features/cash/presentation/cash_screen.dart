import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../data/cash_repository.dart';

final _current = FutureProvider.autoDispose<CashSession?>((ref) => ref.read(cashRepositoryProvider).current());

/// Open the drawer with a float, close it with the counted cash → difference vs expected (needs the network).
class CashScreen extends ConsumerWidget {
  const CashScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final s = ref.watch(_current);
    return Scaffold(
      appBar: AppBar(title: Text(t.cashSession)),
      body: s.when(
        loading: () => const LoadingList(count: 1),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_current)),
        data: (session) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (session == null) ...[
              EmptyView(icon: Icons.point_of_sale_rounded, message: t.noOpenSession),
              FilledButton.icon(
                key: const Key('openSession'),
                onPressed: () => _amount(context, t.openingFloat).then((v) async {
                  if (v == null || !context.mounted) return;
                  await _run(context, ref, () => ref.read(cashRepositoryProvider).open(v));
                }),
                icon: const Icon(Icons.lock_open_rounded),
                label: Text(t.openSession),
              ),
            ] else ...[
              Card(
                child: Column(
                  children: [
                    ListTile(
                      title: Text(t.openedAt),
                      trailing: Text(_time(session.openedAt), textDirection: TextDirection.ltr),
                    ),
                    ListTile(title: Text(t.openingFloat), trailing: MoneyText(session.openingMinor)),
                    ListTile(title: Text(t.salesInSession), trailing: Text('${session.salesCount}')),
                    ListTile(
                      title: Text(t.expectedCash),
                      trailing: MoneyText(session.expectedMinor, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              Text(t.expectedNote, style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 16),
              FilledButton.icon(
                key: const Key('closeSession'),
                onPressed: () => _amount(context, t.countedCash).then((v) async {
                  if (v == null || !context.mounted) return;
                  final closed = await _run(context, ref, () => ref.read(cashRepositoryProvider).close(v));
                  if (closed != null && context.mounted) {
                    final d = closed.differenceMinor ?? 0;
                    await showDialog<void>(
                      context: context,
                      builder: (ctx) => AlertDialog(
                        title: Text(t.sessionClosed),
                        content: Text(
                          '${t.expectedCash}: ${Money.format(closed.expectedMinor)}\n${t.countedCash}: ${Money.format(closed.countedMinor ?? 0)}\n${t.difference}: ${Money.format(d)}',
                        ),
                        actions: [FilledButton(onPressed: () => Navigator.pop(ctx), child: Text(t.ok))],
                      ),
                    );
                  }
                }),
                icon: const Icon(Icons.lock_rounded),
                label: Text(t.closeSession),
              ),
            ],
          ],
        ),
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
