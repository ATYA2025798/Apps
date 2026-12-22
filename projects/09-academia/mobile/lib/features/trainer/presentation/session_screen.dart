import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/academy_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_colors.dart';
import '../../../core/widgets/surfaces.dart';
import '../../academy/data/models.dart';
import '../data/trainer_models.dart';

/// Session control: open → QR (full screen) → manual corrections → close (absences recorded by the server).
class SessionScreen extends ConsumerStatefulWidget {
  const SessionScreen({super.key, required this.sessionId});

  final int sessionId;

  @override
  ConsumerState<SessionScreen> createState() => _SessionScreenState();
}

class _SessionScreenState extends ConsumerState<SessionScreen> {
  bool _busy = false;

  /// The group page behind this screen shows the same session: its state, its count and the students' percentages.
  void _refresh() {
    final groupId = ref.read(sessionRosterProvider(widget.sessionId)).value?.$1.groupId;
    ref.invalidate(sessionRosterProvider(widget.sessionId));
    ref.invalidate(trainerGroupsProvider);
    if (groupId != null) {
      ref.invalidate(groupSessionsProvider(groupId));
      ref.invalidate(groupStudentsProvider(groupId));
    }
  }

  Future<void> _run(Future<String?> Function() action) async {
    final t = AppLocalizations.of(context);
    setState(() => _busy = true);
    try {
      final msg = await action();
      _refresh();
      if (msg != null && mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _close() async {
    final t = AppLocalizations.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        content: Text(t.closeConfirm),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t.cancel)),
          FilledButton(key: const Key('confirmClose'), onPressed: () => Navigator.pop(c, true), child: Text(t.closeSession)),
        ],
      ),
    );
    if (ok == true) await _run(() async => (await ref.read(trainerRepositoryProvider).close(widget.sessionId)).$1);
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(sessionRosterProvider(widget.sessionId));
    final c = context.ui;
    final session = value.value?.$1;
    return Scaffold(
      appBar: session == null ? AppBar() : null,
      body: switch (value) {
        AsyncData(value: (final session, final roster)) => RefreshIndicator(
          onRefresh: () async => ref.invalidate(sessionRosterProvider(widget.sessionId)),
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              _Header(session: session, roster: roster),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Sheet(
                  title: t.manualAttendance,
                  children: [
                    for (final r in roster)
                      SheetRow(
                        key: Key('roster-${r.studentId}'),
                        title: r.name,
                        facts: r.method == null ? null : (r.methodLabel ?? attendanceMethodLabel(t, r.method!)),
                        trailing: session.isScheduled
                            ? null
                            : PopupMenuButton<String>(
                                key: Key('mark-${r.studentId}'),
                                enabled: !_busy,
                                onSelected: (st) => _run(() async {
                                  await ref.read(trainerRepositoryProvider).mark(widget.sessionId, r.studentId, st);
                                  return null;
                                }),
                                itemBuilder: (_) => [
                                  for (final st in const ['present', 'late', 'absent', 'excused'])
                                    PopupMenuItem(value: st, child: Text(_label(t, st))),
                                ],
                                child: Container(
                                  constraints: const BoxConstraints(minHeight: 44),
                                  padding: const EdgeInsetsDirectional.only(start: 12, end: 6),
                                  decoration: BoxDecoration(
                                    border: Border.all(color: c.line),
                                    borderRadius: BorderRadius.circular(AppTheme.control),
                                  ),
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      StateWord(r.statusLabel ?? t.notRecorded, attendanceColor(context, r.status)),
                                      Icon(Icons.arrow_drop_down_rounded, color: c.mute),
                                    ],
                                  ),
                                ),
                              ),
                      ),
                  ],
                ),
              ),
            ],
          ),
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(sessionRosterProvider(widget.sessionId))),
        _ => const LoadingList(),
      },
      bottomNavigationBar: session == null || !(session.isScheduled || session.isOpen)
          ? null
          : ActionDock(
              children: [
                if (session.isScheduled)
                  FilledButton(
                    key: const Key('openSession'),
                    onPressed: _busy
                        ? null
                        : () => _run(() async {
                            await ref.read(trainerRepositoryProvider).open(widget.sessionId);
                            return null;
                          }),
                    child: Text(t.openSession),
                  )
                else ...[
                  FilledButton.icon(
                    key: const Key('showQr'),
                    onPressed: () async {
                      await context.push('/trainer/groups/${session.groupId}/sessions/${session.id}/qr');
                      if (mounted) _refresh(); // whoever scanned meanwhile
                    },
                    icon: const Icon(Icons.qr_code_2_rounded, size: 24),
                    label: Text(t.showQr),
                  ),
                  OutlinedButton(key: const Key('closeSession'), onPressed: _busy ? null : _close, child: Text(t.closeSession)),
                ],
              ],
            ),
    );
  }
}

String _label(AppLocalizations t, String status) => switch (status) {
  'present' => t.statusPresent,
  'late' => t.statusLate,
  'absent' => t.statusAbsent,
  _ => t.statusExcused,
};

class _Header extends StatelessWidget {
  const _Header({required this.session, required this.roster});

  final Session session;
  final List<RosterRow> roster;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final here = {
      for (final (i, r) in roster.indexed)
        if (r.status == 'present' || r.status == 'late') i,
    };
    return Stage(
      back: true,
      title: session.courseTitle ?? t.sessionN(session.number),
      note: joinFacts('، ', [t.sessionN(session.number), session.date.replaceAll('-', '/'), '${session.startTime}–${session.endTime}']),
      scene: HallScene(seats: roster.length, here: here, open: session.isOpen),
      sceneHeight: 230,
      footer: Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.baseline,
          textBaseline: TextBaseline.alphabetic,
          children: [
            Text(
              '${here.length}',
              key: const Key('presentCount'),
              style: UiType.figure.copyWith(color: here.isEmpty ? Colors.white : UiColors.here),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(t.presentOf(roster.length), style: const TextStyle(fontSize: 15, color: Colors.white)),
            ),
            StateWord(session.statusLabel, session.isOpen ? const Color(0xFF5FCB98) : UiColors.nightText, onNight: true),
          ],
        ),
      ),
    );
  }
}
