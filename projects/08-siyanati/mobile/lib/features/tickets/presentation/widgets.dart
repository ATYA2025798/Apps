import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../data/models.dart';

/// Coloured status pill — always with the status name (never colour alone).
class StatusChip extends StatelessWidget {
  const StatusChip(this.status, {super.key, this.dense = false});

  final Labeled status;
  final bool dense;

  @override
  Widget build(BuildContext context) => Container(
    padding: EdgeInsets.symmetric(horizontal: dense ? 8 : 12, vertical: dense ? 2 : 4),
    decoration: BoxDecoration(color: status.color, borderRadius: BorderRadius.circular(999)),
    child: Text(
      status.label,
      style: TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: dense ? 12 : 13),
    ),
  );
}

Color priorityColor(String p) => switch (p) {
  'urgent' => const Color(0xFFB91C1C),
  'high' => const Color(0xFFB45309),
  'normal' => const Color(0xFF526077),
  _ => const Color(0xFF94A3B8),
};

String shortDate(BuildContext context, DateTime? d) {
  if (d == null) return '—';
  // Western digits for dates, money and phones (docs/STANDARDS.md), whatever the UI language.
  return DateFormat('MM-dd HH:mm', 'en').format(d);
}

/// Section card with a title.
class SectionCard extends StatelessWidget {
  const SectionCard({super.key, required this.title, required this.child, this.trailing, this.icon});

  final String title;
  final Widget child;
  final Widget? trailing;
  final IconData? icon;

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              if (icon != null) ...[Icon(icon, size: 20, color: Theme.of(context).colorScheme.primary), const SizedBox(width: 8)],
              Expanded(child: Text(title, style: Theme.of(context).textTheme.titleMedium)),
              ?trailing,
            ],
          ),
          const SizedBox(height: 12),
          child,
        ],
      ),
    ),
  );
}
