import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../academy/data/models.dart';

/// "دوراتي ونسبة حضوري": progress towards the certificate per enrollment.
class CoursesScreen extends ConsumerWidget {
  const CoursesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.myCourses),
        actions: [IconButton(tooltip: t.catalog, icon: const Icon(Icons.travel_explore_rounded), onPressed: () => context.push('/catalog'))],
      ),
      body: StaleAsyncView<List<Enrollment>>(
        value: ref.watch(enrollmentsProvider),
        onRefresh: () async {
          ref.invalidate(enrollmentsProvider);
          await ref.read(enrollmentsProvider.future);
        },
        builder: (items) => items.isEmpty
            ? ListView(
                children: [
                  EmptyView(
                    icon: Icons.school_rounded,
                    message: t.noCourses,
                    action: OutlinedButton(onPressed: () => context.push('/catalog'), child: Text(t.browseCatalog)),
                  ),
                ],
              )
            : ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: items.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (_, i) => EnrollmentCard(e: items[i]),
              ),
      ),
    );
  }
}

class EnrollmentCard extends StatelessWidget {
  const EnrollmentCard({super.key, required this.e});

  final Enrollment e;

  String _blocker(AppLocalizations t, String b) => switch (b) {
    'attendance' => t.blockerAttendance,
    'grade' => t.blockerGrade,
    'payment' => t.blockerPayment,
    'dropped' => t.blockerDropped,
    'in_progress' => t.blockerInProgress,
    _ => b,
  };

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(child: Text(e.courseTitle, style: Theme.of(context).textTheme.titleMedium)),
                StatusChip(label: e.statusLabel, color: AppTokens.primary),
              ],
            ),
            Text('${e.group.code} · ${e.group.trainerName ?? ''}', style: const TextStyle(color: AppTokens.muted)),
            const SizedBox(height: 12),
            _Meter(
              label: t.attendance,
              value: e.attendancePct,
              min: e.minAttendancePct,
              detail: t.sessionsOf(e.attendedSessions, e.heldSessions),
              ok: e.attendanceOk,
            ),
            if (e.gradePct != null) ...[
              const SizedBox(height: 8),
              _Meter(label: t.grade, value: e.gradePct!, min: e.minGradePct, ok: e.gradeOk),
            ],
            const SizedBox(height: 8),
            Text('${t.balance}: ${formatMoney(e.balanceMinor, e.currency)}', textDirection: TextDirection.rtl),
            const SizedBox(height: 8),
            if (e.hasCertificate)
              StatusChip(label: t.hasCertificate, color: AppTokens.success, icon: Icons.workspace_premium_rounded)
            else if (e.eligible)
              StatusChip(label: t.eligible, color: AppTokens.success, icon: Icons.check_circle_rounded)
            else
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [for (final b in e.blockers) StatusChip(label: _blocker(t, b), color: AppTokens.warning)],
              ),
          ],
        ),
      ),
    );
  }
}

class _Meter extends StatelessWidget {
  const _Meter({required this.label, required this.value, required this.min, required this.ok, this.detail});

  final String label;
  final double value;
  final int min;
  final bool ok;
  final String? detail;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final color = ok ? AppTokens.success : AppTokens.warning;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text('$label ${value.toStringAsFixed(value % 1 == 0 ? 0 : 1)}%', style: TextStyle(color: color, fontWeight: FontWeight.w600)),
            const Spacer(),
            Text(t.minRequired(min), style: const TextStyle(color: AppTokens.muted, fontSize: 12)),
          ],
        ),
        const SizedBox(height: 4),
        ClipRRect(
          borderRadius: BorderRadius.circular(99),
          child: LinearProgressIndicator(value: (value / 100).clamp(0, 1), minHeight: 8, color: color, backgroundColor: color.withValues(alpha: .15)),
        ),
        if (detail != null) Text(detail!, style: const TextStyle(color: AppTokens.muted, fontSize: 12)),
      ],
    );
  }
}
