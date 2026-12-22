import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/bar_scene.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/trainer_repository.dart';
import 'trainer_providers.dart';

/// "حصصي اليوم وتسجيل الحضور": the trainer's sessions of a day with a switch per booking.
class SessionsScreen extends ConsumerWidget {
  const SessionsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final day = ref.watch(sessionDayProvider);
    final rtl = Directionality.of(context) == TextDirection.rtl;
    return Scaffold(
      appBar: AppBar(
        title: TitleWithName(t.mySessions, dayTitle(context, ymdOf(day))),
        actions: [
          IconButton(
            tooltip: t.previousDay,
            onPressed: () => ref.read(sessionDayProvider.notifier).shift(-1),
            icon: Icon(rtl ? Icons.chevron_right_rounded : Icons.chevron_left_rounded),
          ),
          IconButton(
            tooltip: t.today,
            onPressed: () => ref.read(sessionDayProvider.notifier).today(),
            icon: const Icon(Icons.today_rounded),
          ),
          IconButton(
            tooltip: t.nextDay,
            onPressed: () => ref.read(sessionDayProvider.notifier).shift(1),
            icon: Icon(rtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded),
          ),
        ],
      ),
      body: ref
          .watch(trainerSessionsProvider)
          .when(
            loading: () => const LoadingList(count: 2),
            error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(trainerSessionsProvider)),
            data: (items) => RefreshIndicator(
              onRefresh: () => ref.refresh(trainerSessionsProvider.future),
              child: items.isEmpty
                  ? ListView(
                      children: [EmptyView(icon: Icons.event_busy_rounded, message: t.noSessionsToday)],
                    )
                  : ListView(
                      padding: const EdgeInsets.all(16),
                      children: [for (final s in items) _SessionCard(session: s)],
                    ),
            ),
          ),
    );
  }
}

class _SessionCard extends ConsumerStatefulWidget {
  const _SessionCard({required this.session});

  final Json session;

  @override
  ConsumerState<_SessionCard> createState() => _SessionCardState();
}

class _SessionCardState extends ConsumerState<_SessionCard> {
  /// Only what the trainer touched since the last save; the rest follows the server.
  final Map<int, bool> _touched = {};
  bool _busy = false;

  /// Attendance not taken yet: the server turns a started booking into no_show by itself, which is not the trainer's word.
  static bool _open(Map b) => b['status'] == 'booked' || b['marked'] == false;

  /// Present unless the trainer said otherwise.
  bool _present(Map b) => _touched[b['id']] ?? (_open(b) || b['status'] == 'attended');

  Future<void> _save() async {
    final t = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    setState(() => _busy = true);
    try {
      await ref.read(trainerRepositoryProvider).markAttendance(widget.session['id'] as int, {
        for (final b in (widget.session['bookings'] as List).cast<Map>()) b['id'] as int: _present(b),
      });
      _touched.clear();
      messenger.showSnackBar(SnackBar(content: Text(t.saved)));
    } catch (e) {
      messenger.showSnackBar(SnackBar(backgroundColor: AppTokens.danger, content: Text(errorMessage(t, e))));
    } finally {
      // also after a refusal: a member may have cancelled meanwhile
      if (mounted) {
        ref.invalidate(trainerSessionsProvider);
        setState(() => _busy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final s = widget.session;
    final bookings = (s['bookings'] as List).cast<Map>();
    final c = context.ui;
    final booked = s['booked'] as int, all = s['capacity'] as int;
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Sheet(
        children: [
          SheetRow(
            title: s['class']['name'] as String,
            below: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const SizedBox(height: 4),
                SeatBar(booked, all),
                const SizedBox(height: 4),
                Text(t.bookedCount(booked, all), style: UiType.label.copyWith(color: c.mute)),
              ],
            ),
            trailing: Text(
              s['local_time'] as String,
              textDirection: TextDirection.ltr,
              style: UiType.figure.copyWith(color: c.ink),
            ),
          ),
          for (final b in bookings)
            SwitchListTile(
              key: Key('attend-${b['id']}'),
              value: _present(b),
              onChanged: (v) => setState(() => _touched[b['id'] as int] = v),
              title: Text((b['member'] as Map)['name'] as String, style: UiType.row.copyWith(color: c.ink)),
              subtitle: Text(
                _open(b) && !_touched.containsKey(b['id'])
                    ? t.notMarkedYet
                    : (_present(b) ? t.bookingStatusAttended : t.bookingStatusNoShow),
                style: UiType.label.copyWith(color: _present(b) && !(_open(b) && !_touched.containsKey(b['id'])) ? c.good : c.mute),
              ),
            ),
          if (bookings.isNotEmpty)
            Padding(
              padding: const EdgeInsets.all(16),
              child: FilledButton(key: Key('saveAttendance-${s['id']}'), onPressed: _busy ? null : _save, child: Text(t.saveAttendance)),
            ),
        ],
      ),
    );
  }
}
