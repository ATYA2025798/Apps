import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/power_now.dart';
import '../../../core/widgets/house_scene.dart';
import 'providers.dart';

/// The first thing a subscriber wants to know: is there electricity now, and until when.
class PowerStage extends ConsumerStatefulWidget {
  const PowerStage({super.key, required this.connected, this.action});

  /// False when the subscription itself is disconnected or suspended: the house stays dark whatever the schedule says.
  /// Null until the account is known: nothing is claimed yet.
  final bool? connected;
  final Widget? action;

  @override
  ConsumerState<PowerStage> createState() => _PowerStageState();
}

class _PowerStageState extends ConsumerState<PowerStage> {
  Timer? _change;

  @override
  void dispose() {
    _change?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final load = ref.watch(scheduleProvider);
    final schedule = load.value;
    final now = DateTime.now();
    final power = schedule == null
        ? null
        : PowerNow.from(
            (schedule['schedules'] as List).cast<Map<String, dynamic>>(),
            now,
            announcements: (schedule['announcements'] as List).cast<Map<String, dynamic>>(),
          );

    // Redraw exactly when the state flips.
    _change?.cancel();
    final at = [?power?.changesAt, ?power?.outageUntil].fold<DateTime?>(null, (a, b) => a == null || b.isBefore(a) ? b : a);
    if (at != null) _change = Timer(at.difference(now) + const Duration(seconds: 1), () => mounted ? setState(() {}) : null);

    final on = widget.connected == true && (power?.on ?? false);
    final (title, detail) = switch (power) {
      _ when widget.connected == false => (t.powerLineOff, t.payFirst),
      null when schedule != null => (t.noSchedule, null),
      null when load.hasError => (t.scheduleFailed, null),
      null => (null, null),
      _ when widget.connected == null => (null, null),
      PowerNow(outage: true, :final outageUntil?) => (t.powerOff, t.outageUntil(_when(t, outageUntil, now))),
      PowerNow(outage: true) => (t.powerOff, t.outageOpen),
      PowerNow(on: true, :final changesAt?) => (t.powerOn, t.powerUntil(_when(t, changesAt, now))),
      PowerNow(:final changesAt?) => (t.powerOff, t.powerNext(_when(t, changesAt, now))),
      _ => (t.powerOff, null),
    };
    final top = MediaQuery.paddingOf(context).top;

    return Container(
      color: MwColors.night,
      height: 292 + top,
      padding: EdgeInsets.only(top: top),
      child: Stack(
        children: [
          Positioned.fill(top: 56, child: HouseScene(on: on)),
          if (title != null)
            PositionedDirectional(
              start: 16,
              top: 14,
              end: 64,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 10,
                        height: 10,
                        decoration: BoxDecoration(color: on ? MwColors.live : const Color(0xFF6C7DB0), shape: BoxShape.circle),
                      ),
                      const SizedBox(width: 8),
                      Flexible(
                        child: Text(
                          title,
                          style: const TextStyle(color: Colors.white, fontSize: 22, height: 1.35, fontWeight: FontWeight.w700),
                        ),
                      ),
                    ],
                  ),
                  if (detail != null)
                    Padding(
                      padding: const EdgeInsetsDirectional.only(start: 18),
                      child: Text(detail, style: const TextStyle(color: MwColors.nightText, fontSize: 15)),
                    ),
                  if (schedule == null && load.hasError && widget.connected != false)
                    TextButton(
                      style: TextButton.styleFrom(foregroundColor: Colors.white),
                      onPressed: () => ref.invalidate(scheduleProvider),
                      child: Text(t.retry),
                    ),
                ],
              ),
            ),
          if (widget.action != null) PositionedDirectional(end: 4, top: 6, child: widget.action!),
        ],
      ),
    );
  }

  String _when(AppLocalizations t, DateTime at, DateTime now) {
    final time = DateFormat('HH:mm').format(at);
    final days = DateTime(at.year, at.month, at.day).difference(DateTime(now.year, now.month, now.day)).inHours / 24;
    return switch (days.round()) {
      0 => time,
      1 => '${t.tomorrow} $time',
      _ => '${t.days('${at.weekday % 7}')} $time',
    };
  }
}
