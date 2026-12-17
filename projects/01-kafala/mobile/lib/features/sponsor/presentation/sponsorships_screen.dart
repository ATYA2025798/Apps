import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/sponsor_repository.dart';
import 'orphan_avatar.dart';

class SponsorshipsScreen extends ConsumerWidget {
  const SponsorshipsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final list = ref.watch(sponsorshipsProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.sponsorHomeTitle)),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(sponsorshipsProvider.future),
        child: list.when(
          loading: () => const LoadingList(),
          error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(sponsorshipsProvider)),
          data: (items) => items.isEmpty
              ? ListView(
                  children: [
                    const SizedBox(height: 80),
                    EmptyView(icon: Icons.volunteer_activism_rounded, message: t.noSponsorships),
                  ],
                )
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: items.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 12),
                  itemBuilder: (_, i) {
                    final s = items[i];
                    final o = s['orphan'] as Map<String, dynamic>;
                    final last = s['last_delivery_at'] as String?;
                    return Card(
                      child: InkWell(
                        borderRadius: BorderRadius.circular(AppTokens.radiusLG),
                        onTap: () => context.push('/sponsor/sponsorships/${s['id']}', extra: s),
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Row(
                            children: [
                              OrphanAvatar(orphan: o, radius: 30),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(o['name'] as String, style: Theme.of(context).textTheme.titleMedium),
                                    Text('${t.ageYears(o['age'] as int)} · ${o['education_stage'] ?? ''}'),
                                    const SizedBox(height: 4),
                                    Text(
                                      '${s['amount']} · ${s['frequency_label']}',
                                      style: const TextStyle(color: AppTokens.primary, fontWeight: FontWeight.w600),
                                    ),
                                    if (last != null)
                                      Text(t.lastDelivery(last.substring(0, 10)), style: Theme.of(context).textTheme.bodySmall),
                                  ],
                                ),
                              ),
                              const Icon(Icons.chevron_left_rounded),
                            ],
                          ),
                        ),
                      ),
                    );
                  },
                ),
        ),
      ),
    );
  }
}
