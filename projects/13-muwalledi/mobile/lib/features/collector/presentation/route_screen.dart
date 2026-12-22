import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';

class RouteFilter {
  const RouteFilter({this.query = '', this.lineId, this.notReadOnly = false});

  final String query;
  final int? lineId;
  final bool notReadOnly;

  RouteFilter copyWith({String? query, int? Function()? lineId, bool? notReadOnly}) => RouteFilter(
    query: query ?? this.query,
    lineId: lineId == null ? this.lineId : lineId(),
    notReadOnly: notReadOnly ?? this.notReadOnly,
  );
}

class RouteFilterNotifier extends Notifier<RouteFilter> {
  @override
  RouteFilter build() => const RouteFilter();

  void set(RouteFilter f) => state = f;
}

final routeFilterProvider = NotifierProvider<RouteFilterNotifier, RouteFilter>(RouteFilterNotifier.new);

final routeProvider = StreamProvider<List<(RouteSubscriber, int)>>((ref) {
  final f = ref.watch(routeFilterProvider);
  return ref.watch(dbProvider).watchRoute(query: f.query, lineId: f.lineId, pendingReadingOnly: f.notReadOnly, since: weekStart());
});

final linesProvider = StreamProvider<List<(int, String)>>((ref) {
  final db = ref.watch(dbProvider);
  return db.watchRoute().asyncMap((_) => db.lines());
});

final readThisWeekProvider = StreamProvider<Set<int>>((ref) {
  final db = ref.watch(dbProvider);
  return db.watchRoute().asyncMap((_) => db.readSince(weekStart()));
});

/// Meters read this week out of all active meters on my lines, whatever filter is on.
final readProgressProvider = StreamProvider<(int, int)>((ref) {
  final db = ref.watch(dbProvider);
  return db.watchRoute().asyncMap((rows) async {
    final read = await db.readSince(weekStart());
    final metered = rows.where((r) => r.$1.billingType == 'metered' && r.$1.status == 'active').toList();
    return (metered.where((r) => read.contains(r.$1.id)).length, metered.length);
  });
});

/// «مساري اليوم»: subscribers of my lines in walking order, with what is left to read this week.
class RouteScreen extends ConsumerWidget {
  const RouteScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final route = ref.watch(routeProvider);
    final filter = ref.watch(routeFilterProvider);
    final lines = ref.watch(linesProvider).value ?? const [];
    final read = ref.watch(readThisWeekProvider).value ?? const <int>{};
    final progress = ref.watch(readProgressProvider).value;
    final c = context.mw;

    return Scaffold(
      appBar: AppBar(title: Text(t.tabRoute), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          if (progress != null && progress.$2 > 0) _Progress(done: progress.$1, all: progress.$2),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: TextField(
              key: const Key('routeSearch'),
              decoration: InputDecoration(prefixIcon: const Icon(Icons.search_rounded), hintText: t.searchRoute, isDense: true),
              onChanged: (v) => ref.read(routeFilterProvider.notifier).set(filter.copyWith(query: v)),
            ),
          ),
          SizedBox(
            height: 56,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
              children: [
                FilterChip(
                  key: const Key('notReadChip'),
                  label: Text(t.notReadOnly),
                  selected: filter.notReadOnly,
                  onSelected: (v) => ref.read(routeFilterProvider.notifier).set(filter.copyWith(notReadOnly: v)),
                ),
                const SizedBox(width: 8),
                ChoiceChip(
                  label: Text(t.allLines),
                  selected: filter.lineId == null,
                  onSelected: (_) => ref.read(routeFilterProvider.notifier).set(filter.copyWith(lineId: () => null)),
                ),
                for (final (id, name) in lines) ...[
                  const SizedBox(width: 8),
                  ChoiceChip(
                    label: Text(name),
                    selected: filter.lineId == id,
                    onSelected: (_) => ref.read(routeFilterProvider.notifier).set(filter.copyWith(lineId: () => id)),
                  ),
                ],
              ],
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.read(syncNowProvider)(),
              child: switch (route) {
                AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(routeProvider)),
                AsyncData(:final value) when value.isEmpty => ListView(
                  children: [
                    const SizedBox(height: 80),
                    EmptyView(
                      icon: Icons.route_rounded,
                      message: filter.query.isEmpty && filter.lineId == null && !filter.notReadOnly ? t.routeEmpty : t.noResults,
                    ),
                  ],
                ),
                AsyncData(:final value) => ListView.separated(
                  padding: const EdgeInsets.only(bottom: 24),
                  itemCount: value.length,
                  separatorBuilder: (_, _) => ColoredBox(color: c.card, child: const Divider(indent: 48)),
                  itemBuilder: (_, i) => _SubscriberTile(sub: value[i].$1, balance: value[i].$2, read: read.contains(value[i].$1.id)),
                ),
                _ => const LoadingList(),
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _Progress extends StatelessWidget {
  const _Progress({required this.done, required this.all});

  final int done;
  final int all;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    return Container(
      color: c.card,
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(
                child: Text(t.readThisWeek, style: TextStyle(color: c.mute, fontSize: 14)),
              ),
              Text(t.readProgress(done, all), style: MwType.amount.copyWith(color: c.ink)),
            ],
          ),
          const SizedBox(height: 8),
          ClipRRect(
            borderRadius: BorderRadius.circular(3),
            child: LinearProgressIndicator(
              value: done / all,
              minHeight: 6,
              backgroundColor: c.line,
              color: Theme.of(context).colorScheme.primary,
            ),
          ),
        ],
      ),
    );
  }
}

class _SubscriberTile extends StatelessWidget {
  const _SubscriberTile({required this.sub, required this.balance, required this.read});

  final RouteSubscriber sub;
  final int balance;
  final bool read;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    final metered = sub.billingType == 'metered';
    return Material(
      color: c.card,
      child: InkWell(
        key: Key('sub-${sub.id}'),
        onTap: () => context.go('/c/route/sub/${sub.id}'),
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: 68),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Row(
              children: [
                // Read this week / still to read. Ampere subscribers have no meter, so no mark.
                SizedBox(
                  width: 20,
                  child: !metered
                      ? null
                      : read
                      ? Icon(Icons.check_circle_rounded, size: 20, color: c.good, semanticLabel: t.readThisWeek)
                      : Icon(Icons.radio_button_unchecked_rounded, size: 20, color: c.mute, semanticLabel: t.notReadOnly),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(sub.name, style: MwType.row.copyWith(color: c.ink)),
                      Text(
                        joinFacts(t.listSeparator, [sub.accountNo, if (sub.amperes != null) t.amperes(sub.amperes!), sub.lineName]),
                        style: MwType.label.copyWith(color: c.mute),
                      ),
                      if (sub.status != 'active' || sub.pendingOrder != null)
                        Padding(
                          padding: const EdgeInsets.only(top: 2),
                          child: Wrap(
                            spacing: 14,
                            children: [
                              if (sub.status != 'active') StateWord(t.status(sub.status), c.bad),
                              if (sub.pendingOrder != null) StateWord(t.pendingOrderBadge(sub.pendingOrder!), c.warn),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                BalanceText(balance, openBills: sub.openBills),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
