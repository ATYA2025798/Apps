import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/donor_repository.dart';

final donorReportsProvider = FutureProvider.autoDispose<({Json me, List<Json> reports})>(
  (ref) => ref.read(donorRepositoryProvider).reports(),
);

String formatIls(int minor) => '${(minor / 100).toStringAsFixed(2)} ₪';

class DonorReportsScreen extends ConsumerWidget {
  const DonorReportsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final data = ref.watch(donorReportsProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.donorHome)),
      body: data.when(
        loading: () => const LoadingList(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(donorReportsProvider)),
        data: (d) => RefreshIndicator(
          onRefresh: () async => ref.invalidate(donorReportsProvider),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(t.cashTotal, style: const TextStyle(color: AppTokens.muted)),
                      Text(
                        formatIls(d.me['cash_total_ils_minor'] as int? ?? 0),
                        textDirection: TextDirection.ltr,
                        style: Theme.of(context).textTheme.displaySmall?.copyWith(color: AppTokens.primary),
                      ),
                      const SizedBox(height: 8),
                      Text('${t.donationsCount}: ${d.me['donations_count']} · ${t.fundedBatches}: ${d.me['funded_batches']}'),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Text(t.reports, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              if (d.reports.isEmpty)
                SizedBox(
                  height: 200,
                  child: EmptyView(icon: Icons.insert_chart_outlined_rounded, message: t.noReports),
                ),
              for (final r in d.reports)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Card(
                    child: ListTile(
                      leading: Icon(r['personal'] == true ? Icons.star_rounded : Icons.insert_chart_rounded, color: AppTokens.primary),
                      title: Text(r['title'] as String),
                      subtitle: Text(
                        [
                          t.period(r['period_from'] as String, r['period_to'] as String),
                          if (r['personal'] == true) t.personalReport,
                        ].join(' · '),
                      ),
                      trailing: const Icon(Icons.chevron_left_rounded),
                      onTap: () => context.go('/donor/reports/${r['id']}'),
                    ),
                  ),
                ),
              const SizedBox(height: 8),
              Text(t.privacyNote, style: const TextStyle(color: AppTokens.muted, fontSize: 13)),
            ],
          ),
        ),
      ),
    );
  }
}
