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
import '../data/member_repository.dart';
import 'member_providers.dart';

/// Class schedule for 7 days with book / cancel. Rules (capacity, credits, section, subscription) are enforced
/// by the server; its Arabic message is shown as is.
class ClassesScreen extends ConsumerWidget {
  const ClassesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final week = ref.watch(weekOffsetProvider);
    final value = ref.watch(classesProvider);
    final rtl = Directionality.of(context) == TextDirection.rtl;
    return Scaffold(
      appBar: AppBar(
        title: Text(t.classes),
        actions: [
          IconButton(
            tooltip: t.previousWeek,
            onPressed: week == 0 ? null : () => ref.read(weekOffsetProvider.notifier).set(week - 1),
            icon: Icon(rtl ? Icons.chevron_right_rounded : Icons.chevron_left_rounded),
          ),
          IconButton(
            tooltip: t.nextWeek,
            onPressed: week >= 3 ? null : () => ref.read(weekOffsetProvider.notifier).set(week + 1),
            icon: Icon(rtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded),
          ),
        ],
      ),
      body: value.when(
        loading: () => const LoadingList(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(classesProvider)),
        data: (sessions) => RefreshIndicator(
          onRefresh: () => ref.refresh(classesProvider.future),
          child: sessions.isEmpty
              ? ListView(
                  children: [EmptyView(icon: Icons.event_busy_rounded, message: t.noClasses)],
                )
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    for (final entry in _byDay(sessions).entries)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 16),
                        child: Sheet(
                          title: dayTitle(context, entry.key),
                          children: [for (final s in entry.value) SessionTile(session: s)],
                        ),
                      ),
                  ],
                ),
        ),
      ),
    );
  }

  static Map<String, List<Json>> _byDay(List<Json> sessions) {
    final out = <String, List<Json>>{};
    for (final s in sessions) {
      out.putIfAbsent(s['local_date'] as String, () => []).add(s);
    }
    return out;
  }
}

class SessionTile extends ConsumerStatefulWidget {
  const SessionTile({super.key, required this.session, this.when});

  final Json session;

  /// The day, where the list is not split into days.
  final String? when;

  @override
  ConsumerState<SessionTile> createState() => _SessionTileState();
}

class _SessionTileState extends ConsumerState<SessionTile> {
  bool _busy = false;

  Future<void> _run(Future<String> Function() action) async {
    final t = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    setState(() => _busy = true);
    try {
      final msg = await action();
      messenger.showSnackBar(SnackBar(content: Text(msg)));
      ref.invalidate(classesProvider);
      ref.invalidate(bookingsProvider);
      ref.invalidate(membershipProvider);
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
    final mine = (s['my_booking'] as Map?)?.cast<String, dynamic>();
    final isBooked = mine != null && mine['status'] == 'booked';
    final cancelled = s['is_cancelled'] == true;
    final left = s['seats_left'] as int;
    final repo = ref.read(memberRepositoryProvider);

    Widget action;
    if (cancelled) {
      action = StateWord(t.cancelledSession, context.ui.mute);
    } else if (isBooked) {
      action = OutlinedButton(
        key: Key('cancel-${s['id']}'),
        style: OutlinedButton.styleFrom(minimumSize: const Size(64, 48)),
        onPressed: _busy
            ? null
            : () => _run(() async {
                final b = await repo.cancel(mine['id'] as int);
                return b['credit_refunded'] == true
                    ? '${t.bookingCancelled}. ${t.creditRefunded}'
                    : '${t.bookingCancelled}. ${t.creditNotRefunded}';
              }),
        child: Text(t.cancelBooking),
      );
    } else if (left <= 0) {
      action = StateWord(t.full, context.ui.mute);
    } else {
      action = FilledButton(
        key: Key('book-${s['id']}'),
        style: FilledButton.styleFrom(minimumSize: const Size(76, 48)),
        onPressed: _busy
            ? null
            : () => _run(() async {
                await repo.book(s['id'] as int);
                return t.bookingDone;
              }),
        child: Text(t.book),
      );
    }

    final c = context.ui;
    final all = s['capacity'] as int? ?? left;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 58,
            child: Align(
              alignment: AlignmentDirectional.centerStart,
              child: Text(
                s['local_time'] as String,
                textDirection: TextDirection.ltr,
                style: UiType.amount.copyWith(color: c.ink),
              ),
            ),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(s['class']['name'] as String, style: UiType.row.copyWith(color: c.ink)),
                Text(
                  joinFacts('، ', [s['trainer'] as String?, widget.when, s['section']?['name'] as String?]),
                  style: UiType.label.copyWith(color: c.mute),
                ),
                if (!cancelled) ...[
                  const SizedBox(height: 8),
                  SeatBar(all - left, all),
                  const SizedBox(height: 4),
                  Text(isBooked ? t.booked : t.seatsLeft(left), style: UiType.label.copyWith(color: isBooked ? c.good : c.mute)),
                ],
              ],
            ),
          ),
          const SizedBox(width: 14),
          action,
        ],
      ),
    );
  }
}
