import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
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
    return Scaffold(
      appBar: AppBar(
        title: Text(t.classes),
        actions: [
          IconButton(
            tooltip: t.previousDay,
            onPressed: week == 0 ? null : () => ref.read(weekOffsetProvider.notifier).set(week - 1),
            icon: const Icon(Icons.chevron_right_rounded),
          ),
          IconButton(
            tooltip: t.nextDay,
            onPressed: week >= 3 ? null : () => ref.read(weekOffsetProvider.notifier).set(week + 1),
            icon: const Icon(Icons.chevron_left_rounded),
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
                    for (final entry in _byDay(sessions).entries) ...[
                      Padding(
                        padding: const EdgeInsets.only(top: 8, bottom: 6),
                        child: Text(entry.key, style: Theme.of(context).textTheme.titleMedium),
                      ),
                      for (final s in entry.value)
                        Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: SessionTile(session: s),
                        ),
                    ],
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
  const SessionTile({super.key, required this.session});

  final Json session;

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
      action = Text(t.cancelledSession, style: const TextStyle(color: AppTokens.muted));
    } else if (isBooked) {
      action = OutlinedButton(
        key: Key('cancel-${s['id']}'),
        onPressed: _busy
            ? null
            : () => _run(() async {
                final b = await repo.cancel(mine['id'] as int);
                return b['credit_refunded'] == true
                    ? '${t.bookingCancelled} — ${t.creditRefunded}'
                    : '${t.bookingCancelled} — ${t.creditNotRefunded}';
              }),
        child: Text(t.cancelBooking),
      );
    } else if (left <= 0) {
      action = Text(
        t.full,
        style: const TextStyle(color: AppTokens.danger, fontWeight: FontWeight.w700),
      );
    } else {
      action = FilledButton(
        key: Key('book-${s['id']}'),
        onPressed: _busy
            ? null
            : () => _run(() async {
                await repo.book(s['id'] as int);
                return t.bookingDone;
              }),
        child: Text(t.book),
      );
    }

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: [
            Container(
              width: 64,
              padding: const EdgeInsets.symmetric(vertical: 10),
              decoration: BoxDecoration(
                color: AppTokens.primary.withValues(alpha: .1),
                borderRadius: BorderRadius.circular(AppTokens.radiusMD),
              ),
              child: Text(
                s['local_time'] as String,
                textAlign: TextAlign.center,
                textDirection: TextDirection.ltr,
                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(s['class']['name'] as String, style: Theme.of(context).textTheme.titleMedium),
                  Text(
                    '${s['trainer'] ?? ''} · ${s['section']['name'] ?? ''}',
                    style: const TextStyle(color: AppTokens.muted, fontSize: 13),
                  ),
                  Text(
                    isBooked ? t.booked : t.seatsLeft(left),
                    style: TextStyle(color: isBooked ? AppTokens.primary : AppTokens.muted, fontSize: 13),
                  ),
                ],
              ),
            ),
            action,
          ],
        ),
      ),
    );
  }
}
