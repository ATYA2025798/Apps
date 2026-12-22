import 'dart:async';
import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/grade_marks.dart';
import '../../../core/widgets/one_line_label.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../../student/presentation/student_screen.dart' show attendanceColor, attendanceIcon, attendanceLabel, attendanceStatuses;
import '../data/circle.dart';
import 'teacher_providers.dart';

/// The teacher's home: the circle list with one-tap attendance per student (works offline).
class CircleScreen extends ConsumerWidget {
  const CircleScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    ref.watch(autoSyncProvider);
    final circle = ref.watch(circleProvider);
    final marks = ref.watch(todayMarksProvider).value ?? const {};

    return Scaffold(
      appBar: AppBar(title: Text(t.myCircle), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: switch (circle) {
              AsyncData(:final value) => _CircleBody(data: value, marks: marks),
              AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(circleProvider)),
              _ => const LoadingList(count: 6),
            },
          ),
        ],
      ),
    );
  }
}

/// Effective status today: a local mark beats the server's value.
String? effectiveMark(CircleStudent s, Map<int, OutboxData> marks) {
  final m = marks[s.id];
  if (m != null) return (jsonDecode(m.payload) as Map<String, dynamic>)['status'] as String;
  return s.todayAttendance;
}

class _CircleBody extends ConsumerWidget {
  const _CircleBody({required this.data, required this.marks});

  final CircleData data;
  final Map<int, OutboxData> marks;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final students = data.allStudents;
    if (data.circles.isEmpty) return EmptyView(icon: Icons.groups_rounded, message: t.noCircle);
    final counts = <String, int>{};
    for (final s in students) {
      final m = effectiveMark(s, marks);
      if (m != null) counts[m] = (counts[m] ?? 0) + 1;
    }
    final unmarked = students.length - counts.values.fold<int>(0, (a, b) => a + b);

    return RefreshIndicator(
      onRefresh: () async {
        await ref.read(syncNowProvider)();
        ref.invalidate(circleProvider);
        await ref.read(circleProvider.future);
      },
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
        children: [
          if (data.stale) ...[const StaleNote(), const SizedBox(height: 8)],
          for (final c in data.circles) ...[
            _Today(
              circle: c.name,
              facts: joinFacts('، ', [c.center, if (c.startsAt != null) ltr('${c.startsAt}–${c.endsAt ?? ''}'), data.date]),
              counts: counts,
              unmarked: unmarked,
              onRestPresent: () async {
                final repo = ref.read(teacherRepositoryProvider);
                for (final s in c.students.where((s) => effectiveMark(s, marks) == null)) {
                  await repo.markAttendance(s.id, 'present');
                }
                unawaited(ref.read(syncNowProvider)());
              },
            ),
            const SizedBox(height: 16),
            Sheet(
              children: [for (final s in c.students) _StudentRow(s: s, mark: marks[s.id], effective: effectiveMark(s, marks))],
            ),
            const SizedBox(height: 16),
          ],
        ],
      ),
    );
  }
}

/// Today's attendance of one circle, on the dark card.
class _Today extends StatelessWidget {
  const _Today({required this.circle, required this.facts, required this.counts, required this.unmarked, required this.onRestPresent});

