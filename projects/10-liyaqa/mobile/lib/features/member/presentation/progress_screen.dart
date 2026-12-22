import 'package:fl_chart/fl_chart.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/bar_scene.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/member_repository.dart';
import 'member_providers.dart';

/// "تقدمي": weight / body-fat chart from the trainer's measurements, visits, and "برنامجي" (workout plan).
class ProgressScreen extends ConsumerWidget {
  const ProgressScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return ref
        .watch(progressProvider)
        .when(
          loading: () => Scaffold(
            appBar: AppBar(title: Text(t.myProgress)),
            body: const LoadingList(),
          ),
          error: (e, _) => Scaffold(
            appBar: AppBar(title: Text(t.myProgress)),
            body: ErrorView(error: e, onRetry: () => ref.invalidate(progressProvider)),
          ),
          data: (d) {
            final data = d.$1;
            final ms = (data['measurements'] as List).cast<Json>();
            final plan = (data['workout_plan'] as Map?)?.cast<String, dynamic>();
            final visits = (data['visits'] as Map).cast<String, dynamic>();
            return DefaultTabController(
              length: 2,
              child: Scaffold(
                appBar: AppBar(
                  title: Text(t.myProgress),
                  bottom: TabBar(
                    tabs: [
                      Tab(text: t.myProgress),
                      Tab(text: t.workoutPlan),
                    ],
                  ),
                ),
                body: TabBarView(
                  children: [
                    RefreshIndicator(
                      onRefresh: () => ref.refresh(progressProvider.future),
                      child: ListView(
                        padding: EdgeInsets.zero,
                        children: [
                          Stage(
                            title: t.visitsMonth(visits['this_month'] as int),
                            scene: BarScene(visits['this_month'] as int, load: Load.past),
                            sceneHeight: 160,
                            footer: StageFigure('${visits['total']}', t.totalVisits),
                          ),
                          Padding(
                            padding: const EdgeInsets.all(16),
                            child: ms.isEmpty
                                ? EmptyView(icon: Icons.monitor_weight_outlined, message: t.noMeasurements)
                                : Column(
                                    crossAxisAlignment: CrossAxisAlignment.stretch,
                                    children: [
                                      ...measurementCharts(t, ms),
                                      Sheet(
                                        title: t.measurements,
                                        children: [
                                          for (final m in ms.reversed)
                                            SheetRow(
                                              title: t.kg('${m['weight_kg']}'),
                                              facts: joinFacts('، ', [
                                                if (m['body_fat_pct'] != null) '${t.bodyFat} ${ltr('${m['body_fat_pct']}%')}',
                                                if (m['trainer'] != null) m['trainer'] as String,
                                              ]),
                                              trailing: Text(
                                                m['measured_on'] as String,
                                                textDirection: TextDirection.ltr,
                                                style: UiType.label.copyWith(color: context.ui.mute),
                                              ),
                                            ),
                                        ],
                                      ),
                                    ],
                                  ),
                          ),
                        ],
                      ),
                    ),
                    plan == null ? EmptyView(icon: Icons.fitness_center_rounded, message: t.noPlan) : WorkoutPlanView(plan: plan),
                  ],
                ),
              ),
            );
          },
        );
  }
}

/// Weight, then body fat when it was ever measured, each with the gap that follows it.
List<Widget> measurementCharts(AppLocalizations t, List<Json> ms) => [
  MeasurementChart(measurements: ms, title: t.weight, field: 'weight_kg', unit: t.kg),
  const SizedBox(height: 16),
  if (ms.any((m) => m['body_fat_pct'] != null)) ...[
    MeasurementChart(measurements: ms, title: t.bodyFat, field: 'body_fat_pct', unit: (v) => ltr('$v%')),
    const SizedBox(height: 16),
  ],
];

/// Line chart of one numeric field over the measurements (oldest → newest). Always LTR (time runs left to right).
class MeasurementChart extends StatelessWidget {
  const MeasurementChart({super.key, required this.measurements, required this.title, required this.field, required this.unit});

  final List<Json> measurements;
  final String title;
  final String field;
  final String Function(String value) unit;

