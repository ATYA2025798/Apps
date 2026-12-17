import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import 'providers.dart';

/// «جدول التشغيل والإعلانات».
class ScheduleScreen extends ConsumerWidget {
  const ScheduleScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final s = ref.watch(scheduleProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.tabSchedule),
        actions: [
          IconButton(tooltip: t.settings, onPressed: () => context.go('/s/schedule/more'), icon: const Icon(Icons.settings_rounded)),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(scheduleProvider.future),
        child: switch (s) {
          AsyncData(:final value) => ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Text(t.operatingHours(value['power_source'] as String? ?? ''), style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              if ((value['schedules'] as List).isEmpty) Text(t.noSchedule),
              for (final sc in (value['schedules'] as List).cast<Map<String, dynamic>>())
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.bolt_rounded, color: AppTokens.primary),
                    title: Text(
                      '${sc['starts_at']} — ${sc['ends_at']}',
                      textDirection: TextDirection.ltr,
                      textAlign: TextAlign.start,
                      style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18),
                    ),
                    subtitle: Text(
                      (sc['days'] as List).length == 7 ? t.everyDay : (sc['days'] as List).map((d) => t.days('$d')).join('، '),
                    ),
                  ),
                ),
              const SizedBox(height: 20),
              Text(t.announcements, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              if ((value['announcements'] as List).isEmpty) Text(t.noAnnouncements),
              for (final a in (value['announcements'] as List).cast<Map<String, dynamic>>())
                Card(
                  child: ListTile(
                    leading: Icon(
                      a['type'] == 'fault'
                          ? Icons.warning_rounded
                          : (a['type'] == 'planned_outage' ? Icons.power_off_rounded : Icons.campaign_rounded),
                      color: a['type'] == 'info' ? AppTokens.info : AppTokens.warning,
                    ),
                    title: Text(a['title'] as String, style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text(
                      [
                        a['body'] as String,
                        DateFormat('yyyy-MM-dd HH:mm').format(DateTime.parse(a['starts_at'] as String).toLocal()) +
                            (a['ends_at'] == null
                                ? ''
                                : ' — ${DateFormat('HH:mm').format(DateTime.parse(a['ends_at'] as String).toLocal())}'),
                      ].join('\n'),
                    ),
                  ),
                ),
            ],
          ),
          AsyncError(:final error) => ListView(
            children: [
              const SizedBox(height: 60),
              ErrorView(error: error, onRetry: () => ref.invalidate(scheduleProvider)),
            ],
          ),
          _ => const LoadingList(),
        },
      ),
    );
  }
}
