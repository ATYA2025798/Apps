import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../academy/data/models.dart';

class GroupsScreen extends ConsumerWidget {
  const GroupsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.myGroups),
        actions: [IconButton(tooltip: t.profile, icon: const Icon(Icons.person_rounded), onPressed: () => context.push('/profile'))],
      ),
      body: StaleAsyncView<List<GroupInfo>>(
        value: ref.watch(trainerGroupsProvider),
        onRefresh: () async {
          ref.invalidate(trainerGroupsProvider);
          await ref.read(trainerGroupsProvider.future);
        },
        builder: (groups) => groups.isEmpty
            ? ListView(children: [EmptyView(icon: Icons.groups_rounded, message: t.noGroups)])
            : ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: groups.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (_, i) {
                  final g = groups[i];
                  final next = g.nextSession;
                  return Card(
                    child: InkWell(
                      key: Key('group-${g.id}'),
                      borderRadius: BorderRadius.circular(AppTokens.radiusLG),
                      onTap: () => context.push('/trainer/groups/${g.id}', extra: g),
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(child: Text(g.courseTitle, style: Theme.of(context).textTheme.titleMedium)),
                                StatusChip(label: g.statusLabel, color: g.status == 'running' ? AppTokens.primary : AppTokens.muted),
                              ],
                            ),
                            Text('${g.code} · ${g.roomName ?? ''}', style: const TextStyle(color: AppTokens.muted)),
                            const SizedBox(height: 8),
                            Wrap(
                              spacing: 16,
                              children: [
                                if (g.studentsCount != null) Text(t.studentsCount(g.studentsCount!)),
                                if (g.sessionsCount != null) Text(t.heldOf(g.heldSessionsCount ?? 0, g.sessionsCount!)),
                              ],
                            ),
                            if (next != null) ...[
                              const SizedBox(height: 6),
                              Text(t.nextSessionOn('${next.date} ${next.startTime}'), style: const TextStyle(fontWeight: FontWeight.w600)),
                            ],
                          ],
                        ),
                      ),
                    ),
                  );
                },
              ),
      ),
    );
  }
}
