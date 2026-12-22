import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/realtime/queue_live.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/hall_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/ticket_repository.dart';

final myQueueProvider = FutureProvider.autoDispose<QueueStatus>((ref) => ref.read(ticketRepositoryProvider).myQueue(), retry: noAutoRetry);

/// Spec §6 "تذكرتي": my number, the hall with the people before me, the number being served, estimated time,
/// and an alert when 3 or fewer are before me. Live over Reverb; polling every 15 s as fallback.
class TicketScreen extends ConsumerStatefulWidget {
  const TicketScreen({super.key});

  @override
  ConsumerState<TicketScreen> createState() => _TicketScreenState();
}

class _TicketScreenState extends ConsumerState<TicketScreen> {
  QueueLive? _live;
  String? _channel;
  final Set<String> _alerted = {};

  void _follow(String channel) {
    if (_channel == channel && _live != null) return;
    _live?.dispose();
    _channel = channel;
    _live = ref.read(queueLiveFactoryProvider)(channel, () {
      if (mounted) ref.invalidate(myQueueProvider);
    });
  }

  @override
  void dispose() {
    _live?.dispose();
    super.dispose();
  }

  void _maybeAlert(MyTicket tk) {
    final key = tk.isCalled ? 'called-${tk.id}' : (tk.approaching ? 'near-${tk.id}' : null);
    if (key == null || !_alerted.add(key)) return;
    HapticFeedback.heavyImpact();
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(myQueueProvider);
    ref.listen(myQueueProvider, (_, next) {
      final s = next.value;
      if (s == null) return;
      final open = s.open;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        _follow(open.isEmpty ? '' : open.first.channel);
        for (final tk in open) {
          _maybeAlert(tk);
        }
      });
    });
    if (_live == null) WidgetsBinding.instance.addPostFrameCallback((_) => mounted && _live == null ? _follow('') : null);

    return switch (value) {
      AsyncData(:final value) => Scaffold(
        body: RefreshIndicator(
          onRefresh: () => ref.refresh(myQueueProvider.future),
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              if (value.open.isEmpty) Stage(title: t.myTicket, scene: const HallScene(), sceneHeight: 220),
              for (final (i, tk) in value.open.indexed) ...[
                if (i > 0) const SizedBox(height: 12),
                MediaQuery.removePadding(
                  context: context,
                  removeTop: i > 0,
                  child: _Turn(ticket: tk, live: i == 0 ? _live : null),
                ),
              ],
              if (value.stale) const StaleNote(),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  spacing: 12,
                  children: [
                    for (final tk in value.open)
                      if (tk.approaching) Notice(t.turnApproaching(tk.ahead!), icon: Icons.directions_walk_rounded, color: context.ui.warn),
                    for (final tk in value.skipped)
                      Notice(t.skippedTurn(tk.number, tk.doctorName), icon: Icons.person_off_rounded, color: context.ui.bad),
                    for (final p in value.pending) ...[
                      if (p.notice != null) Notice(p.notice!, icon: Icons.event_busy_rounded, color: context.ui.warn),
                      Notice(t.awaitingCheckIn(p.time, p.doctorName), icon: Icons.how_to_reg_rounded, color: context.ui.action),
                    ],
                    if (value.open.isEmpty && value.pending.isEmpty && value.skipped.isEmpty) ...[
                      Text(t.noTicket, style: UiType.row.copyWith(color: context.ui.ink)),
                      Text(t.noTicketHint, style: TextStyle(fontSize: 15, height: 1.6, color: context.ui.text)),
                      Align(
                        alignment: AlignmentDirectional.centerStart,
                        child: FilledButton(onPressed: () => context.go('/patient/book'), child: Text(t.bookNow)),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
      AsyncError(:final error) => Scaffold(
        appBar: AppBar(title: Text(t.myTicket)),
        body: ErrorView(error: error, onRetry: () => ref.invalidate(myQueueProvider)),
      ),
      _ => Scaffold(
        appBar: AppBar(title: Text(t.myTicket)),
        body: const LoadingList(count: 2),
      ),
    };
  }
}

/// One turn: the hall, and under it my number. Coral floods the panel only while I am being called.
class _Turn extends StatelessWidget {
  const _Turn({required this.ticket, this.live});

  final MyTicket ticket;
  final QueueLive? live;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final called = ticket.isCalled, waiting = ticket.status == 'waiting';
    final ink = called ? const Color(0xFF2A0D02) : Colors.white;
    return Stage(
      key: Key('ticket-${ticket.id}'),
      title: ticket.doctorName,
      note: ticket.room == null ? null : t.room(ticket.room!),
      actions: [if (live != null) _LiveState(live!)],
      scene: HallScene.before(
        waiting ? ticket.ahead : null,
        ticket.number,
        number: waiting ? ticket.currentNumber : ticket.number,
        called: called,
      ),
      sceneHeight: 248,
      footer: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          ColoredBox(
            color: called ? UiColors.called : UiColors.night,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(t.yourNumber, style: TextStyle(fontSize: 15, color: called ? ink : UiColors.nightText)),
                        if (!waiting)
                          Text(
                            called ? t.yourTurn(ticket.room == null ? ticket.doctorName : t.room(ticket.room!)) : t.serving,
                            style: TextStyle(fontSize: 19, height: 1.45, fontWeight: FontWeight.w700, color: ink),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 16),
                  Semantics(
                    label: '${t.yourNumber} ${ticket.number}',
                    excludeSemantics: true,
                    child: Text(
                      '${ticket.number}',
                      key: const Key('myNumber'),
                      style: UiType.figure.copyWith(fontSize: 76, height: 1, color: ink),
                    ),
                  ),
                ],
              ),
            ),
          ),
          if (waiting) ...[
            const Divider(color: UiColors.nightLine),
            StageFigures([
              StageFigure(ticket.currentNumber?.toString() ?? t.none, t.nowServing),
              StageFigure(ticket.ahead?.toString() ?? t.none, t.ahead),
              StageFigure(ticket.etaMinutes == null ? t.none : t.minutes(ticket.etaMinutes!), t.eta),
            ]),
          ],
        ],
      ),
    );
  }
}

class _LiveState extends StatelessWidget {
  const _LiveState(this.live);

  final QueueLive live;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return StreamBuilder<bool>(
      stream: live.live,
      initialData: live.isLive,
      builder: (_, s) => Padding(
        padding: const EdgeInsetsDirectional.only(top: 12, end: 8),
        child: s.data == true
            ? StateWord(t.live, const Color(0xFF6FD0A0), onNight: true)
            : Text(t.polling, style: const TextStyle(fontSize: 13, color: UiColors.nightText)),
      ),
    );
  }
}
