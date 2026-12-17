import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../data/models.dart';

String urgencyLabel(AppLocalizations t, String u) => switch (u) {
  'critical' => t.urgency_critical,
  'urgent' => t.urgency_urgent,
  _ => t.urgency_normal,
};

String componentLabel(AppLocalizations t, String c) => switch (c) {
  'platelets' => t.component_platelets,
  'plasma' => t.component_plasma,
  _ => t.component_whole,
};

/// Urgency is shown with an icon + text, never colour alone (the brand primary is already red).
class UrgencyChip extends StatelessWidget {
  const UrgencyChip(this.urgency, {super.key});

  final String urgency;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final (color, icon) = switch (urgency) {
      'critical' => (AppTokens.urgencyCritical, Icons.bolt_rounded),
      'urgent' => (AppTokens.urgencyUrgent, Icons.schedule_rounded),
      _ => (AppTokens.urgencyNormal, Icons.circle_outlined),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(999)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 16, color: Colors.white),
          const SizedBox(width: 4),
          Text(
            urgencyLabel(t, urgency),
            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 13),
          ),
        ],
      ),
    );
  }
}

/// The blood type in a drop-shaped badge (the most important information on a card).
class BloodTypeBadge extends StatelessWidget {
  const BloodTypeBadge(this.type, {super.key, this.size = 56});

  final String type;
  final double size;

  @override
  Widget build(BuildContext context) => Semantics(
    label: type,
    child: Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(color: Theme.of(context).colorScheme.primary, borderRadius: BorderRadius.circular(size / 3)),
      child: Text(
        type,
        textDirection: TextDirection.ltr,
        style: TextStyle(color: Theme.of(context).colorScheme.onPrimary, fontWeight: FontWeight.w700, fontSize: size * .36),
      ),
    ),
  );
}

/// Card used in the home preview and the requests list: hospital, blood type, urgency, units left, distance.
class RequestCard extends StatelessWidget {
  const RequestCard({super.key, required this.item, required this.onTap});

  final BloodRequestItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final theme = Theme.of(context);
    return Card(
      key: Key('request-${item.id}'),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              BloodTypeBadge(item.bloodType),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(item.hospital.name, style: theme.textTheme.titleMedium, maxLines: 2, overflow: TextOverflow.ellipsis),
                    const SizedBox(height: 4),
                    Text('${componentLabel(t, item.component)} · ${t.unitsLeft(item.unitsRemaining)}', style: theme.textTheme.bodyMedium),
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 8,
                      runSpacing: 4,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        UrgencyChip(item.urgency),
                        Text(
                          item.distanceKm != null ? t.distanceKm(item.distanceKm!.toStringAsFixed(1)) : t.sameCity,
                          style: theme.textTheme.labelLarge?.copyWith(color: theme.colorScheme.onSurfaceVariant),
                        ),
                        if (item.myResponse == 'accepted' || item.myResponse == 'arrived')
                          const Icon(Icons.check_circle_rounded, size: 18, color: AppTokens.success),
                      ],
                    ),
                  ],
                ),
              ),
              const Icon(Icons.chevron_left_rounded, textDirection: TextDirection.ltr),
            ],
          ),
        ),
      ),
    );
  }
}
