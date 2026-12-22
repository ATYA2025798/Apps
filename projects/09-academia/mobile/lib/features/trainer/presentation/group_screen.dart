import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/academy_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_colors.dart';
import '../../../core/widgets/surfaces.dart';
import '../../academy/data/models.dart';

/// One group: sessions (tap → roster / QR) and students with attendance % and grade.
class GroupScreen extends ConsumerWidget {
  const GroupScreen({super.key, required this.group});

  final GroupInfo group;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: TitleWithName(group.courseTitle, group.code),
          bottom: TabBar(
            tabs: [
              Tab(text: t.sessions),
              Tab(text: t.students),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            _Sessions(group: group),
            _Students(group: group),
          ],
        ),
      ),
    );
  }
}

class _Sessions extends ConsumerWidget {
  const _Sessions({required this.group});

  final GroupInfo group;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(groupSessionsProvider(group.id));
    return switch (value) {
      AsyncData(:final value) => RefreshIndicator(
        onRefresh: () async => ref.invalidate(groupSessionsProvider(group.id)),
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Sheet(
              children: [
                for (final s in value)
                  SheetRow(
                    key: Key('session-${s.id}'),
                    leading: SizedBox(
                      width: 30,
                      child: Text(
                        '${s.number}',
                        style: UiType.figure.copyWith(fontSize: 22, color: s.isScheduled ? context.ui.mute : context.ui.ink),
                      ),
                    ),
                    title: joinFacts('، ', [s.date.replaceAll('-', '/'), s.startTime]),
                    facts: s.topic,
                    trailing: StateWord(s.statusLabel, sessionColor(context, s.status)),
                    below: s.presentCount == null || s.isScheduled
                        ? null
                        : Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            spacing: 4,
                            children: [
                              SeatStrip(filled: s.presentCount!, held: group.studentsCount ?? s.presentCount!, size: 9),
                              Text(
                                t.presentCount(s.presentCount!, group.studentsCount ?? 0),
                                style: UiType.label.copyWith(color: context.ui.mute),
                              ),
                            ],
                          ),
                    onTap: () => context.push('/trainer/groups/${group.id}/sessions/${s.id}', extra: group),
                  ),
              ],
            ),
          ],
        ),
      ),
      AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(groupSessionsProvider(group.id))),
      _ => const LoadingList(),
    };
  }
}

class _Students extends ConsumerWidget {
  const _Students({required this.group});

  final GroupInfo group;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(groupStudentsProvider(group.id));
    return switch (value) {
      AsyncData(:final value) => ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Sheet(
            children: [
              for (final s in value)
                SheetRow(
                  title: s.name,
                  facts: [
                    '${t.attendance} ${s.attendancePct.toStringAsFixed(0)}%',
                    if (s.gradePct != null) '${t.grade} ${s.gradePct!.toStringAsFixed(0)}%',
                  ].join('، '),
                  trailing: s.phone == null
                      ? null
                      : IconButton(
                          key: Key('call-${s.studentId}'),
                          tooltip: s.phone,
                          icon: const Icon(Icons.phone_rounded),
                          onPressed: () => launchUrl(Uri(scheme: 'tel', path: s.phone)),
                        ),
                ),
            ],
          ),
        ],
      ),
      AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(groupStudentsProvider(group.id))),
      _ => const LoadingList(),
    };
  }
}
