import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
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
      floatingActionButton: value.hasValue
          ? FloatingActionButton.extended(
              key: const Key('addMeasurement'),
              onPressed: () => context.push('/trainer/members/$memberId/measure'),
              icon: const Icon(Icons.add_rounded),
              label: Text(t.addMeasurement),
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
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 96),
              children: [
                if ((m['health_notes'] as String?)?.isNotEmpty ?? false)
                  Card(
                    color: AppTokens.warning.withValues(alpha: .12),
                    child: ListTile(
                      leading: const Icon(Icons.health_and_safety_rounded, color: AppTokens.warning),
                      title: Text(t.healthNotes),
                      subtitle: Text(m['health_notes'] as String),
                    ),
                  ),
                const SizedBox(height: 12),
                if (ms.isEmpty)
                  EmptyView(icon: Icons.monitor_weight_outlined, message: t.noMeasurementShort)
                else ...[
                  MeasurementChart(measurements: ms, title: t.weight, field: 'weight_kg', color: AppTokens.primary),
                  const SizedBox(height: 12),
                  if (ms.any((x) => x['body_fat_pct'] != null))
                    MeasurementChart(measurements: ms, title: '${t.bodyFat} %', field: 'body_fat_pct', color: AppTokens.info),
                ],
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(child: Text(t.workoutPlan, style: Theme.of(context).textTheme.titleMedium)),
                    TextButton.icon(
                      key: const Key('editPlan'),
                      onPressed: () => context.push('/trainer/members/$memberId/plan', extra: plan),
                      icon: const Icon(Icons.edit_rounded),
                      label: Text(t.editPlan),
                    ),
                  ],
                ),
                if (plan == null)
                  Text(t.noPlan, style: const TextStyle(color: AppTokens.muted))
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
