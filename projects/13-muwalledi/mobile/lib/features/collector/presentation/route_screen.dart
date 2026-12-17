import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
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

    return Scaffold(
      appBar: AppBar(title: Text(t.tabRoute), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: TextField(
              key: const Key('routeSearch'),
              decoration: InputDecoration(prefixIcon: const Icon(Icons.search_rounded), hintText: t.searchRoute, isDense: true),
              onChanged: (v) => ref.read(routeFilterProvider.notifier).set(filter.copyWith(query: v)),
            ),
          ),
          SizedBox(
            height: 52,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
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
                  padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                  itemCount: value.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 8),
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

class _SubscriberTile extends StatelessWidget {
  const _SubscriberTile({required this.sub, required this.balance, required this.read});

  final RouteSubscriber sub;
  final int balance;
  final bool read;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final metered = sub.billingType == 'metered';
    return Card(
      child: InkWell(
        key: Key('sub-${sub.id}'),
        borderRadius: BorderRadius.circular(AppTokens.radiusLG),
        onTap: () => context.go('/c/route/sub/${sub.id}'),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            children: [
              CircleAvatar(
                backgroundColor: metered && read ? AppTokens.success : (metered ? AppTokens.primary100 : AppTokens.primary50),
                foregroundColor: metered && read ? Colors.white : AppTokens.primary,
                child: Icon(metered ? (read ? Icons.check_rounded : Icons.speed_rounded) : Icons.bolt_rounded),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(sub.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                    Text(
                      '${sub.accountNo} · ${t.billingType(sub.billingType)} · ${sub.lineName}',
                      style: TextStyle(fontSize: 13, color: Theme.of(context).colorScheme.onSurface.withValues(alpha: .7)),
                    ),
                    if (sub.status != 'active' || sub.pendingOrder != null)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Wrap(
                          spacing: 6,
                          children: [
                            if (sub.status != 'active') _Tag(t.status(sub.status), AppTokens.danger),
                            if (sub.pendingOrder != null) _Tag(t.pendingOrderBadge(sub.pendingOrder!), AppTokens.warning),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
              BalanceText(balance),
            ],
          ),
        ),
      ),
    );
  }
}

class _Tag extends StatelessWidget {
  const _Tag(this.text, this.color);

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
    decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(999)),
    child: Text(
      text,
      style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w700),
    ),
  );
}
