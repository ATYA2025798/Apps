import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/device_scene.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/models.dart';

/// How a device looks in a given state.
DeviceLook lookOf(String status, {bool screenBroken = false}) => switch (status) {
  'waiting_approval' => DeviceLook.tagged,
  'approved' || 'repairing' => DeviceLook.open,
  'waiting_parts' => DeviceLook.part,
  'testing' => DeviceLook.bars,
  'ready' || 'delivered' => DeviceLook.lit,
  'rejected_by_customer' || 'cannot_repair' => DeviceLook.down,
  _ => screenBroken ? DeviceLook.cracked : DeviceLook.dark,
};

BenchDevice benchDevice(TicketSummary t, {bool screenBroken = false}) =>
    BenchDevice(lookOf(t.status.value, screenBroken: screenBroken), t.device.type);

/// The state's dot: cyan is kept for a device that works again.
Color stateColor(BuildContext context, String status) => switch (status) {
  'ready' || 'delivered' => UiColors.lit,
  'waiting_approval' || 'waiting_parts' => context.ui.warn,
  'rejected_by_customer' || 'cannot_repair' => context.ui.bad,
  _ => context.ui.link,
};

/// The step of the six the customer also sees on the tracking page.
int stepOf(String status) => switch (status) {
  'received' => 1,
  'diagnosing' => 2,
  'waiting_approval' || 'rejected_by_customer' => 3,
  'approved' || 'waiting_parts' || 'repairing' => 4,
  'testing' || 'cannot_repair' => 5,
  _ => 6,
};

/// Six steps on one strip, lit when the device is ready.
class StepStrip extends StatelessWidget {
  const StepStrip(this.status, {super.key});

  final Labeled status;

  @override
  Widget build(BuildContext context) {
    final step = stepOf(status.value);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        ExcludeSemantics(
          child: Row(
            children: [
              for (var i = 1; i <= 6; i++) ...[
                if (i > 1) const SizedBox(width: 3),
                Expanded(
                  child: Container(height: 6, color: i > step ? UiColors.nightLine : (step == 6 ? UiColors.lit : UiColors.nightText)),
                ),
              ],
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
          child: Text(
            status.label,
            style: const TextStyle(fontSize: 20, height: 1.4, fontWeight: FontWeight.w700, color: Colors.white),
          ),
        ),
      ],
    );
  }
}

Color priorityColor(BuildContext context, String p) => switch (p) {
  'urgent' => context.ui.bad,
  'high' => context.ui.warn,
  _ => context.ui.mute,
};

String shortDate(BuildContext context, DateTime? d) {
  if (d == null) return '';
  // Western digits for dates, money and phones (docs/STANDARDS.md), whatever the UI language.
  return DateFormat('MM-dd HH:mm', 'en').format(d);
}

/// Room around a sheet's free content.
class SheetPad extends StatelessWidget {
  const SheetPad(this.child, {super.key});

  final Widget child;

  @override
  Widget build(BuildContext context) => Padding(padding: const EdgeInsets.fromLTRB(16, 12, 16, 14), child: child);
}

/// A thing and its price; the last line of a bill is [total].
class MoneyLine extends StatelessWidget {
  const MoneyLine(this.label, this.amount, {super.key, this.total = false, this.trailing});

  final String label, amount;
  final bool total;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return ConstrainedBox(
      constraints: const BoxConstraints(minHeight: 48),
      child: Padding(
        padding: EdgeInsetsDirectional.fromSTEB(16, 8, trailing == null ? 16 : 4, 8),
        child: Row(
          children: [
            Expanded(
              child: Text(
                label,
                style: total ? UiType.row.copyWith(color: c.ink) : TextStyle(fontSize: 15, color: c.text),
              ),
            ),
            const SizedBox(width: 12),
            Text(
              amount,
              textDirection: TextDirection.ltr,
              style: UiType.amount.copyWith(color: c.ink, fontSize: total ? 19 : 15),
            ),
            ?trailing,
          ],
        ),
      ),
    );
  }
}

/// Title of a bottom sheet.
class DrawerTitle extends StatelessWidget {
  const DrawerTitle(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: Text(
      text,
      style: TextStyle(fontSize: 19, height: 1.4, fontWeight: FontWeight.w700, color: context.ui.ink),
    ),
  );
}

/// Facts of one kind side by side, wrapped when they do not fit.
class StateLine extends StatelessWidget {
  const StateLine(this.ticket, this.priority, {super.key});

  final TicketSummary ticket;
  final Labeled priority;

  @override
  Widget build(BuildContext context) => Wrap(
    spacing: 14,
    runSpacing: 2,
    crossAxisAlignment: WrapCrossAlignment.center,
    children: [
      StateWord(ticket.status.label, stateColor(context, ticket.status.value)),
      Text(
        priority.label,
        style: TextStyle(
          fontSize: 13,
          fontWeight: priority.value == 'urgent' || priority.value == 'high' ? FontWeight.w600 : FontWeight.w400,
          color: priorityColor(context, priority.value),
        ),
      ),
    ],
  );
}
