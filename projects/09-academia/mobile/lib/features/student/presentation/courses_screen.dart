import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/academy_scene.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
        actions: [IconButton(tooltip: t.catalog, icon: const Icon(Icons.menu_book_rounded), onPressed: () => context.push('/catalog'))],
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
                separatorBuilder: (_, _) => const SizedBox(height: 16),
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

  String _pct(double v) => '${v.toStringAsFixed(v % 1 == 0 ? 0 : 1)}%';

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    Widget measure(String title, int min, bool ok, Widget picture, [String? detail]) => Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(title, style: UiType.row.copyWith(color: ok ? c.ink : c.bad)),
              ),
              Text(t.minRequired(min), style: UiType.label.copyWith(color: c.mute)),
            ],
          ),
          const SizedBox(height: 8),
          picture,
          if (detail != null)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(detail, style: UiType.label.copyWith(color: c.mute)),
            ),
        ],
      ),
    );
    return Sheet(
      children: [
        SheetRow(
          title: e.courseTitle,
          facts: joinFacts('، ', [e.group.trainerName, e.group.code]),
          trailing: StateWord(e.statusLabel, e.status == 'active' ? c.action : c.edge),
        ),
        measure(
          '${t.attendance} ${_pct(e.attendancePct)}',
          e.minAttendancePct,
          e.attendanceOk,
          SeatStrip(filled: e.attendedSessions, held: e.heldSessions, total: e.group.sessionsCount ?? e.heldSessions),
          t.sessionsOf(e.attendedSessions, e.heldSessions),
        ),
        if (e.gradePct != null)
          measure('${t.grade} ${_pct(e.gradePct!)}', e.minGradePct, e.gradeOk, _GradeBar(value: e.gradePct!, min: e.minGradePct)),
        if (e.balanceMinor > 0) Fact(t.balance, formatMoney(e.balanceMinor, e.currency), ltr: true),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: 4,
            children: [
              if (e.hasCertificate)
                StateWord(t.hasCertificate, c.good)
              else if (e.eligible)
                StateWord(t.eligible, c.good)
              else ...[
                Text(t.beforeCertificate, style: UiType.label.copyWith(color: c.mute)),
                for (final b in e.blockers) StateWord(_blocker(t, b), b == 'in_progress' ? c.edge : c.warn),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

/// The grade against the mark the certificate needs.
class _GradeBar extends StatelessWidget {
  const _GradeBar({required this.value, required this.min});

  final double value;
  final int min;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return SizedBox(
      height: 16,
      child: LayoutBuilder(
        builder: (_, box) => Stack(
          children: [
            Positioned.fill(top: 4, bottom: 4, child: ColoredBox(color: c.line)),
            PositionedDirectional(
              start: 0,
              top: 4,
              bottom: 4,
              width: box.maxWidth * (value / 100).clamp(0, 1),
              child: ColoredBox(color: c.action),
            ),
            PositionedDirectional(
              start: box.maxWidth * min / 100 - 1,
              top: 0,
              bottom: 0,
              width: 2,
              child: ColoredBox(color: c.ink),
            ),
          ],
        ),
      ),
    );
  }
}
