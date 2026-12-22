import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/power_now.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
          AsyncData(:final value) => _Schedule(value),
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

class _Schedule extends StatelessWidget {
  const _Schedule(this.value);

  final Map<String, dynamic> value;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    final schedules = (value['schedules'] as List).cast<Map<String, dynamic>>();
    final announcements = (value['announcements'] as List).cast<Map<String, dynamic>>();
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Sheet(
          title: value['power_source'] as String? ?? t.tabSchedule,
          children: [
            if (schedules.isEmpty)
              Padding(padding: const EdgeInsets.all(16), child: Text(t.noSchedule))
            else
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 20, 16, 12),
                child: DayBand(schedules: schedules, announcements: announcements),
              ),
            for (final sc in schedules)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        (sc['days'] as List).length == 7 ? t.everyDay : (sc['days'] as List).map((d) => t.days('$d')).join(t.listSeparator),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Text(
                      // Runs with the page, like the band above it.
                      '${sc['starts_at']} – ${sc['ends_at']}',
                      style: MwType.amount.copyWith(color: c.ink),
                    ),
                  ],
                ),
              ),
          ],
        ),
        const SizedBox(height: 16),
        Sheet(
          title: t.announcements,
          children: [
            if (announcements.isEmpty) Padding(padding: const EdgeInsets.all(16), child: Text(t.noAnnouncements)),
            for (final a in announcements)
              Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(
                      a['type'] == 'fault'
                          ? Icons.warning_rounded
                          : (a['type'] == 'planned_outage' ? Icons.power_off_rounded : Icons.campaign_rounded),
                      size: 22,
                      color: a['type'] == 'info' ? c.mute : c.warn,
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            a['title'] as String,
                            textDirection: directionOf(a['title'] as String),
                            style: MwType.row.copyWith(color: c.ink),
                          ),
                          Text(a['body'] as String, textDirection: directionOf(a['body'] as String)),
                          Text(_span(a), style: MwType.label.copyWith(color: c.mute)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ],
    );
  }

  String _span(Map<String, dynamic> a) {
    final from = DateTime.parse(a['starts_at'] as String).toLocal();
    final to = a['ends_at'] == null ? null : DateTime.parse(a['ends_at'] as String).toLocal();
    final sameDay = to != null && to.year == from.year && to.month == from.month && to.day == from.day;
    return DateFormat('yyyy-MM-dd HH:mm').format(from) +
        (to == null ? '' : ' – ${DateFormat(sameDay ? 'HH:mm' : 'yyyy-MM-dd HH:mm').format(to)}');
  }
}

/// Today's 24 hours as one band: running hours filled, the current one yellow, a line at this minute.
class DayBand extends StatefulWidget {
  const DayBand({super.key, required this.schedules, this.announcements = const [], this.clock = DateTime.now});

  final List<Map<String, dynamic>> schedules;
  final List<Map<String, dynamic>> announcements;
  final DateTime Function() clock;

  @override
  State<DayBand> createState() => _DayBandState();
}

class _DayBandState extends State<DayBand> {
  late final Timer _minute = Timer.periodic(const Duration(minutes: 1), (_) => setState(() {}));

  @override
  void initState() {
    super.initState();
    _minute;
  }

  @override
  void dispose() {
    _minute.cancel();
    super.dispose();
  }

  /// Today's part of every running window, in hours from midnight.
  List<(double, double)> _today(DateTime now) {
    final start = DateTime(now.year, now.month, now.day);
    double hour(DateTime d) => (d.difference(start).inMinutes / 60).clamp(0, 24).toDouble();
    return [
      for (final w in PowerNow.spans(widget.schedules, now, announcements: widget.announcements))
        if (hour(w.to) > hour(w.from)) (hour(w.from), hour(w.to)),
    ];
  }

  static String _clock(double h) {
    final m = (h * 60).round();
    return '${'${m ~/ 60}'.padLeft(2, '0')}:${'${m % 60}'.padLeft(2, '0')}';
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    final now = widget.clock();
    final at = now.hour + now.minute / 60;
    final navy = Theme.of(context).colorScheme.primary;
    final today = _today(now);
    final live = today.where((w) => at >= w.$1 && at < w.$2).firstOrNull;
    return Semantics(
      container: true,
      label: [
        today.isEmpty
            ? t.bandNone
            : t.bandHours(joinFacts(t.listSeparator, [for (final (a, b) in today) t.bandSpan(_clock(a), _clock(b))])),
        if (today.isNotEmpty) live != null ? t.bandOn : t.bandOff,
      ].join(' '),
      excludeSemantics: true,
      child: LayoutBuilder(
        builder: (context, box) {
          final w = box.maxWidth / 24;
          return Column(
            children: [
              SizedBox(
                height: 40,
                child: Stack(
                  clipBehavior: Clip.none,
                  children: [
                    Positioned.fill(
                      child: DecoratedBox(
                        decoration: BoxDecoration(color: c.line, borderRadius: BorderRadius.circular(4)),
                      ),
                    ),
                    for (final (a, b) in today)
                      PositionedDirectional(
                        start: a * w,
                        width: (b - a) * w,
                        top: 0,
                        bottom: 0,
                        child: DecoratedBox(
                          decoration: BoxDecoration(
                            color: (a, b) == live ? MwColors.live : navy,
                            borderRadius: BorderRadius.circular(4),
                            // Yellow alone is too faint on a light track.
                            border: (a, b) == live ? Border.all(color: const Color(0xFFA97F00)) : null,
                          ),
                        ),
                      ),
                    PositionedDirectional(
                      start: at * w - 1,
                      width: 2,
                      top: -5,
                      bottom: -5,
                      child: ColoredBox(color: c.ink),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              SizedBox(
                height: 20,
                child: Stack(
                  clipBehavior: Clip.none,
                  children: [
                    for (final h in [0, 6, 12, 18, 24])
                      PositionedDirectional(
                        // Centred on its hour; the two ends stay inside the sheet.
                        start: h == 0 ? 0 : (h == 24 ? null : h * w - 24),
                        end: h == 24 ? 0 : null,
                        width: 48,
                        child: Text(
                          '${'$h'.padLeft(2, '0')}:00',
                          textAlign: h == 0 ? TextAlign.start : (h == 24 ? TextAlign.end : TextAlign.center),
                          style: TextStyle(fontSize: 12, color: c.mute, fontFeatures: MwType.digits),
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
