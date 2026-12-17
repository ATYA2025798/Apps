import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_colors.dart';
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

  Future<void> _run(Future<String?> Function() action) async {
    final t = AppLocalizations.of(context);
    setState(() => _busy = true);
    try {
      final msg = await action();
      ref.invalidate(sessionRosterProvider(widget.sessionId));
      ref.invalidate(trainerGroupsProvider);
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
    return Scaffold(
      appBar: AppBar(title: Text(value.value == null ? '' : t.sessionN(value.value!.$1.number))),
      body: switch (value) {
        AsyncData(value: (final session, final roster)) => RefreshIndicator(
          onRefresh: () async => ref.invalidate(sessionRosterProvider(widget.sessionId)),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              _Header(session: session, roster: roster),
              const SizedBox(height: 12),
              if (session.isScheduled)
                FilledButton.icon(
                  key: const Key('openSession'),
                  onPressed: _busy ? null : () => _run(() async {
                    await ref.read(trainerRepositoryProvider).open(widget.sessionId);
                    return null;
                  }),
                  icon: const Icon(Icons.play_arrow_rounded),
                  label: Text(t.openSession),
                ),
              if (session.isOpen) ...[
                FilledButton.icon(
                  key: const Key('showQr'),
                  style: FilledButton.styleFrom(backgroundColor: AppTokens.accent, foregroundColor: AppTokens.onAccent, minimumSize: const Size.fromHeight(64)),
                  onPressed: () => context.push('/trainer/groups/${session.groupId}/sessions/${session.id}/qr'),
                  icon: const Icon(Icons.qr_code_2_rounded, size: 32),
                  label: Text(t.showQr),
                ),
                const SizedBox(height: 8),
                OutlinedButton.icon(
                  key: const Key('closeSession'),
                  onPressed: _busy ? null : _close,
                  icon: const Icon(Icons.stop_rounded),
                  label: Text(t.closeSession),
                ),
              ],
              const SizedBox(height: 16),
              Text(t.manualAttendance, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              for (final r in roster)
                Card(
                  margin: const EdgeInsets.only(bottom: 6),
                  child: ListTile(
                    key: Key('roster-${r.studentId}'),
                    title: Text(r.name),
                    subtitle: r.method == null ? null : Text(r.methodLabel ?? attendanceMethodLabel(t, r.method!), style: const TextStyle(color: AppTokens.muted)),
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
                            child: StatusChip(label: r.statusLabel ?? t.notRecorded, color: attendanceColor(r.status)),
                          ),
                  ),
                ),
            ],
          ),
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(sessionRosterProvider(widget.sessionId))),
        _ => const LoadingList(),
      },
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
    final present = roster.where((r) => r.status == 'present' || r.status == 'late').length;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(session.courseTitle ?? '', style: Theme.of(context).textTheme.titleMedium),
                  Text('${session.date}  ${session.startTime}–${session.endTime}', textDirection: TextDirection.ltr),
                  if (session.topic != null) Text(session.topic!, style: const TextStyle(color: AppTokens.muted)),
                  const SizedBox(height: 6),
                  StatusChip(label: session.statusLabel, color: sessionColor(session.status)),
                ],
              ),
            ),
            Column(
              children: [
                Text('$present', key: const Key('presentCount'), style: Theme.of(context).textTheme.displaySmall?.copyWith(color: AppTokens.primary)),
                Text(t.presentCount(present, roster.length), style: const TextStyle(fontSize: 12)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
