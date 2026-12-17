import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/donor_repository.dart';
import 'donor_reports_screen.dart';

final reportProvider = FutureProvider.autoDispose.family<Json, int>((ref, id) => ref.read(donorRepositoryProvider).report(id));

class ReportDetailScreen extends ConsumerWidget {
  const ReportDetailScreen({super.key, required this.reportId});

  final int reportId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final report = ref.watch(reportProvider(reportId));
    return Scaffold(
      appBar: AppBar(title: Text(report.value?['title'] as String? ?? t.reports)),
      body: report.when(
        loading: () => const LoadingList(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(reportProvider(reportId))),
        data: (r) {
          final s = (r['summary'] as Map).cast<String, dynamic>();
          final cpp = s['cost_per_portion_minor'] as int?;
          final stats = [
            (s['portions_cooked'], t.portionsCooked),
            (s['portions_distributed'], t.portionsDistributed),
            (s['households_served'], t.householdsServed),
            (s['cooking_days'] ?? s['batches'], t.cookingDays),
            (s['points'], t.pointsCount),
          ];
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Text(t.period(r['period_from'] as String, r['period_to'] as String), style: const TextStyle(color: AppTokens.muted)),
              const SizedBox(height: 12),
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 12,
                crossAxisSpacing: 12,
                childAspectRatio: 1.6,
                children: [
                  for (final (v, label) in stats)
                    Card(
                      child: Center(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              '$v',
                              style: Theme.of(context).textTheme.headlineSmall
                                  ?.copyWith(color: AppTokens.primary, fontWeight: FontWeight.w800),
                            ),
                            Text(
                              label,
                              textAlign: TextAlign.center,
                              style: const TextStyle(color: AppTokens.muted),
                            ),
                          ],
                        ),
                      ),
                    ),
                  Card(
                    child: Center(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            cpp == null ? '—' : formatIls(cpp),
                            textDirection: TextDirection.ltr,
                            style: Theme.of(context).textTheme.headlineSmall,
                          ),
                          Text(t.costPerPortion, style: const TextStyle(color: AppTokens.muted)),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              OutlinedButton.icon(
                onPressed: () async {
                  await Clipboard.setData(ClipboardData(text: r['url'] as String));
                  if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.linkCopied)));
                },
                icon: const Icon(Icons.link_rounded),
                label: Text(t.copyLink),
              ),
              const SizedBox(height: 12),
              Text(t.privacyNote, style: const TextStyle(color: AppTokens.muted, fontSize: 13)),
            ],
          );
        },
      ),
    );
  }
}
