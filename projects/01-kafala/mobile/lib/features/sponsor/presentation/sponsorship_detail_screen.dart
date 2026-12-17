import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/sponsor_repository.dart';
import 'orphan_avatar.dart';

/// Orphan card (privacy-filtered) + deliveries timeline with videos + latest news.
class SponsorshipDetailScreen extends ConsumerWidget {
  const SponsorshipDetailScreen({super.key, required this.sponsorship});

  final Map<String, dynamic> sponsorship;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final o = sponsorship['orphan'] as Map<String, dynamic>;
    final id = sponsorship['id'] as int;
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: Text(o['name'] as String),
          bottom: TabBar(
            labelColor: Colors.white,
            unselectedLabelColor: Colors.white70,
            indicatorColor: AppTokens.accent,
            tabs: [
              Tab(text: t.deliveries),
              Tab(text: t.updates),
            ],
          ),
        ),
        body: Column(
          children: [
            Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  OrphanAvatar(orphan: o, radius: 36),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(o['name'] as String, style: Theme.of(context).textTheme.headlineSmall),
                        Text('${t.ageYears(o['age'] as int)} · ${o['education_stage'] ?? ''}'),
                        Text(
                          '${sponsorship['amount']} · ${sponsorship['frequency_label']} · ${sponsorship['share_percent']}%',
                          style: const TextStyle(color: AppTokens.primary),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            Expanded(
              child: TabBarView(
                children: [
                  _Timeline(sponsorshipId: id),
                  _Updates(orphanId: o['id'] as int),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Timeline extends ConsumerWidget {
  const _Timeline({required this.sponsorshipId});

  final int sponsorshipId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return ref
        .watch(sponsorDeliveriesProvider(sponsorshipId))
        .when(
          loading: () => const LoadingList(count: 3),
          error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(sponsorDeliveriesProvider(sponsorshipId))),
          data: (items) => items.isEmpty
              ? EmptyView(icon: Icons.videocam_off_rounded, message: t.noDeliveries)
              : ListView.builder(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  itemCount: items.length,
                  itemBuilder: (_, i) {
                    final d = items[i];
                    final viewed = d['viewed'] == true;
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: IntrinsicHeight(
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Column(
                              children: [
                                Icon(Icons.circle, size: 14, color: viewed ? AppTokens.primary : AppTokens.accent),
                                Expanded(child: VerticalDivider(width: 14, thickness: 2, color: AppTokens.primary.withValues(alpha: .25))),
                              ],
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Card(
                                child: ListTile(
                                  minTileHeight: 64,
                                  leading: const Icon(Icons.play_circle_fill_rounded, size: 40, color: AppTokens.primary),
                                  title: Text(d['period_label'] as String),
                                  subtitle: Text((d['delivered_at'] as String).substring(0, 10)),
                                  trailing: Chip(
                                    label: Text(viewed ? t.watched : t.notWatched),
                                    backgroundColor: viewed ? AppTokens.primary50 : AppTokens.accent.withValues(alpha: .2),
                                  ),
                                  onTap: d['video_url'] == null
                                      ? null
                                      : () async {
                                          await context.push('/sponsor/video', extra: d);
                                          ref.invalidate(sponsorDeliveriesProvider(sponsorshipId));
                                        },
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
        );
  }
}

class _Updates extends ConsumerWidget {
  const _Updates({required this.orphanId});

  final int orphanId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return ref
        .watch(orphanUpdatesProvider(orphanId))
        .when(
          loading: () => const LoadingList(count: 3),
          error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(orphanUpdatesProvider(orphanId))),
          data: (items) => items.isEmpty
              ? EmptyView(icon: Icons.feed_outlined, message: t.noUpdates)
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: items.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 8),
                  itemBuilder: (_, i) {
                    final u = items[i];
                    return Card(
                      child: ListTile(
                        leading: Icon(switch (u['type']) {
                          'academic' => Icons.school_rounded,
                          'health' => Icons.favorite_rounded,
                          _ => Icons.notes_rounded,
                        }, color: AppTokens.primary),
                        title: Text(u['body'] as String),
                        subtitle: Text('${u['type_label']} · ${(u['created_at'] as String).substring(0, 10)}'),
                      ),
                    );
                  },
                ),
        );
  }
}
