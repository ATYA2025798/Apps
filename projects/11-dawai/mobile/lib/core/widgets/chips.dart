import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../../features/patient/data/patient_models.dart';
import '../l10n/app_localizations.dart';
import '../theme/app_theme.dart';
import '../util/bidi.dart';
import '../util/money.dart';
import 'surfaces.dart';

enum ExpiryBand { expired, d30, d90, ok }

ExpiryBand expiryBand(String ymdDate, {DateTime? from}) {
  final d = DateTime.tryParse(ymdDate);
  if (d == null) return ExpiryBand.ok;
  final days = daysUntil(d, from: from);
  if (days < 0) return ExpiryBand.expired;
  if (days <= 30) return ExpiryBand.d30;
  if (days <= 90) return ExpiryBand.d90;
  return ExpiryBand.ok;
}

/// The life left in a batch: twelve pockets, one filled for each month to go, then the words and the date.
/// The dashboard shows the same strip in its tables (App\Filament\Support\Fmt::life).
class LifeLine extends StatelessWidget {
  const LifeLine(this.date, {super.key, this.showDate = true});

  final String date;
  final bool showDate;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    final t = AppLocalizations.of(context);
    final d = DateTime.tryParse(date);
    if (d == null) return const SizedBox.shrink();
    final days = daysUntil(d);
    final band = expiryBand(date);
    final left = days < 0 ? 0 : math.min(12, math.max(1, (days / 30).ceil()));
    final fill = switch (band) {
      ExpiryBand.d30 => UiColors.soon,
      ExpiryBand.d90 => c.link,
      _ => c.edge,
    };
    return Wrap(
      spacing: 8,
      runSpacing: 2,
      crossAxisAlignment: WrapCrossAlignment.center,
      children: [
        ExcludeSemantics(
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              for (var i = 0; i < 12; i++)
                Container(
                  width: 6,
                  height: 6,
                  margin: const EdgeInsetsDirectional.only(end: 2),
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: i < left ? fill : null,
                    border: i < left ? null : Border.all(color: band == ExpiryBand.expired ? c.bad : c.line),
                  ),
                ),
            ],
          ),
        ),
        Text(
          days < 0 ? t.expiredAgo(-days) : t.expiresIn(days),
          style: TextStyle(
            fontSize: 13,
            height: 1.5,
            fontWeight: FontWeight.w600,
            color: switch (band) {
              ExpiryBand.expired => c.bad,
              ExpiryBand.d30 => c.warn,
              _ => c.text,
            },
          ),
        ),
        if (showDate)
          Text(
            ltr(date),
            style: UiType.label.copyWith(color: c.mute, fontFeatures: UiType.digits),
          ),
      ],
    );
  }
}

/// Patient-facing availability: words and a dot, never a number.
class AvailabilityWord extends StatelessWidget {
  const AvailabilityWord(this.availability, {super.key});

  final Availability availability;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return switch (availability) {
      Availability.available => StateWord(t.available, c.good),
      Availability.limited => StateWord(t.limited, c.edge),
      Availability.none => StateWord(t.notAvailable, c.line),
    };
  }
}
