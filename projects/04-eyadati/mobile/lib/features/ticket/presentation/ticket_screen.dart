import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/realtime/queue_live.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import '../data/ticket_repository.dart';

final myQueueProvider = FutureProvider.autoDispose<QueueStatus>((ref) => ref.read(ticketRepositoryProvider).myQueue(), retry: noAutoRetry);

/// Spec §6 "تذكرتي": big number, the number being served, people before me, estimated time, progress bar,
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

    return Scaffold(
      appBar: AppBar(
        title: Text(t.myTicket),
        actions: [
          if (_live != null)
            StreamBuilder<bool>(
              stream: _live!.live,
              initialData: _live!.isLive,
              builder: (_, s) => Padding(
                padding: const EdgeInsetsDirectional.only(end: 12),
                child: Chip(
                  avatar: Icon(s.data == true ? Icons.bolt_rounded : Icons.schedule_rounded, size: 18),
                  label: Text(s.data == true ? t.live : t.polling),
                ),
              ),
            ),
        ],
      ),
      body: switch (value) {
        AsyncData(:final value) => RefreshIndicator(
          onRefresh: () => ref.refresh(myQueueProvider.future),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (value.stale) const StaleNote(),
              for (final tk in value.open) _TicketCard(ticket: tk),
              for (final p in value.pending)
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.how_to_reg_rounded, color: AppTokens.primary),
                    title: Text(t.awaitingCheckIn(p.time, p.doctorName)),
                  ),
                ),
              if (value.open.isEmpty && value.pending.isEmpty)
                SizedBox(
                  height: 400,
                  child: EmptyView(icon: Icons.confirmation_number_outlined, message: t.noTicket),
                ),
            ],
          ),
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(myQueueProvider)),
        _ => const LoadingList(count: 2),
      },
    );
  }
}

class _TicketCard extends StatelessWidget {
  const _TicketCard({required this.ticket});

  final MyTicket ticket;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final called = ticket.isCalled || ticket.status == 'serving';
    return Card(
      key: Key('ticket-${ticket.id}'),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          children: [
            if (called)
              _Alert(
                color: AppTokens.queueCalled,
                icon: Icons.campaign_rounded,
                text: t.yourTurn(ticket.room == null ? ticket.doctorName : t.room(ticket.room!)),
              )
            else if (ticket.approaching)
              _Alert(color: AppTokens.warning, icon: Icons.notifications_active_rounded, text: t.turnApproaching(ticket.ahead!)),
            Text(ticket.doctorName, style: theme.textTheme.titleMedium),
            const SizedBox(height: 8),
            Text(t.yourNumber, style: theme.textTheme.labelLarge),
            Semantics(
              label: '${t.yourNumber} ${ticket.number}',
              child: Text(
                '${ticket.number}',
                key: const Key('myNumber'),
                style: theme.textTheme.displayLarge?.copyWith(
                  fontSize: 88,
                  fontWeight: FontWeight.w700,
                  color: called ? AppTokens.queueCalled : theme.colorScheme.primary,
                  height: 1,
                ),
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                _Stat(label: t.nowServing, value: ticket.currentNumber?.toString() ?? '—'),
                _Stat(label: t.ahead, value: ticket.ahead?.toString() ?? '—'),
                _Stat(label: t.eta, value: ticket.etaMinutes == null ? '—' : t.minutes(ticket.etaMinutes!)),
              ],
            ),
            const SizedBox(height: 16),
            ClipRRect(
              borderRadius: BorderRadius.circular(99),
              child: LinearProgressIndicator(
                value: (ticket.progress ?? 0).clamp(0, 1).toDouble(),
                minHeight: 10,
                color: AppTokens.accent,
                backgroundColor: AppTokens.accent.withValues(alpha: .15),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) => Expanded(
    child: Column(
      children: [
        Text(label, style: Theme.of(context).textTheme.labelMedium, textAlign: TextAlign.center),
        const SizedBox(height: 2),
        Text(value, style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w700)),
      ],
    ),
  );
}

class _Alert extends StatelessWidget {
  const _Alert({required this.color, required this.icon, required this.text});

  final Color color;
  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.only(bottom: 16),
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(AppTokens.radiusMD)),
    child: Row(
      children: [
        Icon(icon, color: Colors.white),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            text,
            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600),
          ),
        ),
      ],
    ),
  );
}
