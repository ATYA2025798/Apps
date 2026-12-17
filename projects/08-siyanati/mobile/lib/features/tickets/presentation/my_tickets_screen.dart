import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import '../data/models.dart';
import 'ticket_providers.dart';
import 'widgets.dart';

/// Spec §6 "تذاكري حسب الأولوية": the technician's tickets, most urgent first.
class MyTicketsScreen extends ConsumerWidget {
  const MyTicketsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(myTicketsProvider);
    final openOnly = ref.watch(openOnlyProvider);
    final online = ref.watch(connectivityProvider).value ?? true;

    return Scaffold(
      appBar: AppBar(
        title: Text(t.myTickets),
        actions: [
          IconButton(
            key: const Key('scanButton'),
            tooltip: t.scanQr,
            icon: const Icon(Icons.qr_code_scanner_rounded),
            onPressed: () => context.push('/scan'),
          ),
        ],
      ),
      body: Column(
        children: [
          if (!online) const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: SegmentedButton<bool>(
              key: const Key('scopeSwitch'),
              segments: [
                ButtonSegment(value: true, label: Text(t.openTickets), icon: const Icon(Icons.build_rounded)),
                ButtonSegment(value: false, label: Text(t.allTickets), icon: const Icon(Icons.history_rounded)),
              ],
              selected: {openOnly},
              onSelectionChanged: (s) => ref.read(openOnlyProvider.notifier).set(s.first),
            ),
          ),
          Expanded(
            child: switch (value) {
              AsyncData(:final value) => Column(
                children: [
                  if (value.stale) const StaleNote(),
                  Expanded(
                    child: RefreshIndicator(
                      onRefresh: () => ref.refresh(myTicketsProvider.future),
                      child: value.items.isEmpty
                          ? ListView(
                              children: [
                                SizedBox(
                                  height: 360,
                                  child: EmptyView(icon: Icons.inbox_rounded, message: t.noTickets),
                                ),
                              ],
                            )
                          : ListView.separated(
                              key: const Key('ticketList'),
                              padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                              itemCount: value.items.length,
                              separatorBuilder: (_, _) => const SizedBox(height: 10),
                              itemBuilder: (_, i) => _TicketCard(value.items[i]),
                            ),
                    ),
                  ),
                ],
              ),
              AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(myTicketsProvider)),
              _ => const LoadingList(),
            },
          ),
        ],
      ),
    );
  }
}

class _TicketCard extends StatelessWidget {
  const _TicketCard(this.ticket);

  final TicketSummary ticket;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final pc = priorityColor(ticket.priority.value);
    return Card(
      key: Key('ticket-${ticket.id}'),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => context.push('/tickets/${ticket.id}'),
        child: Container(
          decoration: BoxDecoration(
            border: BorderDirectional(start: BorderSide(color: pc, width: 5)),
          ),
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Text(
                    ticket.number,
                    textDirection: TextDirection.ltr,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(width: 8),
                  if (ticket.underWarranty)
                    Tooltip(
                      message: t.underWarranty,
                      child: const Icon(Icons.verified_user_rounded, size: 18, color: AppTokens.success),
                    ),
                  if (ticket.hasLockCode)
                    Tooltip(
                      message: t.hasLock,
                      child: const Icon(Icons.lock_rounded, size: 16, color: AppTokens.muted),
                    ),
                  const Spacer(),
                  StatusChip(ticket.status, dense: true),
                ],
              ),
              const SizedBox(height: 6),
              Text(ticket.device.title, style: Theme.of(context).textTheme.titleMedium),
              Text(ticket.problem, maxLines: 2, overflow: TextOverflow.ellipsis),
              const SizedBox(height: 6),
              Row(
                children: [
                  Icon(Icons.flag_rounded, size: 16, color: pc),
                  const SizedBox(width: 4),
                  Text(
                    ticket.priority.label,
                    style: TextStyle(color: pc, fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      ticket.customerName,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(color: AppTokens.muted),
                    ),
                  ),
                  Icon(Icons.schedule_rounded, size: 16, color: ticket.isOverdue ? AppTokens.danger : AppTokens.muted),
                  const SizedBox(width: 4),
                  Text(
                    shortDate(context, ticket.dueAt),
                    textDirection: TextDirection.ltr,
                    style: TextStyle(
                      color: ticket.isOverdue ? AppTokens.danger : AppTokens.muted,
                      fontWeight: ticket.isOverdue ? FontWeight.w700 : null,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
