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

/// One sponsorship: its latest delivery as an envelope to open, every delivery with its video, then news of the child.
class SponsorshipDetailScreen extends ConsumerWidget {
  const SponsorshipDetailScreen({super.key, required this.sponsorship});

  final Json sponsorship;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final o = sponsorship['orphan'] as Json;
    final id = sponsorship['id'] as int;
    final deliveries = ref.watch(sponsorDeliveriesProvider(id));
    final latest = deliveries.value?.firstOrNull;

    Future<void> watch(Json d) async {
      await context.push('/sponsor/video', extra: d);
      ref
        ..invalidate(sponsorDeliveriesProvider(id))
        ..invalidate(sponsorshipsProvider);
    }

    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          Stage(
            back: true,
            title: o['name'] as String,
            note: joinFacts('، ', [t.ageYears(o['age'] as int), o['education_stage'] as String?]),
            scene: latest == null ? null : EnvelopeScene(watched: latest['viewed'] == true),
            sceneHeight: 200,
            footer: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (latest?['video_url'] != null)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 14, 16, 6),
                    child: FilledButton.icon(
                      style: FilledButton.styleFrom(backgroundColor: Colors.white, foregroundColor: UiColors.night),
                      onPressed: () => watch(latest),
                      icon: const Icon(Icons.play_arrow_rounded),
                      label: Text(t.watchVideo(latest!['period_label'] as String)),
                    ),
                  ),
                StageFigures([
                  StageFigure('${sponsorship['amount']}', t.amount),
                  StageFigure('${sponsorship['frequency_label']}', t.frequency),
                  StageFigure('${sponsorship['share_percent']}%', t.share),
                ]),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _Section(
                  title: t.deliveries,
                  value: deliveries,
                  empty: t.noDeliveries,
                  retry: () => ref.invalidate(sponsorDeliveriesProvider(id)),
                  row: (d) => SheetRow(
                    title: d['period_label'] as String,
                    facts: (d['delivered_at'] as String).substring(0, 10),
                    trailing: d['viewed'] == true ? StateWord(t.watched, UiColors.seen) : StateWord(t.notWatched, context.ui.link),
                    onTap: d['video_url'] == null ? null : () => watch(d),
                  ),
                ),
                const SizedBox(height: 16),
                _Section(
                  title: t.updates,
                  value: ref.watch(orphanUpdatesProvider(o['id'] as int)),
                  empty: t.noUpdates,
                  retry: () => ref.invalidate(orphanUpdatesProvider(o['id'] as int)),
                  row: (u) => Padding(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          joinFacts('، ', [u['type_label'] as String?, (u['created_at'] as String).substring(0, 10)]),
                          style: UiType.label.copyWith(color: context.ui.mute),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          u['body'] as String,
                          textDirection: directionOf(u['body'] as String),
                          style: const TextStyle(fontSize: 16, height: 1.6),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Section extends StatelessWidget {
  const _Section({required this.title, required this.value, required this.empty, required this.retry, required this.row});

  final String title, empty;
  final AsyncValue<List<Json>> value;
  final VoidCallback retry;
  final Widget Function(Json) row;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    Widget line(String text, [Widget? action]) => Padding(
      padding: const EdgeInsets.all(16),
      child: Row(
        children: [
          Expanded(
            child: Text(text, style: TextStyle(color: context.ui.mute)),
          ),
          ?action,
        ],
      ),
    );
    return Sheet(
      title: title,
      children: value.when(
        skipLoadingOnRefresh: true,
        loading: () => [const LinearProgressIndicator(minHeight: 2)],
        error: (e, _) => [line(errorMessage(t, e), TextButton(onPressed: retry, child: Text(t.retry)))],
        data: (items) => items.isEmpty ? [line(empty)] : [for (final i in items) row(i)],
      ),
    );
  }
}
