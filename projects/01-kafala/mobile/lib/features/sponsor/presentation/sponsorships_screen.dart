import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/envelope_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/sponsor_repository.dart';
import 'orphan_avatar.dart';

class SponsorshipsScreen extends ConsumerWidget {
  const SponsorshipsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final list = ref.watch(sponsorshipsProvider);
    final items = list.value ?? const <Json>[];
    final waiting = items.fold<int>(0, (n, s) => n + ((s['unwatched_deliveries_count'] as num?)?.toInt() ?? 0));
    final delivered = items.any((s) => s['last_delivery_at'] != null);
    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(sponsorshipsProvider.future),
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            Stage(
              title: t.sponsorHomeTitle,
              note: delivered ? t.newVideos(waiting) : null,
              scene: delivered ? EnvelopeScene(watched: waiting == 0) : null,
              sceneHeight: 200,
            ),
            if (list.hasError && !list.hasValue)
              ErrorView(error: list.error!, onRetry: () => ref.invalidate(sponsorshipsProvider))
            else if (!list.hasValue)
              const SizedBox(height: 420, child: LoadingList())
            else if (items.isEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 80),
                child: EmptyView(icon: Icons.volunteer_activism_rounded, message: t.noSponsorships),
              )
            else
              Padding(
                padding: const EdgeInsets.all(16),
                child: Sheet(children: [for (final s in items) _row(context, t, s)]),
              ),
          ],
        ),
      ),
    );
  }

  Widget _row(BuildContext context, AppLocalizations t, Json s) {
    final c = context.ui;
    final o = s['orphan'] as Json;
    final last = s['last_delivery_at'] as String?;
    final waiting = (s['unwatched_deliveries_count'] as num?)?.toInt() ?? 0;
    return SheetRow(
      onTap: () => context.push('/sponsor/sponsorships/${s['id']}', extra: s),
      leading: OrphanAvatar(orphan: o),
      title: o['name'] as String,
      facts: joinFacts('، ', [t.ageYears(o['age'] as int), o['education_stage'] as String?]),
      below: last == null
          ? null
          : StateWord(
              waiting > 0 ? t.newVideos(waiting) : t.lastDelivery(joinFacts('', [last.substring(0, 10)])),
              waiting > 0 ? c.link : UiColors.seen,
            ),
      trailing: Column(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          Text('${s['amount']}', style: UiType.amount.copyWith(color: c.ink)),
          Text('${s['frequency_label']}', style: UiType.label.copyWith(color: c.mute)),
        ],
      ),
    );
  }
}
