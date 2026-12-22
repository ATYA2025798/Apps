import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/cached_api.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/grade_marks.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import 'mushaf_map_view.dart';
import 'student_providers.dart';

/// One student: mushaf map, today's review wird, recitation history, attendance.
/// Teachers get a "record recitation" button; parents see the same tabs read-only.
class StudentScreen extends ConsumerWidget {
  const StudentScreen({super.key, required this.studentId, this.name, this.canRecord = false});

  final int studentId;
  final String? name;
  final bool canRecord;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final profile = ref.watch(studentProfileProvider(studentId)).value?.data['data'] as Json?;
    // The teacher calls the parent, the parent calls the center.
    final contact = profile?[canRecord ? 'parent' : 'circle'] as Json?;
    final phone = contact?[canRecord ? 'phone' : 'center_phone'] as String?;
    return DefaultTabController(
      length: 4,
      child: Scaffold(
        appBar: AppBar(
          title: Text(profile?['name'] as String? ?? name ?? t.student),
          actions: [
            if (phone != null)
              IconButton(
                key: const ValueKey('call'),
                tooltip: canRecord ? t.callParent : t.callCenter,
                onPressed: () => launchUrl(Uri(scheme: 'tel', path: phone)),
                icon: const Icon(Icons.call_rounded),
              ),
          ],
          bottom: TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            labelColor: context.ui.ink,
            unselectedLabelColor: context.ui.mute,
            indicatorColor: context.ui.link,
            dividerColor: Colors.transparent,
            tabs: [
              Tab(text: t.tabMap),
              Tab(text: t.tabWird),
              Tab(text: t.tabHistory),
              Tab(text: t.tabAttendance),
            ],
          ),
        ),
        bottomNavigationBar: canRecord
            ? ActionDock(
                children: [
                  FilledButton.icon(
                    onPressed: () => context.push('/teacher/student/$studentId/recite', extra: profile?['name'] ?? name),
                    icon: const Icon(Icons.mic_rounded),
                    label: Text(t.recordRecitation),
                  ),
                ],
              )
            : null,
        body: TabBarView(
          children: [
            _MapTab(studentId: studentId),
            _WirdTab(studentId: studentId),
            _HistoryTab(studentId: studentId),
            _AttendanceTab(studentId: studentId),
          ],
        ),
      ),
    );
  }
}

class _MapTab extends ConsumerWidget {
  const _MapTab({required this.studentId});

  final int studentId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final meta = ref.watch(quranMetaProvider).value;
    final lang = Localizations.localeOf(context).languageCode;
    return CachedView(
      value: ref.watch(studentMapProvider(studentId)),
      onRetry: () => ref.invalidate(studentMapProvider(studentId)),
      builder: (d) {
        if (meta == null) return const LoadingList();
        return RefreshIndicator(
          onRefresh: () => ref.refresh(studentMapProvider(studentId).future),
          child: MushafMapView(
            compact: d['compact'] as String,
            juzOfPage: [for (final p in meta.pages) p.juz],
            onPageTap: (page, s) => ScaffoldMessenger.of(context)
              ..hideCurrentSnackBar()
              ..showSnackBar(SnackBar(content: Text(joinFacts('، ', [t.pageN(page), meta.pageLabel(page, lang), cellLabel(t, s)])))),
          ),
        );
      },
    );
  }
}

class _WirdTab extends ConsumerWidget {
  const _WirdTab({required this.studentId});

  final int studentId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return CachedView(
      value: ref.watch(studentWirdProvider(studentId)),
      onRetry: () => ref.invalidate(studentWirdProvider(studentId)),
      builder: (d) {
        final ranges = (d['ranges'] as List).cast<Json>();
        final pages = (d['pages'] as List).cast<Json>();
        if (pages.isEmpty) return EmptyView(icon: Icons.task_alt_rounded, message: t.wirdEmpty);
        return RefreshIndicator(
          onRefresh: () => ref.refresh(studentWirdProvider(studentId).future),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Text(t.wirdSummary(pages.length, d['due_total'] as int), style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 2),
              Text(t.wirdHint, style: UiType.label.copyWith(color: context.ui.mute)),
              const SizedBox(height: 14),
              Sheet(
                children: [
                  for (final r in ranges)
                    SheetRow(
                      title: r['label'] as String,
                      below: Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: [
                            for (final p in pages.where(
                              (p) => (p['page'] as int) >= (r['from'] as int) && (p['page'] as int) <= (r['to'] as int),
                            ))
                              PageCell(p['page'] as int, cellFromChar(p['status'] == 'weak' ? 'w' : 'd')),
                          ],
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),
        );
      },
    );
  }
}

class _HistoryTab extends ConsumerWidget {
  const _HistoryTab({required this.studentId});

