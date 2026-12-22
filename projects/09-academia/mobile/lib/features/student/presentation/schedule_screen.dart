import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_colors.dart';
import '../../../core/widgets/surfaces.dart';
import '../../academy/data/models.dart';

class ScheduleScreen extends ConsumerWidget {
  const ScheduleScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final today = DateFormat('yyyy-MM-dd', 'en').format(ref.read(clockProvider)());
    final weekday = DateFormat.EEEE(Localizations.localeOf(context).languageCode);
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
            return ListView(
              children: [EmptyView(icon: Icons.event_busy_rounded, message: t.noSessions)],
            );
          }
          final byDate = <String, List<Session>>{};
          for (final s in sessions) {
            byDate.putIfAbsent(s.date, () => []).add(s);
          }
          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
            children: [
              for (final e in byDate.entries) ...[
                Padding(
                  padding: const EdgeInsets.fromLTRB(4, 12, 4, 8),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          e.key == today ? t.today : weekday.format(DateTime.parse(e.key)),
                          style: UiType.row.copyWith(color: e.key == today ? c.link : c.ink, fontWeight: FontWeight.w700),
                        ),
                      ),
                      Text(
                        e.key,
                        textDirection: TextDirection.ltr,
                        style: UiType.label.copyWith(color: c.mute, fontFeatures: UiType.digits),
                      ),
                    ],
                  ),
                ),
                Sheet(
                  children: [
                    for (final s in e.value)
                      SheetRow(
                        leading: SizedBox(
                          width: 50,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(s.startTime, style: UiType.amount.copyWith(color: c.ink)),
                              Text(
                                s.endTime,
                                style: UiType.label.copyWith(color: c.mute, fontFeatures: UiType.digits),
                              ),
                            ],
                          ),
                        ),
                        title: s.courseTitle ?? '',
                        facts: joinFacts('، ', [s.topic, s.room]),
                        below: StateWord(
                          s.myStatusLabel ?? s.statusLabel,
                          s.myStatus != null ? attendanceColor(context, s.myStatus) : sessionColor(context, s.status),
                        ),
                      ),
                  ],
                ),
              ],
            ],
          );
        },
      ),
    );
  }
}
