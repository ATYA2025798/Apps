import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import 'trainer_providers.dart';

class TraineesScreen extends ConsumerWidget {
  const TraineesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.myTrainees)),
      body: ref
          .watch(traineesProvider)
          .when(
            loading: () => const LoadingList(),
            error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(traineesProvider)),
            data: (items) => RefreshIndicator(
              onRefresh: () => ref.refresh(traineesProvider.future),
              child: items.isEmpty
                  ? ListView(
                      children: [EmptyView(icon: Icons.groups_rounded, message: t.noTrainees)],
                    )
                  : ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        Sheet(
                          children: [
                            for (final m in items)
                              SheetRow(
                                key: Key('trainee-${m['id']}'),
                                title: m['name'] as String,
                                facts: switch (m['last_measurement']) {
                                  final Map last => joinFacts('، ', [
                                    t.kg('${last['weight_kg']}'),
                                    t.lastMeasurement(ltr(last['measured_on'] as String)),
                                  ]),
                                  _ => t.noMeasurementShort,
                                },
                                trailing: StateWord(
                                  subStatusLabel(t, m['subscription']?['status'] as String? ?? 'expired'),
                                  subStatusColor(context, m['subscription']?['status'] as String? ?? 'expired'),
                                ),
                                onTap: () => context.push('/trainer/members/${m['id']}'),
                              ),
                          ],
                        ),
                      ],
                    ),
            ),
          ),
    );
  }
}
