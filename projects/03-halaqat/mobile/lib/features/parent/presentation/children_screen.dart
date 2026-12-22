import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/cached_api.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/grade_marks.dart';
import '../../../core/widgets/shelf_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../../student/presentation/mushaf_map_view.dart' show shelfOf;
import '../../student/presentation/student_providers.dart';

final childrenProvider = FutureProvider.autoDispose<CachedResult>(retry: noAutoRetry, (ref) {
  ref.watch(dataVersionProvider);
  return ref.read(parentRepositoryProvider).children();
});

/// Parent home: each child's shelf of thirty volumes with what is memorised, due and weak.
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
                  child: ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: kids.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 16),
                    itemBuilder: (_, i) => _Child(kids[i]),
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

class _Child extends ConsumerWidget {
  const _Child(this.k);

  final Json k;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final totals = (k['totals'] as Json?) ?? const {};
    int n(String key) => totals[key] as int? ?? 0;
    final circle = k['circle'] as Json?;
    final meta = ref.watch(quranMetaProvider).value;
    // The numbers come with the list; the volumes rise when the child's map arrives.
    final map = ref.watch(studentMapProvider(k['id'] as int)).value?.data['compact'] as String?;
    return ShelfCard(
      title: k['name'] as String,
      note: circle == null ? null : joinFacts('، ', [circle['name'] as String?, circle['teacher'] as String?]),
      juz: map == null || meta == null ? const [] : shelfOf(map, [for (final p in meta.pages) p.juz]),
      onTap: () => context.push('/parent/child/${k['id']}', extra: k['name']),
      footer: Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
        child: Wrap(
          spacing: 20,
          runSpacing: 6,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            Text(
              t.memorizedOfTotal(n('memorized') + n('review_due') + n('weak')),
              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600, color: Colors.white),
            ),
            if (n('review_due') > 0) StateWord(t.dueN(n('review_due')), UiColors.due, onNight: true),
            if (n('weak') > 0) StateWord(t.weakN(n('weak')), weakRed, onNight: true),
          ],
        ),
      ),
    );
  }
}
