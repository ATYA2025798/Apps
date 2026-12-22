import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/academy_scene.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../academy/data/models.dart';

/// The trainer's groups under the hall of the nearest session, one chair for each student.
class GroupsScreen extends ConsumerWidget {
  const GroupsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return Scaffold(
      body: StaleAsyncView<List<GroupInfo>>(
        value: ref.watch(trainerGroupsProvider),
        onRefresh: () async {
          ref.invalidate(trainerGroupsProvider);
          await ref.read(trainerGroupsProvider.future);
        },
        builder: (groups) {
          final soon = groups.where((g) => g.nextSession != null).toList()
            ..sort((a, b) => a.nextSession!.startsAt.compareTo(b.nextSession!.startsAt));
          final first = soon.firstOrNull;
          final next = first?.nextSession;
          return ListView(
            padding: EdgeInsets.zero,
            children: [
              Stage(
                title: t.myGroups,
                note: next == null
                    ? null
                    : joinFacts('، ', [t.nextSessionOn('${ltr(next.date.replaceAll('-', '/'))} ${ltr(next.startTime)}'), first!.roomName]),
                scene: first == null
                    ? null
                    : HallScene(
                        seats: first.studentsCount ?? 12,
                        here: {for (var i = 0; i < (next!.presentCount ?? 0); i++) i},
                        open: next.isOpen,
                      ),
                sceneHeight: 230,
                actions: [
                  IconButton(tooltip: t.profile, icon: const Icon(Icons.person_rounded), onPressed: () => context.push('/profile')),
                ],
              ),
              if (groups.isEmpty)
                EmptyView(icon: Icons.groups_rounded, message: t.noGroups)
              else
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Sheet(
                    children: [
                      for (final g in groups)
                        SheetRow(
                          key: Key('group-${g.id}'),
                          title: g.courseTitle,
                          facts: joinFacts('، ', [g.code, g.roomName]),
                          trailing: Icon(Icons.chevron_right_rounded, color: c.mute),
                          onTap: () => context.push('/trainer/groups/${g.id}', extra: g),
                          below: Wrap(
                            spacing: 16,
                            runSpacing: 2,
                            children: [
                              StateWord(g.statusLabel, g.status == 'running' ? c.action : c.edge),
                              if (g.studentsCount != null)
                                Text(t.studentsCount(g.studentsCount!), style: UiType.label.copyWith(color: c.text)),
                              if (g.sessionsCount != null)
                                Text(t.heldOf(g.heldSessionsCount ?? 0, g.sessionsCount!), style: UiType.label.copyWith(color: c.text)),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}