  final String circle, facts;
  final Map<String, int> counts;
  final int unmarked;
  final VoidCallback onRestPresent;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return DecoratedBox(
      decoration: BoxDecoration(color: UiColors.stage, borderRadius: BorderRadius.circular(AppTheme.card)),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              circle,
              style: const TextStyle(
                fontFamily: AppTokens.displayFont,
                fontSize: 23,
                height: 1.4,
                fontWeight: FontWeight.w700,
                color: Colors.white,
              ),
            ),
            Text(facts, style: const TextStyle(fontSize: 14, height: 1.5, color: UiColors.nightText)),
            const SizedBox(height: 12),
            Wrap(
              spacing: 20,
              runSpacing: 6,
              children: [
                for (final s in attendanceStatuses)
                  StateWord('${attendanceLabel(t, s)} ${counts[s] ?? 0}', attendanceColor(UiColors.dark, s), onNight: true),
              ],
            ),
            if (unmarked > 0) ...[
              const SizedBox(height: 10),
              Wrap(
                spacing: 12,
                runSpacing: 8,
                alignment: WrapAlignment.spaceBetween,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  StateWord(t.unmarkedN(unmarked), Colors.white, onNight: true),
                  FilledButton(
                    style: FilledButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: UiColors.night,
                      minimumSize: const Size(48, 48),
                      padding: const EdgeInsets.symmetric(horizontal: 14),
                      textStyle: const TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 15, fontWeight: FontWeight.w600),
                    ),
                    onPressed: onRestPresent,
                    child: Text(t.markRestPresent),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _StudentRow extends ConsumerWidget {
  const _StudentRow({required this.s, required this.mark, required this.effective});

  final CircleStudent s;
  final OutboxData? mark;
  final String? effective;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final wa = mark?.whatsappUrl;
    final c = context.ui;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SheetRow(
          key: ValueKey('student-${s.id}'),
          onTap: () => context.push('/teacher/student/${s.id}', extra: s.name),
          title: s.name,
          facts: joinFacts('، ', [s.levelLabel, t.memorizedN(s.memorized)]),
          trailing: s.due + s.weak == 0
              ? null
              : Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [if (s.due > 0) StateWord(t.dueN(s.due), UiColors.due), if (s.weak > 0) StateWord(t.weakN(s.weak), weakRed)],
                ),
          below: s.lastRangeLabel == null
              ? null
              : Wrap(
                  spacing: 10,
                  runSpacing: 2,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Text(joinFacts('، ', [s.lastRangeLabel, s.lastDate]), style: UiType.label.copyWith(color: c.mute)),
                    if (s.lastGrade != null) GradeMarks(s.lastGrade!),
                  ],
                ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 14),
          child: Row(
            children: [
              Expanded(
                child: SegmentedButton<String>(
                  key: ValueKey('attendance-${s.id}'),
                  emptySelectionAllowed: true,
                  showSelectedIcon: false,
                  segments: [
                    for (final st in attendanceStatuses)
                      // The icon lives inside the label (not ButtonSegment.icon): a segment icon forces
                      // 28dp of padding + an 8dp gap, leaving ~20dp for «معذور» on a 360dp phone.
                      ButtonSegment(
                        value: st,
                        tooltip: attendanceLabel(t, st),
                        label: OneLineLabel(attendanceLabel(t, st), icon: attendanceIcon(st), style: const TextStyle(fontSize: 12)),
                      ),
                  ],
                  selected: {?effective},
                  style: ButtonStyle(
                    visualDensity: VisualDensity.compact,
                    padding: const WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: 4)),
                    backgroundColor: WidgetStateProperty.resolveWith(
                      (states) => states.contains(WidgetState.selected) && effective != null
                          ? attendanceColor(c, effective!).withValues(alpha: .18)
                          : null,
                    ),
                    foregroundColor: WidgetStatePropertyAll(c.ink),
                  ),
                  onSelectionChanged: (sel) async {
                    if (sel.isEmpty) return;
                    await ref.read(teacherRepositoryProvider).markAttendance(s.id, sel.first);
                    unawaited(ref.read(syncNowProvider)());
                  },
                ),
              ),
              if (effective == 'absent' && wa != null)
                IconButton(
                  tooltip: t.notifyParentWhatsapp,
                  onPressed: () => launchUrl(Uri.parse(wa), mode: LaunchMode.externalApplication),
                  icon: Icon(Icons.chat_rounded, color: context.ui.good),
                ),
            ],
          ),
        ),
        if (mark?.status == 'pending')
          Padding(
            padding: const EdgeInsetsDirectional.only(start: 16, bottom: 12),
            child: Text(t.statusPending, style: UiType.label.copyWith(color: c.warn)),
          ),
      ],
    );
  }
}
