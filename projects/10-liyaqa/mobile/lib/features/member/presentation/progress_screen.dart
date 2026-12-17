import 'package:fl_chart/fl_chart.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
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
                    labelColor: AppTokens.accent,
                    unselectedLabelColor: Colors.white70,
                    indicatorColor: AppTokens.accent,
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
                        padding: const EdgeInsets.all(16),
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: _Stat(label: t.visitsThisMonth, value: '${visits['this_month']}'),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: _Stat(label: t.totalVisits, value: '${visits['total']}'),
                              ),
                            ],
                          ),
                          const SizedBox(height: 16),
                          if (ms.isEmpty)
                            EmptyView(icon: Icons.monitor_weight_outlined, message: t.noMeasurements)
                          else ...[
                            MeasurementChart(measurements: ms, title: t.weight, field: 'weight_kg', color: AppTokens.primary),
                            const SizedBox(height: 12),
                            if (ms.any((m) => m['body_fat_pct'] != null))
                              MeasurementChart(measurements: ms, title: '${t.bodyFat} %', field: 'body_fat_pct', color: AppTokens.info),
                            const SizedBox(height: 12),
                            for (final m in ms.reversed)
                              ListTile(
                                dense: true,
                                leading: const Icon(Icons.straighten_rounded),
                                title: Text(t.kg('${m['weight_kg']}')),
                                subtitle: Text(
                                  [
                                    m['measured_on'],
                                    if (m['body_fat_pct'] != null) '${t.bodyFat} ${m['body_fat_pct']}%',
                                    if (m['trainer'] != null) t.byTrainer(m['trainer'] as String),
                                  ].join(' · '),
                                ),
                              ),
                          ],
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

class _Stat extends StatelessWidget {
  const _Stat({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(14),
      child: Column(
        children: [
          Text(
            value,
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(color: AppTokens.primary, fontWeight: FontWeight.w800),
          ),
          Text(
            label,
            textAlign: TextAlign.center,
            style: const TextStyle(color: AppTokens.muted, fontSize: 13),
          ),
        ],
      ),
    ),
  );
}

/// Line chart of one numeric field over the measurements (oldest → newest). Always LTR (time runs left to right).
class MeasurementChart extends StatelessWidget {
  const MeasurementChart({super.key, required this.measurements, required this.title, required this.field, required this.color});

  final List<Json> measurements;
  final String title;
  final String field;
  final Color color;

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

    return Card(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(12, 14, 16, 8),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('$title  ${points.last.y}', style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 12),
            SizedBox(
              height: 180,
              child: Directionality(
                textDirection: TextDirection.ltr,
                child: LineChart(
                  LineChartData(
                    minY: minY - pad,
                    maxY: maxY + pad,
                    gridData: const FlGridData(drawVerticalLine: false),
                    borderData: FlBorderData(show: false),
                    titlesData: FlTitlesData(
                      topTitles: const AxisTitles(),
                      rightTitles: const AxisTitles(),
                      leftTitles: const AxisTitles(sideTitles: SideTitles(showTitles: true, reservedSize: 40)),
                      bottomTitles: AxisTitles(
                        sideTitles: SideTitles(
                          showTitles: true,
                          interval: 1,
                          getTitlesWidget: (v, meta) => v.toInt() >= 0 && v.toInt() < labels.length && v == v.roundToDouble()
                              ? Padding(
                                  padding: const EdgeInsets.only(top: 4),
                                  child: Text(labels[v.toInt()], style: const TextStyle(fontSize: 10)),
                                )
                              : const SizedBox.shrink(),
                        ),
                      ),
                    ),
                    lineBarsData: [
                      LineChartBarData(
                        spots: points,
                        isCurved: true,
                        color: color,
                        barWidth: 3,
                        dotData: const FlDotData(show: true),
                        belowBarData: BarAreaData(show: true, color: color.withValues(alpha: .12)),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class WorkoutPlanView extends StatelessWidget {
  const WorkoutPlanView({super.key, required this.plan, this.embedded = false});

  final Json plan;

  /// Inside another scroll view (trainer detail): no own scrolling.
  final bool embedded;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final days = (plan['days'] as List).cast<Map>();
    return ListView(
      shrinkWrap: embedded,
      physics: embedded ? const NeverScrollableScrollPhysics() : null,
      padding: embedded ? EdgeInsets.zero : const EdgeInsets.all(16),
      children: [
        Text(plan['title'] as String, style: Theme.of(context).textTheme.headlineSmall),
        if (plan['trainer'] != null) Text(t.byTrainer(plan['trainer'] as String), style: const TextStyle(color: AppTokens.muted)),
        if (plan['notes'] != null) Padding(padding: const EdgeInsets.only(top: 6), child: Text(plan['notes'] as String)),
        const SizedBox(height: 12),
        for (final d in days)
          Card(
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(d['name'] as String, style: Theme.of(context).textTheme.titleMedium),
                  const SizedBox(height: 6),
                  for (final e in (d['exercises'] as List).cast<Map>())
                    ListTile(
                      dense: true,
                      contentPadding: EdgeInsets.zero,
                      leading: const Icon(Icons.fitness_center_rounded, color: AppTokens.primary),
                      title: Text(e['name'] as String),
                      subtitle: Text(
                        [
                          if (e['sets'] != null) t.setsReps(e['sets'] as int, '${e['reps'] ?? '-'}'),
                          if (e['rest_sec'] != null) t.restSec(e['rest_sec'] as int),
                          if (e['notes'] != null) e['notes'],
                        ].join(' · '),
                      ),
                    ),
                ],
              ),
            ),
          ),
      ],
    );
  }
}
