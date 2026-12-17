import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/cached_api.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import 'mushaf_map_view.dart';
import 'student_providers.dart';

/// One student: mushaf map · today's review wird · recitation history · attendance.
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
    return DefaultTabController(
      length: 4,
      child: Scaffold(
        appBar: AppBar(
          title: Text(profile?['name'] as String? ?? name ?? t.student),
          bottom: TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            labelColor: Theme.of(context).appBarTheme.foregroundColor,
            unselectedLabelColor: Theme.of(context).appBarTheme.foregroundColor?.withValues(alpha: .7),
            indicatorColor: AppTokens.accent,
            tabs: [
              Tab(text: t.tabMap),
              Tab(text: t.tabWird),
              Tab(text: t.tabHistory),
              Tab(text: t.tabAttendance),
            ],
          ),
        ),
        floatingActionButton: canRecord
            ? FloatingActionButton.extended(
                onPressed: () => context.push('/teacher/student/$studentId/recite', extra: profile?['name'] ?? name),
                icon: const Icon(Icons.mic_rounded),
                label: Text(t.recordRecitation),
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
              ..showSnackBar(SnackBar(content: Text('${t.pageN(page)} — ${meta.pageLabel(page, lang)} — ${cellLabel(t, s)}'))),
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
              const SizedBox(height: 4),
              Text(t.wirdHint, style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 12),
              for (final r in ranges)
                Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    leading: const Icon(Icons.menu_book_rounded, color: AppTokens.primary),
                    title: Text(r['label'] as String),
                    subtitle: Text(r['from'] == r['to'] ? t.pageN(r['from'] as int) : t.pagesRange(r['from'] as int, r['to'] as int)),
                  ),
                ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [
                  for (final p in pages)
                    Chip(
                      avatar: CircleAvatar(backgroundColor: cellColor(cellFromChar(p['status'] == 'weak' ? 'w' : 'd')), radius: 6),
                      label: Text('${p['page']}'),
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
              for (final o in local)
                Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    leading: Icon(
                      o.status == 'error' ? Icons.error_outline_rounded : Icons.cloud_upload_outlined,
                      color: o.status == 'error' ? AppTokens.danger : AppTokens.warning,
                    ),
                    title: Text(t.localRecitation),
                    subtitle: Text(o.status == 'error' ? (o.lastError ?? t.statusRejected) : t.statusPending),
                  ),
                ),
              for (final r in rows) RecitationTile(r: r),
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
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: ListTile(
        title: Text(r['range_label'] as String),
        subtitle: Text(
          '${r['type_label']} · ${r['recited_on']} · '
          '${pages['from'] == pages['to'] ? t.pageN(pages['from'] as int) : t.pagesRange(pages['from'] as int, pages['to'] as int)}'
          '${(r['mistakes'] as int? ?? 0) > 0 ? ' · ${t.mistakesN(r['mistakes'] as int)}' : ''}'
          '${r['note'] != null ? '\n${r['note']}' : ''}',
        ),
        trailing: Stars(grade: grade),
      ),
    );
  }
}

class Stars extends StatelessWidget {
  const Stars({super.key, required this.grade, this.size = 16});

  final int grade;
  final double size;

  @override
  Widget build(BuildContext context) => Semantics(
    label: AppLocalizations.of(context).gradeOf(grade),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        for (var i = 1; i <= 5; i++)
          Icon(
            i <= grade ? Icons.star_rounded : Icons.star_outline_rounded,
            size: size,
            color: grade <= 2 ? AppTokens.danger : AppTokens.accent,
          ),
      ],
    ),
  );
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
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final s in attendanceStatuses)
                  Chip(
                    avatar: Icon(attendanceIcon(s), size: 18, color: attendanceColor(s)),
                    label: Text('${attendanceLabel(t, s)}: ${counts[s] ?? 0}'),
                  ),
              ],
            ),
            const SizedBox(height: 12),
            for (final r in rows)
              ListTile(
                dense: true,
                leading: Icon(attendanceIcon(r['status'] as String), color: attendanceColor(r['status'] as String)),
                title: Text(r['date'] as String),
                trailing: Text(attendanceLabel(t, r['status'] as String)),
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

Color attendanceColor(String s) => switch (s) {
  'present' => AppTokens.success,
  'late' => AppTokens.warning,
  'absent' => AppTokens.danger,
  _ => AppTokens.info,
};

String attendanceLabel(AppLocalizations t, String s) => switch (s) {
  'present' => t.present,
  'late' => t.late,
  'absent' => t.absent,
  _ => t.excused,
};
