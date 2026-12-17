import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/cached_api.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';

final childrenProvider = FutureProvider.autoDispose<CachedResult>(retry: noAutoRetry, (ref) {
  ref.watch(dataVersionProvider);
  return ref.read(parentRepositoryProvider).children();
});

/// Parent home: one card per child with memorized pages and a progress bar over the 604 pages.
class ChildrenScreen extends ConsumerWidget {
  const ChildrenScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.myChildren)),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: CachedView(
              value: ref.watch(childrenProvider),
              onRetry: () => ref.invalidate(childrenProvider),
              builder: (d) {
                final kids = (d['data'] as List).cast<Json>();
                if (kids.isEmpty) return EmptyView(icon: Icons.family_restroom_rounded, message: t.noChildren);
                return RefreshIndicator(
                  onRefresh: () => ref.refresh(childrenProvider.future),
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [for (final k in kids) _ChildCard(k: k)],
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _ChildCard extends StatelessWidget {
  const _ChildCard({required this.k});

  final Json k;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final totals = (k['totals'] as Json?) ?? const {};
    final memorized = (totals['memorized'] as int? ?? 0) + (totals['review_due'] as int? ?? 0) + (totals['weak'] as int? ?? 0);
    final circle = k['circle'] as Json?;
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: InkWell(
        borderRadius: BorderRadius.circular(AppTokens.radiusLG),
        onTap: () => context.push('/parent/child/${k['id']}', extra: k['name']),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(k['name'] as String, style: Theme.of(context).textTheme.titleMedium),
              if (circle != null) Text('${circle['name']} · ${circle['teacher'] ?? ''}', style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 12),
              Row(
                children: [
                  Text(t.memorizedOfTotal(memorized), style: Theme.of(context).textTheme.labelLarge),
                  const Spacer(),
                  Text('${(memorized * 100 / 604).toStringAsFixed(1)}%', style: Theme.of(context).textTheme.labelLarge),
                ],
              ),
              const SizedBox(height: 6),
              ClipRRect(
                borderRadius: BorderRadius.circular(4),
                child: LinearProgressIndicator(
                  value: memorized / 604,
                  minHeight: 8,
                  color: AppTokens.primary,
                  backgroundColor: AppTokens.mushafNone,
                ),
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                children: [
                  if ((totals['review_due'] as int? ?? 0) > 0)
                    Chip(visualDensity: VisualDensity.compact, label: Text(t.dueN(totals['review_due'] as int))),
                  if ((totals['weak'] as int? ?? 0) > 0)
                    Chip(visualDensity: VisualDensity.compact, label: Text(t.weakN(totals['weak'] as int))),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