  @override
  Widget build(BuildContext context) {
    final points = <FlSpot>[];
    final labels = <String>[];
    for (final m in measurements) {
      final v = m[field];
      if (v == null) continue;
      points.add(FlSpot(points.length.toDouble(), (v as num).toDouble()));
      labels.add((m['measured_on'] as String).substring(5));
    }
    if (points.isEmpty) return const SizedBox.shrink();
    final ys = points.map((p) => p.y);
    final minY = ys.reduce((a, b) => a < b ? a : b);
    final maxY = ys.reduce((a, b) => a > b ? a : b);
    final pad = ((maxY - minY) * .2).clamp(1, 20).toDouble();

    final c = context.ui;
    final tick = TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 12, color: c.mute);
    return Sheet(
      title: title,
      trailing: Text(unit('${points.last.y}'), style: UiType.amount.copyWith(color: c.ink)),
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(8, 16, 20, 10),
          child: SizedBox(
            height: 160,
            child: Directionality(
              textDirection: TextDirection.ltr,
              child: LineChart(
                LineChartData(
                  minY: minY - pad,
                  maxY: maxY + pad,
                  gridData: FlGridData(drawVerticalLine: false, getDrawingHorizontalLine: (_) => FlLine(color: c.lineSoft, strokeWidth: 1)),
                  borderData: FlBorderData(show: false),
                  titlesData: FlTitlesData(
                    topTitles: const AxisTitles(),
                    rightTitles: const AxisTitles(),
                    leftTitles: AxisTitles(
                      sideTitles: SideTitles(
                        showTitles: true,
                        reservedSize: 40,
                        minIncluded: false,
                        maxIncluded: false,
                        getTitlesWidget: (v, meta) => SideTitleWidget(
                          meta: meta,
                          child: Text(meta.formattedValue, style: tick),
                        ),
                      ),
                    ),
                    bottomTitles: AxisTitles(
                      sideTitles: SideTitles(
                        showTitles: true,
                        reservedSize: 26,
                        interval: (points.length / 5).ceilToDouble(),
                        getTitlesWidget: (v, meta) => v >= 0 && v < labels.length && v == v.roundToDouble()
                            ? SideTitleWidget(
                                meta: meta,
                                child: Text(labels[v.toInt()], style: tick),
                              )
                            : const SizedBox.shrink(),
                      ),
                    ),
                  ),
                  lineBarsData: [
                    LineChartBarData(
                      spots: points,
                      color: c.ink,
                      barWidth: 2.5,
                      dotData: FlDotData(
                        getDotPainter: (spot, _, _, i) => FlDotCirclePainter(
                          radius: i == points.length - 1 ? 6 : 3.5,
                          color: i == points.length - 1 ? c.action : c.ink,
                          strokeWidth: 2,
                          strokeColor: c.card,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

/// The plan as it is read between sets: a sheet for every day, sets and reps at the edge.
class WorkoutPlanView extends StatelessWidget {
  const WorkoutPlanView({super.key, required this.plan, this.embedded = false});

  final Json plan;

  /// Inside another scroll view (trainer detail): no own scrolling.
  final bool embedded;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final body = Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(plan['title'] as String, style: Theme.of(context).textTheme.titleLarge),
        if (plan['trainer'] != null) Text(plan['trainer'] as String, style: UiType.label.copyWith(color: c.mute)),
        if (plan['notes'] != null) Padding(padding: const EdgeInsets.only(top: 6), child: Text(plan['notes'] as String)),
        for (final d in (plan['days'] as List).cast<Map>()) ...[
          const SizedBox(height: 14),
          Sheet(
            title: d['name'] as String,
            children: [
              for (final e in (d['exercises'] as List).cast<Map>())
                SheetRow(
                  title: e['name'] as String,
                  facts: joinFacts('، ', [if (e['rest_sec'] != null) t.restSec(e['rest_sec'] as int), e['notes'] as String?]),
                  trailing: e['sets'] == null
                      ? null
                      : Text(
                          t.setsReps(e['sets'] as int, '${e['reps'] ?? '-'}'),
                          textDirection: TextDirection.ltr,
                          style: UiType.amount.copyWith(color: c.ink),
                        ),
                ),
            ],
          ),
        ],
      ],
    );
    return embedded ? body : SingleChildScrollView(padding: const EdgeInsets.all(16), child: body);
  }
}
