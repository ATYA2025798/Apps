import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/trainer_repository.dart';
import 'trainer_providers.dart';

/// "حصصي اليوم وتسجيل الحضور": the trainer's sessions of a day with a switch per booking.
class SessionsScreen extends ConsumerWidget {
  const SessionsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final day = ref.watch(sessionDayProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text('${t.mySessions} · ${ymdOf(day)}'),
        actions: [
          IconButton(
            tooltip: t.previousDay,
            onPressed: () => ref.read(sessionDayProvider.notifier).shift(-1),
            icon: const Icon(Icons.chevron_right_rounded),
          ),
          IconButton(
            tooltip: t.today,
            onPressed: () => ref.read(sessionDayProvider.notifier).today(),
            icon: const Icon(Icons.today_rounded),
          ),
          IconButton(
            tooltip: t.nextDay,
            onPressed: () => ref.read(sessionDayProvider.notifier).shift(1),
            icon: const Icon(Icons.chevron_left_rounded),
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
  late final Map<int, bool> _marks = {
    for (final b in (widget.session['bookings'] as List).cast<Map>()) b['id'] as int: b['status'] == 'attended' || b['status'] == 'booked',
  };
  bool _busy = false;

  Future<void> _save() async {
    final t = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    setState(() => _busy = true);
    try {
      await ref.read(trainerRepositoryProvider).markAttendance(widget.session['id'] as int, _marks);
      messenger.showSnackBar(SnackBar(content: Text(t.saved)));
      ref.invalidate(trainerSessionsProvider);
    } catch (e) {
      messenger.showSnackBar(SnackBar(backgroundColor: AppTokens.danger, content: Text(errorMessage(t, e))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final s = widget.session;
    final bookings = (s['bookings'] as List).cast<Map>();
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('${s['local_time']} · ${s['class']['name']}', style: Theme.of(context).textTheme.titleMedium),
            Text(t.bookedCount(s['booked'] as int, s['capacity'] as int), style: const TextStyle(color: AppTokens.muted)),
            const Divider(),
            for (final b in bookings)
              SwitchListTile(
                key: Key('attend-${b['id']}'),
                contentPadding: EdgeInsets.zero,
                value: _marks[b['id']] ?? false,
                onChanged: (v) => setState(() => _marks[b['id'] as int] = v),
                title: Text((b['member'] as Map)['name'] as String),
                subtitle: Text(_marks[b['id']] == true ? t.bookingStatusAttended : t.bookingStatusNoShow),
              ),
            if (bookings.isNotEmpty)
              FilledButton.icon(
                key: Key('saveAttendance-${s['id']}'),
                onPressed: _busy ? null : _save,
                icon: const Icon(Icons.how_to_reg_rounded),
                label: Text(t.saveAttendance),
              ),
          ],
        ),
      ),
    );
  }
}
