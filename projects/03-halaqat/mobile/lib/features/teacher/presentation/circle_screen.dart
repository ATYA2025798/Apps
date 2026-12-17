import 'dart:async';
import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/one_line_label.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../../student/presentation/student_screen.dart' show Stars, attendanceColor, attendanceIcon, attendanceLabel, attendanceStatuses;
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
            Text(c.name, style: Theme.of(context).textTheme.headlineSmall),
            Text(
              [c.center, if (c.startsAt != null) '${c.startsAt}–${c.endsAt ?? ''}', data.date].whereType<String>().join(' · '),
              style: Theme.of(context).textTheme.bodySmall,
            ),
            const SizedBox(height: 12),
            _Summary(counts: counts, unmarked: unmarked),
            const SizedBox(height: 8),
            if (unmarked > 0)
              Align(
                alignment: AlignmentDirectional.centerEnd,
                child: TextButton.icon(
                  onPressed: () async {
                    final repo = ref.read(teacherRepositoryProvider);
                    for (final s in c.students.where((s) => effectiveMark(s, marks) == null)) {
                      await repo.markAttendance(s.id, 'present');
                    }
                    unawaited(ref.read(syncNowProvider)());
                  },
                  icon: const Icon(Icons.done_all_rounded),
                  label: Text(t.markRestPresent),
                ),
              ),
            for (final s in c.students) _StudentRow(s: s, mark: marks[s.id], effective: effectiveMark(s, marks)),
            const SizedBox(height: 16),
          ],
        ],
      ),
    );
  }
}

class _Summary extends StatelessWidget {
  const _Summary({required this.counts, required this.unmarked});

  final Map<String, int> counts;
  final int unmarked;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: [
        for (final s in attendanceStatuses)
          Chip(
            visualDensity: VisualDensity.compact,
            avatar: Icon(attendanceIcon(s), size: 18, color: attendanceColor(s)),
            label: Text('${attendanceLabel(t, s)} ${counts[s] ?? 0}'),
          ),
        Chip(visualDensity: VisualDensity.compact, label: Text(t.unmarkedN(unmarked))),
      ],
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
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(4, 4, 4, 10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            ListTile(
              key: ValueKey('student-${s.id}'),
              onTap: () => context.push('/teacher/student/${s.id}', extra: s.name),
              title: Text(s.name, style: Theme.of(context).textTheme.titleMedium),
              subtitle: Text(
                [
                  s.levelLabel,
                  t.memorizedN(s.memorized),
                  if (s.lastRangeLabel != null) '${t.lastRecitation}: ${s.lastRangeLabel}',
                ].join(' · '),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
              trailing: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  if (s.due > 0) _Pill(text: t.dueN(s.due), color: AppTokens.mushafReviewDue, dark: true),
                  if (s.weak > 0) ...[const SizedBox(height: 4), _Pill(text: t.weakN(s.weak), color: AppTokens.danger)],
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12),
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
                              ? attendanceColor(effective!).withValues(alpha: .18)
                              : null,
                        ),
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
                      icon: const Icon(Icons.chat_rounded, color: AppTokens.success),
                    ),
                ],
              ),
            ),
            if (mark?.status == 'pending')
              Padding(
                padding: const EdgeInsetsDirectional.only(start: 16, top: 4),
                child: Text(t.statusPending, style: Theme.of(context).textTheme.labelSmall?.copyWith(color: AppTokens.warning)),
              ),
            if (s.lastGrade != null)
              Padding(
                padding: const EdgeInsetsDirectional.only(start: 16, top: 4),
                child: Row(
                  children: [
                    Text('${s.lastDate}  ', style: Theme.of(context).textTheme.labelSmall),
                    Stars(grade: s.lastGrade!, size: 14),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _Pill extends StatelessWidget {
  const _Pill({required this.text, required this.color, this.dark = false});

  final String text;
  final Color color;
  final bool dark;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
    decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(999)),
    child: Text(
      text,
      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: dark ? const Color(0xFF1C2A20) : Colors.white),
    ),
  );
}
