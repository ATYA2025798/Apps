import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_colors.dart';
import '../../academy/data/models.dart';

class ScheduleScreen extends ConsumerWidget {
  const ScheduleScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.schedule)),
      body: StaleAsyncView<List<Session>>(
        value: ref.watch(scheduleProvider),
        onRefresh: () async {
          ref.invalidate(scheduleProvider);
          await ref.read(scheduleProvider.future);
        },
        builder: (sessions) {
          if (sessions.isEmpty) {
            return ListView(children: [EmptyView(icon: Icons.event_busy_rounded, message: t.noSessions)]);
          }
          final byDate = <String, List<Session>>{};
          for (final s in sessions) {
            byDate.putIfAbsent(s.date, () => []).add(s);
          }
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              for (final e in byDate.entries) ...[
                Padding(
                  padding: const EdgeInsets.only(top: 8, bottom: 6),
                  child: Text(e.key, textDirection: TextDirection.ltr, textAlign: TextAlign.start, style: Theme.of(context).textTheme.titleMedium),
                ),
                for (final s in e.value)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: Card(
                      child: ListTile(
                        leading: Text('${s.startTime}\n${s.endTime}', textDirection: TextDirection.ltr, style: const TextStyle(fontWeight: FontWeight.w600)),
                        title: Text(s.courseTitle ?? ''),
                        subtitle: Text([s.topic, s.room].whereType<String>().join(' · '), style: const TextStyle(color: AppTokens.muted)),
                        trailing: StatusChip(
                          label: s.myStatusLabel ?? s.statusLabel,
                          color: s.myStatus != null ? attendanceColor(s.myStatus) : sessionColor(s.status),
                        ),
                      ),
                    ),
                  ),
              ],
            ],
          );
        },
      ),
    );
  }
}
