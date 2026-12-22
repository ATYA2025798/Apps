import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/bag_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import 'widgets.dart';

/// Spec §6: my confirmed donations, each one a full bag on the rail, and the "lives" badge.
class DonationsScreen extends ConsumerWidget {
  const DonationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final donations = ref.watch(donationsProvider);
    final type = ref.watch(profileProvider).value?.profile.bloodType ?? '';
    final data = donations.value;
    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(donationsProvider),
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            Stage(
              title: t.myDonations,
              scene: data == null
                  ? null
                  : BagScene([
                      if (data.count == 0) (label: type, level: 0),
                      for (var i = 0; i < data.count && i < BagScene.most; i++) (label: type, level: 1),
                    ]),
              footer: data == null || data.count == 0 ? null : _Lives(lives: data.lives, count: data.count),
            ),
            ...switch (donations) {
              AsyncData(:final value) => [
                if (value.stale) const StaleNote(),
                if (value.items.isEmpty)
                  EmptyView(icon: Icons.volunteer_activism_outlined, message: t.noDonations)
                else
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: Sheet(
                      children: [
                        for (final d in value.items)
                          SheetRow(
                            title: d.hospitalName,
                            facts: componentLabel(t, d.component),
                            trailing: Text(dateLabel(context, d.donatedOn), style: UiType.label.copyWith(color: context.ui.text)),
                          ),
                      ],
                    ),
                  ),
              ],
              AsyncError(:final error) => [ErrorView(error: error, onRetry: () => ref.invalidate(donationsProvider))],
              _ => const [SizedBox(height: 420, child: LoadingList())],
            },
          ],
        ),
      ),
    );
  }
}

class _Lives extends StatelessWidget {
  const _Lives({required this.lives, required this.count});

  final int lives, count;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    const quiet = TextStyle(fontSize: 14, height: 1.55, color: UiColors.nightText);
    return Padding(
      key: const Key('livesBadge'),
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            t.livesBadge(lives),
            key: const Key('livesBadgeTitle'),
            style: TextStyle(fontSize: 26, height: 1.4, fontWeight: FontWeight.w700, color: context.ui.onAction),
          ),
          Text(t.donationsCount(count), style: quiet.copyWith(color: Colors.white)),
          Text(t.livesBadgeHint, style: quiet),
        ],
      ),
    );
  }
}
