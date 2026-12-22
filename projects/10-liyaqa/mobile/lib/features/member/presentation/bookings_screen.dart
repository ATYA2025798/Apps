import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import 'classes_screen.dart';
import 'member_providers.dart';

class BookingsScreen extends ConsumerWidget {
  const BookingsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: Text(t.myBookings),
          bottom: TabBar(
            tabs: [
              Tab(text: t.upcoming),
              Tab(text: t.past),
            ],
          ),
        ),
        body: const TabBarView(children: [_List(past: false), _List(past: true)]),
      ),
    );
  }
}

class _List extends ConsumerWidget {
  const _List({required this.past});

  final bool past;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return ref
        .watch(bookingsProvider(past))
        .when(
          loading: () => const LoadingList(),
          error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(bookingsProvider(past))),
          data: (items) => RefreshIndicator(
            onRefresh: () => ref.refresh(bookingsProvider(past).future),
            child: items.isEmpty
                ? ListView(
                    children: [EmptyView(icon: Icons.event_available_rounded, message: t.noBookings)],
                  )
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Sheet(
                        children: [
                          for (final b in items)
                            if ((b['session'] as Map).cast<String, dynamic>() case final s)
                              if (!past && b['status'] == 'booked')
                                SessionTile(session: {...s, 'my_booking': b}, when: dayTitle(context, s['local_date'] as String))
                              else
                                SheetRow(
                                  title: s['class']['name'] as String,
                                  facts: joinFacts('، ', [
                                    dayTitle(context, s['local_date'] as String),
                                    ltr(s['local_time'] as String),
                                    s['trainer'] as String?,
                                  ]),
                                  trailing: StateWord(
                                    bookingStatusLabel(t, b['status'] as String?),
                                    bookingStatusColor(context, b['status'] as String?),
                                  ),
                                ),
                        ],
                      ),
                    ],
                  ),
          ),
        );
  }
}
