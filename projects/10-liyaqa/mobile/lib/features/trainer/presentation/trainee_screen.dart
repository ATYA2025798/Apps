import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../member/presentation/progress_screen.dart';
import '../data/trainer_repository.dart';
import 'trainer_providers.dart';

class TraineeScreen extends ConsumerWidget {
  const TraineeScreen({super.key, required this.memberId});

  final int memberId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(traineeProvider(memberId));
    return Scaffold(
      appBar: AppBar(title: Text(value.value?['name'] as String? ?? '')),
      bottomNavigationBar: value.hasValue
          ? ActionDock(
              children: [
                FilledButton(
                  key: const Key('addMeasurement'),
                  onPressed: () => context.push('/trainer/members/$memberId/measure'),
                  child: Text(t.addMeasurement),
                ),
              ],
            )
          : null,
      body: value.when(
        loading: () => const LoadingList(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(traineeProvider(memberId))),
        data: (m) {
          final ms = (m['measurements'] as List).cast<Json>();
          final plan = (m['workout_plan'] as Map?)?.cast<String, dynamic>();
          return RefreshIndicator(
            onRefresh: () => ref.refresh(traineeProvider(memberId).future),
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                if ((m['health_notes'] as String?)?.isNotEmpty ?? false) ...[
                  Semantics(
                    label: t.healthNotes,
                    child: Notice(m['health_notes'] as String, icon: Icons.health_and_safety_rounded, color: context.ui.warn),
                  ),
                  const SizedBox(height: 16),
                ],
                if (ms.isEmpty)
                  EmptyView(icon: Icons.monitor_weight_outlined, message: t.noMeasurementShort)
                else
                  ...measurementCharts(t, ms),
                Row(
                  children: [
                    Expanded(child: Text(t.traineePlan, style: Theme.of(context).textTheme.titleMedium)),
                    TextButton(
                      key: const Key('editPlan'),
                      onPressed: () => context.push('/trainer/members/$memberId/plan', extra: plan),
                      child: Text(t.editPlan),
                    ),
                  ],
                ),
                if (plan == null)
                  Text(t.noPlan, style: UiType.label.copyWith(color: context.ui.mute))
                else
                  WorkoutPlanView(plan: plan, embedded: true),
              ],
            ),
          );
        },
      ),
    );
  }
}
