import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/sponsor_repository.dart';

class ReceiptsScreen extends ConsumerWidget {
  const ReceiptsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.receipts)),
      body: ref
          .watch(paymentsProvider)
          .when(
            loading: () => const LoadingList(),
            error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(paymentsProvider)),
            data: (items) => items.isEmpty
                ? EmptyView(icon: Icons.receipt_long_rounded, message: t.noReceipts)
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Sheet(
                        children: [
                          for (final p in items)
                            SheetRow(
                              title: p['period_label'] as String,
                              facts: joinFacts('، ', [p['receipt_number'] as String?, p['paid_at'] as String?]),
                              trailing: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text('${p['amount']}', style: UiType.amount.copyWith(color: context.ui.ink)),
                                  const SizedBox(width: 12),
                                  Icon(Icons.file_open_outlined, color: context.ui.link, semanticLabel: t.openPdf),
                                ],
                              ),
                              onTap: () => _open(context, ref, p['receipt_url'] as String, '${p['receipt_number']}.pdf'),
                            ),
                        ],
                      ),
                    ],
                  ),
          ),
    );
  }
}

class ReportsScreen extends ConsumerWidget {
  const ReportsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.reports)),
      body: ref
          .watch(reportsProvider)
          .when(
            loading: () => const LoadingList(),
            error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(reportsProvider)),
            data: (items) => items.isEmpty
                ? EmptyView(icon: Icons.description_outlined, message: t.noReports)
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Sheet(
                        children: [
                          for (final r in items)
                            SheetRow(
                              title: r['orphan_name'] as String,
                              facts: r['period'] as String,
                              trailing: Icon(Icons.file_open_outlined, color: context.ui.link, semanticLabel: t.openPdf),
                              onTap: () => _open(context, ref, r['pdf_url'] as String, 'report-${r['id']}.pdf'),
                            ),
                        ],
                      ),
                    ],
                  ),
          ),
    );
  }
}

Future<void> _open(BuildContext context, WidgetRef ref, String url, String name) async {
  final messenger = ScaffoldMessenger.of(context);
  final t = AppLocalizations.of(context);
  try {
    await ref.read(sponsorRepositoryProvider).openPdf(url, name);
  } catch (e) {
    messenger.showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
  }
}
