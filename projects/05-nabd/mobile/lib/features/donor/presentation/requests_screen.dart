import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import 'widgets.dart';

/// Spec §6: open requests near me that my blood can serve (most urgent first).
class RequestsScreen extends ConsumerWidget {
  const RequestsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final nearby = ref.watch(nearbyProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.nearbyTitle)),
      body: switch (nearby) {
        AsyncData(:final value) => Column(
          children: [
            if (value.stale) const StaleNote(),
            Expanded(
              child: RefreshIndicator(
                onRefresh: () async => ref.invalidate(nearbyProvider),
                child: value.items.isEmpty
                    ? ListView(
                        children: [
                          const SizedBox(height: 80),
                          EmptyView(icon: Icons.bloodtype_outlined, message: t.noRequests),
                        ],
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: value.items.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (_, i) {
                          final r = value.items[i];
                          return RequestCard(item: r, onTap: () => context.go('/requests/${r.id}'));
                        },
                      ),
              ),
            ),
          ],
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(nearbyProvider)),
        _ => const LoadingList(),
      },
    );
  }
}
