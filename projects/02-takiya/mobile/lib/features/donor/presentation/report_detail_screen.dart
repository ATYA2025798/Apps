import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
          return Column(
            children: [
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Sheet(
                      title: t.period(ltr(r['period_from'] as String), ltr(r['period_to'] as String)),
                      children: [
                        // What reached people comes first and largest; how it was cooked follows.
                        IntrinsicHeight(
                          child: Row(
                            children: [
                              Expanded(child: _Result('${s['portions_distributed']}', t.portionsDistributed)),
                              const VerticalDivider(width: 1),
                              Expanded(child: _Result('${s['households_served']}', t.householdsServed)),
                            ],
                          ),
                        ),
                        Fact(t.portionsCooked, '${s['portions_cooked']}'),
                        Fact(t.cookingDays, '${s['cooking_days'] ?? s['batches']}'),
                        Fact(t.pointsCount, '${s['points']}'),
                        if (cpp != null) Fact(t.costPerPortion, formatIls(cpp), ltr: true),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Text(t.privacyNote, style: TextStyle(color: context.ui.mute, fontSize: 14, height: 1.6)),
                  ],
                ),
              ),
              ActionDock(
                children: [
                  FilledButton.icon(
                    onPressed: () async {
                      await Clipboard.setData(ClipboardData(text: r['url'] as String));
                      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.linkCopied)));
                    },
                    icon: const Icon(Icons.link_rounded, size: 20),
                    label: Text(t.copyLink),
                  ),
                ],
              ),
            ],
          );
        },
      ),
    );
  }
}

class _Result extends StatelessWidget {
  const _Result(this.value, this.label);

  final String value, label;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(16),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(value, style: UiType.figure.copyWith(fontSize: 32, color: context.ui.ink)),
        Text(label, style: TextStyle(fontSize: 14, color: context.ui.mute)),
      ],
    ),
  );
}
