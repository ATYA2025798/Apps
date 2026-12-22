import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/device_scene.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import '../data/models.dart';
import 'ticket_providers.dart';
import 'widgets.dart';

/// Spec §6 "تذاكري حسب الأولوية": the technician's own mat, then the tickets, most urgent first.
class MyTicketsScreen extends ConsumerStatefulWidget {
  const MyTicketsScreen({super.key});

  @override
  ConsumerState<MyTicketsScreen> createState() => _MyTicketsScreenState();
}

/// The phone lies on the bench all day: a new ticket or a customer's "yes" must show up without a pull.
class _MyTicketsScreenState extends ConsumerState<MyTicketsScreen> {
  late final Timer _every = Timer.periodic(const Duration(minutes: 1), (_) => _reload());
  late final AppLifecycleListener _life = AppLifecycleListener(onResume: _reload);

  @override
  void initState() {
    super.initState();
    _every;
    _life;
  }

  void _reload() {
    if (mounted) ref.invalidate(myTicketsProvider);
  }

  @override
  void dispose() {
    _every.cancel();
    _life.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(myTicketsProvider);
    final openOnly = ref.watch(openOnlyProvider);
    final online = ref.watch(connectivityProvider).value ?? true;
    final items = value.value?.items ?? const <TicketSummary>[];
    final late = items.where((i) => i.isOverdue).length;

    return Scaffold(
      body: Column(
        children: [
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.refresh(myTicketsProvider.future),
              child: ListView(
                key: const Key('ticketList'),
                padding: EdgeInsets.zero,
                children: [
                  Stage(
                    title: t.myTickets,
                    note: value.hasValue ? joinFacts('، ', [t.benchCount(items.length), if (late > 0) t.lateCount(late)]) : null,
                    actions: [
                      IconButton(
                        key: const Key('scanButton'),
                        tooltip: t.scanQr,
                        icon: const Icon(Icons.qr_code_scanner_rounded),
                        onPressed: () => context.push('/scan'),
                      ),
                    ],
                    scene: MatScene([for (final i in items.take(MatScene.most)) benchDevice(i)]),
                    sceneHeight: items.length > 12 ? 270 : (items.length > 5 ? 230 : 170),
                  ),
                  if (!online) const OfflineBanner(),
                  if (value.value?.stale ?? false) const StaleNote(),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 12),
                    child: SegmentedButton<bool>(
                      key: const Key('scopeSwitch'),
                      showSelectedIcon: false,
                      segments: [
                        ButtonSegment(value: true, label: Text(t.openTickets)),
                        ButtonSegment(value: false, label: Text(t.allTickets)),
                      ],
                      selected: {openOnly},
                      onSelectionChanged: (s) => ref.read(openOnlyProvider.notifier).set(s.first),
                    ),
                  ),
                  switch (value) {
                    AsyncData() when items.isEmpty => EmptyView(icon: Icons.inbox_rounded, message: t.noTickets),
                    AsyncData() => Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                      child: Sheet(children: [for (final i in items) _TicketRow(i)]),
                    ),
                    AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(myTicketsProvider)),
                    _ => const SizedBox(height: 420, child: LoadingList()),
                  },
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _TicketRow extends StatelessWidget {
  const _TicketRow(this.ticket);

  final TicketSummary ticket;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final small = UiType.label.copyWith(color: c.mute);
    return InkWell(
      key: Key('ticket-${ticket.id}'),
      onTap: () => context.push('/tickets/${ticket.id}'),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 13, 16, 13),
        child: Row(
          children: [
            DeviceGlyph(benchDevice(ticket), height: 56),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Align(
                          alignment: AlignmentDirectional.centerStart,
                          child: Text(ticket.number, textDirection: TextDirection.ltr, style: small),
                        ),
                      ),
                      if (ticket.hasLockCode)
                        Padding(
                          padding: const EdgeInsetsDirectional.only(end: 8),
                          child: Tooltip(
                            message: t.hasLock,
                            child: Icon(Icons.lock_rounded, size: 15, color: c.mute),
                          ),
                        ),
                      Text(
                        shortDate(context, ticket.dueAt),
                        textDirection: TextDirection.ltr,
                        style: small.copyWith(
                          color: ticket.isOverdue ? c.bad : c.mute,
                          fontWeight: ticket.isOverdue ? FontWeight.w600 : null,
                        ),
                      ),
                    ],
                  ),
                  Text(ticket.device.title, style: UiType.row.copyWith(color: c.ink)),
                  Text(
                    ticket.problem,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontSize: 14, color: c.text),
                  ),
                  const SizedBox(height: 3),
                  StateLine(ticket, ticket.priority),
                  if (ticket.underWarranty)
                    Text(
                      t.underWarranty,
                      style: small.copyWith(color: c.good, fontWeight: FontWeight.w600),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
