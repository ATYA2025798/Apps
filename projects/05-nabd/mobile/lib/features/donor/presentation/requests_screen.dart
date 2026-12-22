import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/bag_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import 'widgets.dart';

/// Spec §6: open requests near me that my blood can serve (most urgent first). The rail shows the first of them.
class RequestsScreen extends ConsumerWidget {
  const RequestsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    ref.listen(unreadPollerProvider, (_, _) {}); // keeps this screen fresh while it is open
    final nearby = ref.watch(nearbyProvider);
    final items = nearby.value?.items ?? const [];
    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(nearbyProvider),
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            Stage(
              title: t.nearbyTitle,
              note: items.isEmpty ? null : t.railHint,
              scene: items.isEmpty
                  ? null
                  : BagScene([
                      for (final r in items.take(BagScene.most))
                        (label: r.bloodType, level: r.unitsNeeded == 0 ? 0 : (1 - r.unitsRemaining / r.unitsNeeded).clamp(0, 1).toDouble()),
                    ]),
            ),
            ...switch (nearby) {
              AsyncData(:final value) => [
                if (value.stale) const StaleNote(),
                if (value.items.isEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 56),
                    child: EmptyView(icon: Icons.bloodtype_outlined, message: t.noRequests),
                  )
                else
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: Sheet(
                      children: [for (final r in value.items) RequestRow(item: r, onTap: () => context.go('/requests/${r.id}'))],
                    ),
                  ),
              ],
              AsyncError(:final error) => [ErrorView(error: error, onRetry: () => ref.invalidate(nearbyProvider))],
              _ => const [SizedBox(height: 420, child: LoadingList())],
            },
          ],
        ),
      ),
    );
  }
}
