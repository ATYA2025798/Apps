import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/kitchen_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
      appBar: data.hasValue ? null : AppBar(title: Text(t.donorHome)),
      body: data.when(
        loading: () => const LoadingList(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(donorReportsProvider)),
        data: (d) => RefreshIndicator(
          onRefresh: () async => ref.invalidate(donorReportsProvider),
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              Stage(
                title: t.donorHome,
                scene: const KitchenScene(portions: 24, waiting: 24),
                sceneHeight: 210,
                footer: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    StageFigure(formatIls(d.me['cash_total_ils_minor'] as int? ?? 0), t.cashTotal),
                    const Divider(color: UiColors.nightLine),
                    StageFigures([
                      StageFigure('${d.me['donations_count']}', t.donationsCount),
                      StageFigure('${d.me['funded_batches']}', t.fundedBatches),
                    ]),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Sheet(
                      title: t.reports,
                      children: [
                        if (d.reports.isEmpty)
                          SizedBox(
                            height: 180,
                            child: EmptyView(icon: Icons.insert_chart_outlined_rounded, message: t.noReports),
                          ),
                        for (final r in d.reports)
                          SheetRow(
                            title: r['title'] as String,
                            facts: t.period(ltr(r['period_from'] as String), ltr(r['period_to'] as String)),
                            below: r['personal'] == true ? StateWord(t.personalReport, context.ui.link) : null,
                            trailing: Icon(Icons.chevron_right_rounded, color: context.ui.mute),
                            onTap: () => context.go('/donor/reports/${r['id']}'),
                          ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Text(t.privacyNote, style: TextStyle(color: context.ui.mute, fontSize: 14, height: 1.6)),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
