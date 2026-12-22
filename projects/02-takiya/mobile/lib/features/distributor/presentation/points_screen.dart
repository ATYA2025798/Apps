import 'dart:async';
import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';

/// Offline: the points of the last time, so a distributor who opened the picker is not stranded without his list.
final pointsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>((ref) async {
  final prefs = ref.read(prefsProvider);
  try {
    final list = await ref.read(pointsApiProvider).points();
    await prefs.setPointsJson(jsonEncode(list));
    return list;
  } on ApiException catch (e) {
    final saved = prefs.pointsJson;
    if (saved == null || (e.kind != ApiErrorKind.network && e.kind != ApiErrorKind.server)) rethrow;
    return (jsonDecode(saved) as List).cast<Map<String, dynamic>>();
  }
});

class PointsScreen extends ConsumerWidget {
  const PointsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final points = ref.watch(pointsProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.choosePoint),
        actions: [IconButton(tooltip: t.logout, onPressed: () => confirmLogout(context, ref), icon: const Icon(Icons.logout_rounded))],
      ),
      body: points.when(
        loading: () => const LoadingList(count: 3),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(pointsProvider)),
        data: (list) => list.isEmpty
            ? EmptyView(icon: Icons.location_off_rounded, message: t.noPoints)
            : ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Text(t.choosePointHint, style: TextStyle(fontSize: 15, height: 1.6, color: context.ui.mute)),
                  const SizedBox(height: 16),
                  Sheet(
                    children: [
                      for (final p in list)
                        SheetRow(
                          key: Key('point-${p['id']}'),
                          title: p['name'] as String,
                          facts: joinFacts('، ', [p['area'] as String?, t.householdsCount(p['households_count'] as int? ?? 0)]),
                          trailing: Icon(Icons.chevron_right_rounded, color: context.ui.mute),
                          onTap: () async {
                            await ref.read(pointProvider.notifier).choose((p['id'] as num).toInt());
                            unawaited(ref.read(syncNowProvider)());
                            if (context.mounted) context.go('/distributor');
                          },
                        ),
                    ],
                  ),
                ],
              ),
      ),
    );
  }
}
