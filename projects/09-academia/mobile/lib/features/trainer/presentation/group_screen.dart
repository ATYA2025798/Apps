import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_colors.dart';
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
          title: Text(group.code),
          bottom: TabBar(
            labelColor: Colors.white,
            unselectedLabelColor: Colors.white70,
            indicatorColor: AppTokens.accent,
            tabs: [Tab(text: t.sessions), Tab(text: t.students)],
          ),
        ),
        body: TabBarView(children: [_Sessions(group: group), _Students(group: group)]),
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
        child: ListView.separated(
          padding: const EdgeInsets.all(16),
          itemCount: value.length,
          separatorBuilder: (_, _) => const SizedBox(height: 8),
          itemBuilder: (_, i) {
            final s = value[i];
            return Card(
              child: ListTile(
                key: Key('session-${s.id}'),
                leading: CircleAvatar(child: Text('${s.number}')),
                title: Text('${s.date}  ${s.startTime}', textDirection: TextDirection.ltr, textAlign: TextAlign.start),
                subtitle: Text([s.topic, if (s.presentCount != null && !s.isScheduled) t.presentCount(s.presentCount!, group.studentsCount ?? 0)].whereType<String>().join(' · ')),
                trailing: StatusChip(label: s.statusLabel, color: sessionColor(s.status)),
                onTap: () => context.push('/trainer/groups/${group.id}/sessions/${s.id}', extra: group),
              ),
            );
          },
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
      AsyncData(:final value) => ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: value.length,
        separatorBuilder: (_, _) => const Divider(height: 1),
        itemBuilder: (_, i) {
          final s = value[i];
          return ListTile(
            title: Text(s.name),
            subtitle: Text('${t.attendance} ${s.attendancePct.toStringAsFixed(0)}%${s.gradePct == null ? '' : ' · ${t.grade} ${s.gradePct!.toStringAsFixed(0)}%'}'),
          );
        },
      ),
      AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(groupStudentsProvider(group.id))),
      _ => const LoadingList(),
    };
  }
}
