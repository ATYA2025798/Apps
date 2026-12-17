import 'package:material_ui/material_ui.dart';

import '../../features/patient/data/patient_models.dart';
import '../l10n/app_localizations.dart';
import '../theme/app_tokens.dart';
import '../util/money.dart';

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

Color expiryColor(ExpiryBand b) => switch (b) {
  ExpiryBand.expired => AppTokens.expiryExpired,
  ExpiryBand.d30 => AppTokens.expiryD30,
  ExpiryBand.d90 => AppTokens.expiryD90,
  ExpiryBand.ok => AppTokens.expiryOk,
};

/// "2027-03-01 · بعد 74 يوماً" coloured by how close the expiry is (colour is never the only signal).
class ExpiryChip extends StatelessWidget {
  const ExpiryChip(this.date, {super.key});

  final String date;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final d = DateTime.tryParse(date);
    final days = d == null ? 0 : daysUntil(d);
    final c = expiryColor(expiryBand(date));
    return _Pill(
      color: c,
      icon: days < 0 ? Icons.block_rounded : Icons.event_rounded,
      text: '$date · ${days < 0 ? t.expiredAgo(-days) : t.expiresIn(days)}',
    );
  }
}

/// Patient-facing availability indicator — text + icon + colour, never a number.
class AvailabilityChip extends StatelessWidget {
  const AvailabilityChip(this.availability, {super.key});

  final Availability availability;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return switch (availability) {
      Availability.available => _Pill(color: AppTokens.availabilityAvailable, icon: Icons.check_circle_rounded, text: t.available),
      Availability.limited => _Pill(color: AppTokens.availabilityLimited, icon: Icons.error_outline_rounded, text: t.limited),
      Availability.none => _Pill(color: AppTokens.availabilityNone, icon: Icons.remove_circle_outline_rounded, text: t.notAvailable),
    };
  }
}

class _Pill extends StatelessWidget {
  const _Pill({required this.color, required this.icon, required this.text});

  final Color color;
  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
    decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(999), border: Border.all(color: color.withValues(alpha: .5))),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 16, color: color),
        const SizedBox(width: 6),
        Flexible(child: Text(text, style: TextStyle(color: color, fontWeight: FontWeight.w600, fontSize: 13))),
      ],
    ),
  );
}