  final int studentId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final local = ref.watch(_localRecitationsProvider(studentId)).value ?? const [];
    final meta = ref.watch(quranMetaProvider).value;
    final lang = Localizations.localeOf(context).languageCode;
    return CachedView(
      value: ref.watch(studentRecitationsProvider(studentId)),
      onRetry: () => ref.invalidate(studentRecitationsProvider(studentId)),
      builder: (d) {
        final rows = (d['data'] as List).cast<Json>();
        if (rows.isEmpty && local.isEmpty) return EmptyView(icon: Icons.history_rounded, message: t.historyEmpty);
        return RefreshIndicator(
          onRefresh: () => ref.refresh(studentRecitationsProvider(studentId).future),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Sheet(
                children: [
                  for (final o in local)
                    SheetRow(
                      title: meta?.rangeLabel(jsonDecode(o.payload) as Json, lang) ?? t.localRecitation,
                      facts: joinFacts('، ', [t.localRecitation, o.status == 'error' ? (o.lastError ?? t.statusRejected) : t.statusPending]),
                      trailing: Icon(
                        o.status == 'error' ? Icons.error_outline_rounded : Icons.cloud_upload_outlined,
                        color: o.status == 'error' ? context.ui.bad : context.ui.mute,
                      ),
                    ),
                  for (final r in rows) RecitationTile(r: r),
                ],
              ),
            ],
          ),
        );
      },
    );
  }
}

final _localRecitationsProvider = StreamProvider.autoDispose.family<List<OutboxData>, int>(
  (ref, id) => ref.read(dbProvider).watchLocalRecitations(id),
);

class RecitationTile extends StatelessWidget {
  const RecitationTile({super.key, required this.r});

  final Json r;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final grade = r['grade'] as int;
    final pages = r['pages'] as Json;
    final note = r['note'] as String?;
    return SheetRow(
      title: r['range_label'] as String,
      facts: joinFacts('، ', [
        r['type_label'] as String,
        r['recited_on'] as String,
        pages['from'] == pages['to'] ? t.pageN(pages['from'] as int) : t.pagesRange(pages['from'] as int, pages['to'] as int),
        if ((r['mistakes'] as int? ?? 0) > 0) t.mistakesN(r['mistakes'] as int),
      ]),
      trailing: GradeMarks(grade),
      below: note == null ? null : Text(note, style: UiType.label.copyWith(color: context.ui.text)),
    );
  }
}

class _AttendanceTab extends ConsumerWidget {
  const _AttendanceTab({required this.studentId});

  final int studentId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return CachedView(
      value: ref.watch(studentAttendanceProvider(studentId)),
      onRetry: () => ref.invalidate(studentAttendanceProvider(studentId)),
      builder: (d) {
        final rows = (d['data'] as List).cast<Json>();
        if (rows.isEmpty) return EmptyView(icon: Icons.event_available_rounded, message: t.attendanceEmpty);
        final counts = <String, int>{};
        for (final r in rows) {
          counts[r['status'] as String] = (counts[r['status']] ?? 0) + 1;
        }
        return ListView(
          padding: const EdgeInsets.all(16),
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(AppTheme.card),
              child: ColoredBox(
                color: UiColors.night,
                child: StageFigures([for (final s in attendanceStatuses) StageFigure('${counts[s] ?? 0}', attendanceLabel(t, s))]),
              ),
            ),
            const SizedBox(height: 16),
            Sheet(
              children: [
                for (final r in rows)
                  Fact(
                    r['date'] as String,
                    attendanceLabel(t, r['status'] as String),
                    trailing: Icon(
                      attendanceIcon(r['status'] as String),
                      size: 20,
                      color: attendanceColor(context.ui, r['status'] as String),
                    ),
                  ),
              ],
            ),
          ],
        );
      },
    );
  }
}

const attendanceStatuses = ['present', 'late', 'absent', 'excused'];

IconData attendanceIcon(String s) => switch (s) {
  'present' => Icons.check_circle_rounded,
  'late' => Icons.schedule_rounded,
  'absent' => Icons.cancel_rounded,
  _ => Icons.info_rounded,
};

Color attendanceColor(UiColors c, String s) => switch (s) {
  'present' => c.good,
  'late' => c.warn,
  'absent' => c.bad,
  _ => c.mute,
};

String attendanceLabel(AppLocalizations t, String s) => switch (s) {
  'present' => t.present,
  'late' => t.late,
  'absent' => t.absent,
  _ => t.excused,
};
