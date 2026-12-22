import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import 'reception_providers.dart';

class SectionsScreen extends ConsumerWidget {
  const SectionsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final current = ref.watch(sectionProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.chooseSection)),
      body: ref
          .watch(sectionsProvider)
          .when(
            loading: () => const LoadingList(count: 2),
            error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(sectionsProvider)),
            data: (sections) => sections.isEmpty
                ? EmptyView(
                    icon: Icons.sync_problem_rounded,
                    message: t.noSections,
                    action: FilledButton.icon(
                      onPressed: () async {
                        await ref.read(syncNowProvider)();
                        ref.invalidate(sectionsProvider);
                      },
                      icon: const Icon(Icons.sync_rounded),
                      label: Text(t.syncNow),
                    ),
                  )
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Text(t.chooseSectionHint),
                      const SizedBox(height: 16),
                      RadioGroup<int>(
                        groupValue: current,
                        onChanged: (v) async {
                          await ref.read(sectionProvider.notifier).choose(v);
                          if (context.mounted) context.pop();
                        },
                        child: Sheet(
                          children: [
                            for (final s in sections) RadioListTile<int>(key: Key('section-${s.id}'), value: s.id, title: Text(s.name)),
                          ],
                        ),
                      ),
                    ],
                  ),
          ),
    );
  }
}
