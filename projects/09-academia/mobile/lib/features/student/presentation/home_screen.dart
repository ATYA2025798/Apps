import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/academy_scene.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/status_colors.dart';
import '../../academy/data/models.dart';

/// The hall of the student's next session with their own seat in it, and the scan button under the thumb.
class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final auth = ref.watch(authProvider);
    final name = auth is SignedIn ? auth.user.name.split(' ').first : '';
    final payments = ref.watch(installmentsProvider).value;
    final now = ref.read(clockProvider)();

    return Scaffold(
      body: StaleAsyncView<List<Session>>(
        value: ref.watch(scheduleProvider),
        onRefresh: () async {
          ref.invalidate(scheduleProvider);
          ref.invalidate(installmentsProvider);
          await ref.read(scheduleProvider.future);
        },
        builder: (sessions) {
          final next = nextSessionFor(sessions, now);
          final came = next?.myStatus == 'present' || next?.myStatus == 'late';
          final due = payments == null ? const <String, int>{} : unpaidTotals(payments.$1);
          return ListView(
            padding: EdgeInsets.zero,
            children: [
              Stage(
                title: t.hello(name),
                note: next == null ? t.noUpcoming : (came ? t.seatTaken : t.seatWaiting),
                scene: HallScene.student(present: came, open: next?.isOpen ?? false),
                sceneHeight: 250,
                actions: [
                  IconButton(tooltip: t.catalog, icon: const Icon(Icons.menu_book_rounded), onPressed: () => context.push('/catalog')),
                  IconButton(tooltip: t.profile, icon: const Icon(Icons.person_rounded), onPressed: () => context.push('/profile')),
                ],
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Said here too: whoever opens the app before leaving home reads this page, not the schedule.
                    for (final s in sessions.where((s) => s.status == 'cancelled' && _sameDay(DateTime.parse(s.date), now))) ...[
                      Sheet(
                        key: Key('cancelled-${s.id}'),
                        children: [
                          SheetRow(
                            title: s.courseTitle ?? '',
                            facts: '${t.today}، ${s.startTime}',
                            trailing: StateWord(s.statusLabel, sessionColor(context, s.status)),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),
                    ],
                    if (next != null) _NextSession(session: next, isToday: _sameDay(next.startsAt.toLocal(), now)),
                    if (due.isNotEmpty) ...[
                      const SizedBox(height: 16),
                      Sheet(
                        children: [
                          SheetRow(
                            title: t.totalDue,
                            trailing: Text(
                              due.entries.map((e) => formatMoney(e.value, e.key)).join(' + '),
                              textDirection: TextDirection.ltr,
                              style: UiType.amount.copyWith(color: context.ui.ink),
                            ),
                            onTap: () => context.go('/student/payments'),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ],
          );
        },
      ),
      bottomNavigationBar: ActionDock(
        children: [
          FilledButton.icon(
            key: const Key('scanButton'),
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(60)),
            onPressed: () => context.push('/student/scan'),
            icon: const Icon(Icons.qr_code_scanner_rounded, size: 26),
            label: Text(t.scanAttendance),
          ),
        ],
      ),
    );
  }
}

bool _sameDay(DateTime a, DateTime b) => a.year == b.year && a.month == b.month && a.day == b.day;

/// The first session that is open, or scheduled and not yet over.
Session? nextSessionFor(List<Session> sessions, DateTime now) {
  for (final s in sessions) {
    if (s.isOpen) return s;
  }
  for (final s in sessions) {
    if (s.isScheduled && s.startsAt.add(const Duration(hours: 3)).isAfter(now)) return s;
  }
  return null;
}

class _NextSession extends StatelessWidget {
  const _NextSession({required this.session, required this.isToday});

  final Session session;
  final bool isToday;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final s = session;
    final c = context.ui;
    final day = DateFormat.MMMEd(Localizations.localeOf(context).languageCode).format(DateTime.parse(s.date));
    return Sheet(
      key: const Key('nextSession'),
      title: t.nextSession,
      trailing: StateWord(
        s.myStatusLabel ?? s.statusLabel,
        s.myStatus != null ? attendanceColor(context, s.myStatus) : sessionColor(context, s.status),
      ),
      divided: false,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.baseline,
            textBaseline: TextBaseline.alphabetic,
            children: [
              Text(isToday ? t.today : day, style: UiType.figure.copyWith(fontSize: 22, color: c.ink)),
              const SizedBox(width: 10),
              Text(
                '${s.startTime}–${s.endTime}',
                textDirection: TextDirection.ltr,
                style: UiType.figure.copyWith(fontSize: 22, color: c.ink),
              ),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 6, 16, 14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(s.courseTitle ?? '', style: UiType.row.copyWith(color: c.ink)),
              if (s.topic != null) Text(s.topic!, style: UiType.label.copyWith(color: c.mute)),
            ],
          ),
        ),
        const Divider(),
        if (s.room != null) Fact(t.room, s.room!),
        if (s.room != null && s.trainer != null) const Divider(),
        if (s.trainer != null) Fact(t.trainer, s.trainer!),
      ],
    );
  }
}
