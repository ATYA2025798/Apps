import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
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
                : ListView.separated(
                    itemCount: items.length,
                    separatorBuilder: (_, _) => const Divider(height: 1),
                    itemBuilder: (_, i) {
                      final p = items[i];
                      return ListTile(
                        minTileHeight: 64,
                        leading: const Icon(Icons.receipt_long_rounded, color: AppTokens.primary),
                        title: Text('${p['period_label']} · ${p['amount']}'),
                        subtitle: Text(
                          '${p['receipt_number']} · ${p['paid_at']}',
                          textDirection: TextDirection.ltr,
                          textAlign: TextAlign.start,
                        ),
                        trailing: IconButton(
                          tooltip: t.openPdf,
                          icon: const Icon(Icons.picture_as_pdf_rounded),
                          onPressed: () => _open(context, ref, p['receipt_url'] as String, '${p['receipt_number']}.pdf'),
                        ),
                      );
                    },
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
                : ListView.separated(
                    itemCount: items.length,
                    separatorBuilder: (_, _) => const Divider(height: 1),
                    itemBuilder: (_, i) {
                      final r = items[i];
                      return ListTile(
                        minTileHeight: 64,
                        leading: const Icon(Icons.insert_chart_outlined_rounded, color: AppTokens.primary),
                        title: Text(r['orphan_name'] as String),
                        subtitle: Text(r['period'] as String),
                        trailing: const Icon(Icons.picture_as_pdf_rounded),
                        onTap: () => _open(context, ref, r['pdf_url'] as String, 'report-${r['id']}.pdf'),
                      );
                    },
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
