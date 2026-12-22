import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';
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

String _western(String s) => s.replaceAllMapped(RegExp('[٠-٩]'), (m) => String.fromCharCode(m[0]!.codeUnitAt(0) - 0x630));

/// Material writes Arabic dates with Arabic-Indic digits; the brand uses 0-9 everywhere.
String dayLabel(BuildContext context, DateTime d) => _western(MaterialLocalizations.of(context).formatShortMonthDay(d));

String dateLabel(BuildContext context, DateTime d) => _western(MaterialLocalizations.of(context).formatShortDate(d));

String distanceLabel(AppLocalizations t, BloodRequestItem r) =>
    r.distanceKm == null ? t.sameCity : t.distanceKm(r.distanceKm!.toStringAsFixed(1));

/// How urgent a request is, always in words. Only a critical one gets a colour: the amber plate used for nothing else.
class UrgencyWord extends StatelessWidget {
  const UrgencyWord(this.urgency, {super.key});

  final String urgency;

  @override
  Widget build(BuildContext context) {
    final critical = urgency == 'critical';
    return Container(
      padding: critical ? const EdgeInsets.symmetric(horizontal: 8, vertical: 1) : EdgeInsets.zero,
      decoration: critical ? BoxDecoration(color: UiColors.critical, borderRadius: BorderRadius.circular(4)) : null,
      child: Text(
        urgencyLabel(AppLocalizations.of(context), urgency),
        style: UiType.label.copyWith(fontWeight: FontWeight.w600, color: critical ? const Color(0xFF171B20) : context.ui.text),
      ),
    );
  }
}

/// A blood group printed like the label of a blood bag. Always read left to right ("O+").
class BloodTypeLabel extends StatelessWidget {
  const BloodTypeLabel(this.type, {super.key});

  final String type;

  @override
  Widget build(BuildContext context) => Container(
    width: 52,
    height: 44,
    alignment: Alignment.center,
    decoration: BoxDecoration(
      color: context.ui.fill,
      border: Border.all(color: context.ui.line),
      borderRadius: BorderRadius.circular(6),
    ),
    child: Text(
      type,
      textDirection: TextDirection.ltr,
      style: TextStyle(fontSize: 18, height: 1.2, fontWeight: FontWeight.w700, color: context.ui.ink),
    ),
  );
}

/// One request in a list: group, hospital, what is needed and how far away.
class RequestRow extends StatelessWidget {
  RequestRow({required this.item, required this.onTap}) : super(key: Key('request-${item.id}'));

  final BloodRequestItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final going = item.myResponse == 'accepted' || item.myResponse == 'arrived';
    return SheetRow(
      onTap: onTap,
      leading: BloodTypeLabel(item.bloodType),
      title: item.hospital.name,
      facts: joinFacts('، ', [componentLabel(t, item.component), t.unitsLeft(item.unitsRemaining)]),
      below: going ? StateWord(t.onMyWay, context.ui.good) : null,
      trailing: Column(
        crossAxisAlignment: CrossAxisAlignment.end,
        mainAxisSize: MainAxisSize.min,
        children: [
          UrgencyWord(item.urgency),
          const SizedBox(height: 4),
          Text(distanceLabel(t, item), style: UiType.label.copyWith(color: context.ui.mute)),
        ],
      ),
    );
  }
}
