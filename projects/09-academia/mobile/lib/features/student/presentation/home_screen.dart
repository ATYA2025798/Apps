import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/status_colors.dart';
import '../../academy/data/models.dart';

/// Spec §6 home: the next session + a big "scan attendance" button.
class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final auth = ref.watch(authProvider);
    final name = auth is SignedIn ? auth.user.name.split(' ').first : '';
    final schedule = ref.watch(scheduleProvider);
    final payments = ref.watch(installmentsProvider).value;
    final now = ref.read(clockProvider)();

    return Scaffold(
      appBar: AppBar(
        title: Text(t.hello(name)),
        actions: [
          IconButton(tooltip: t.catalog, icon: const Icon(Icons.travel_explore_rounded), onPressed: () => context.push('/catalog')),
          IconButton(tooltip: t.profile, icon: const Icon(Icons.person_rounded), onPressed: () => context.push('/profile')),
        ],
      ),
      body: StaleAsyncView<List<Session>>(
        value: schedule,
        onRefresh: () async {
          ref.invalidate(scheduleProvider);
          ref.invalidate(installmentsProvider);
          await ref.read(scheduleProvider.future);
        },
        builder: (sessions) {
          final next = nextSessionFor(sessions, now);
          final due = payments == null ? const <String, int>{} : unpaidTotals(payments.$1);
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Text(t.nextSession, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              if (next == null)
                Card(child: Padding(padding: const EdgeInsets.all(20), child: Text(t.noUpcoming)))
              else
                _NextSessionCard(session: next, isToday: _sameDay(next.startsAt.toLocal(), now)),
              const SizedBox(height: 20),
              SizedBox(
                height: 120,
                child: FilledButton.icon(
                  key: const Key('scanButton'),
                  style: FilledButton.styleFrom(
                    backgroundColor: AppTokens.accent,
                    foregroundColor: AppTokens.onAccent,
                    textStyle: const TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 22, fontWeight: FontWeight.w700),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppTokens.radiusLG)),
                  ),
                  onPressed: () => context.push('/student/scan'),
                  icon: const Icon(Icons.qr_code_scanner_rounded, size: 40),
                  label: Text(t.scanAttendance),
                ),
              ),
              const SizedBox(height: 8),
              Text(t.scanHint, textAlign: TextAlign.center, style: const TextStyle(color: AppTokens.muted)),
              if (due.isNotEmpty) ...[
                const SizedBox(height: 20),
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.payments_rounded, color: AppTokens.warning),
                    title: Text(t.totalDue),
                    subtitle: Text(due.entries.map((e) => formatMoney(e.value, e.key)).join(' + '), textDirection: TextDirection.ltr, textAlign: TextAlign.start),
                    trailing: const Icon(Icons.chevron_left_rounded),
                    onTap: () => context.go('/student/payments'),
                  ),
                ),
              ],
            ],
          );
        },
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

class _NextSessionCard extends StatelessWidget {
  const _NextSessionCard({required this.session, required this.isToday});

  final Session session;
  final bool isToday;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final s = session;
    return Card(
      key: const Key('nextSession'),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                if (isToday) ...[StatusChip(label: t.today, color: AppTokens.accent), const SizedBox(width: 8)],
                StatusChip(label: s.myStatusLabel ?? s.statusLabel, color: s.myStatus != null ? attendanceColor(s.myStatus) : sessionColor(s.status)),
              ],
            ),
            const SizedBox(height: 8),
            Text(s.courseTitle ?? '', style: Theme.of(context).textTheme.titleMedium),
            if (s.topic != null) Text(s.topic!, style: const TextStyle(color: AppTokens.muted)),
            const SizedBox(height: 8),
            Row(
              children: [
                const Icon(Icons.schedule_rounded, size: 18),
                const SizedBox(width: 6),
                Text('${s.date}  ${s.startTime}–${s.endTime}', textDirection: TextDirection.ltr),
              ],
            ),
            if (s.room != null)
              Row(children: [const Icon(Icons.meeting_room_rounded, size: 18), const SizedBox(width: 6), Text('${t.room}: ${s.room}')]),
            if (s.trainer != null)
              Row(children: [const Icon(Icons.person_rounded, size: 18), const SizedBox(width: 6), Text('${t.trainer}: ${s.trainer}')]),
          ],
        ),
      ),
    );
  }
}
