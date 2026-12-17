import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/state_views.dart';

final pointsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>((ref) => ref.read(pointsApiProvider).points());

class PointsScreen extends ConsumerWidget {
  const PointsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final points = ref.watch(pointsProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.choosePoint),
        actions: [
          IconButton(tooltip: t.logout, onPressed: () => ref.read(authProvider.notifier).logout(), icon: const Icon(Icons.logout_rounded)),
        ],
      ),
      body: points.when(
        loading: () => const LoadingList(count: 3),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(pointsProvider)),
        data: (list) => list.isEmpty
            ? EmptyView(icon: Icons.location_off_rounded, message: t.noPoints)
            : ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Text(t.choosePointHint, style: Theme.of(context).textTheme.bodyMedium),
                  const SizedBox(height: 12),
                  for (final p in list)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: Card(
                        child: ListTile(
                          key: Key('point-${p['id']}'),
                          minTileHeight: 72,
                          leading: const Icon(Icons.place_rounded, size: 32),
                          title: Text(p['name'] as String, style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text('${p['area']} · ${t.householdsCount(p['households_count'] as int? ?? 0)}'),
                          trailing: const Icon(Icons.chevron_left_rounded),
                          onTap: () async {
                            await ref.read(pointProvider.notifier).choose((p['id'] as num).toInt());
                            unawaited(ref.read(syncNowProvider)());
                            if (context.mounted) context.go('/distributor');
                          },
                        ),
                      ),
                    ),
                ],
              ),
      ),
    );
  }
}
