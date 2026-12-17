import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import 'widgets.dart';

/// Spec §6: my confirmed donations + the "lives" badge.
class DonationsScreen extends ConsumerWidget {
  const DonationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final donations = ref.watch(donationsProvider);
    final scheme = Theme.of(context).colorScheme;
    return Scaffold(
      appBar: AppBar(title: Text(t.myDonations)),
      body: switch (donations) {
        AsyncData(:final value) => RefreshIndicator(
          onRefresh: () async => ref.invalidate(donationsProvider),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (value.stale) const StaleNote(),
              Card(
                key: const Key('livesBadge'),
                color: scheme.primary,
                child: Padding(
                  padding: const EdgeInsets.all(20),
                  child: Row(
                    children: [
                      // onPrimary, not white: in dark mode primary is a light red and white text fades into it.
                      Icon(Icons.favorite_rounded, color: scheme.onPrimary, size: 44),
                      const SizedBox(width: 16),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              t.livesBadge(value.lives),
                              key: const Key('livesBadgeTitle'),
                              style: Theme.of(context).textTheme.headlineSmall?.copyWith(color: scheme.onPrimary),
                            ),
                            Text(t.donationsCount(value.count), style: TextStyle(color: scheme.onPrimary)),
                            Text(t.livesBadgeHint, style: TextStyle(color: scheme.onPrimary.withValues(alpha: .85), fontSize: 12)),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 16),
              if (value.items.isEmpty)
                EmptyView(icon: Icons.volunteer_activism_outlined, message: t.noDonations)
              else
                for (final d in value.items)
                  Card(
                    margin: const EdgeInsets.only(bottom: 10),
                    child: ListTile(
                      leading: Icon(Icons.water_drop_rounded, color: scheme.primary),
                      title: Text(d.hospitalName),
                      subtitle: Text(componentLabel(t, d.component)),
                      trailing: Text(MaterialLocalizations.of(context).formatShortDate(d.donatedOn)),
                    ),
                  ),
            ],
          ),
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(donationsProvider)),
        _ => const LoadingList(),
      },
    );
  }
}
