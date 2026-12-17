import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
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
            labelColor: AppTokens.accent,
            unselectedLabelColor: Colors.white70,
            indicatorColor: AppTokens.accent,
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
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: items.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (_, i) {
                      final b = items[i];
                      final s = (b['session'] as Map).cast<String, dynamic>();
                      if (!past && b['status'] == 'booked') {
                        return SessionTile(session: {...s, 'my_booking': b});
                      }
                      return ListTile(
                        tileColor: Theme.of(context).cardTheme.color,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppTokens.radiusLG)),
                        title: Text(s['class']['name'] as String),
                        subtitle: Text('${s['local_date']} · ${s['local_time']} · ${s['trainer'] ?? ''}'),
                        trailing: StatusChip(
                          label: bookingStatusLabel(t, b['status'] as String),
                          color: switch (b['status']) {
                            'attended' => AppTokens.success,
                            'no_show' => AppTokens.danger,
                            'booked' => AppTokens.primary,
                            _ => AppTokens.muted,
                          },
                        ),
                      );
                    },
                  ),
          ),
        );
  }
}
