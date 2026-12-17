import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../data/distributor_repository.dart';

/// Big green / red verdict: "استلم 2 حصة" or "استلم سابقاً 10:42". Readable at arm's length in the sun.
class ScanResultCard extends StatelessWidget {
  const ScanResultCard({super.key, required this.outcome});

  final ScanOutcome outcome;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final (ok, icon, title, name, sub) = switch (outcome) {
      ScanAccepted(:final household, :final portions) => (
        true,
        Icons.check_circle_rounded,
        t.scanAccepted(portions),
        household.headName,
        '${t.cardNo(household.cardNumber)} · ${t.membersCount(household.membersCount)}',
      ),
      ScanAlreadyClaimed(:final household, :final at) => (
        false,
        Icons.block_rounded,
        t.scanAlready(DateFormat.Hm().format(at.toLocal())),
        household.headName,
        t.cardNo(household.cardNumber),
      ),
      ScanSuspended(:final household) => (
        false,
        Icons.person_off_rounded,
        t.scanSuspended,
        household.headName,
        t.cardNo(household.cardNumber),
      ),
      ScanUnknown() => (false, Icons.help_outline_rounded, t.scanUnknown, null, null),
      ScanNoBatch() => (false, Icons.no_meals_rounded, t.scanNoBatch, null, null),
    };
    final color = ok ? AppTokens.success : AppTokens.danger;
    final needs = switch (outcome) {
      ScanAccepted(:final household) => household.specialNeeds,
      _ => null,
    };

    return Semantics(
      liveRegion: true,
      child: Container(
        key: Key(ok ? 'scanOk' : 'scanBad'),
        width: double.infinity,
        padding: const EdgeInsets.all(20),
        decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(AppTokens.radiusLG)),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, color: Colors.white, size: 64),
            const SizedBox(height: 8),
            Text(
              title,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w800),
            ),
            if (name != null) ...[
              const SizedBox(height: 6),
              Text(
                name,
                textAlign: TextAlign.center,
                style: const TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w700),
              ),
            ],
            if (sub != null)
              Text(
                sub,
                textAlign: TextAlign.center,
                style: const TextStyle(color: Colors.white70, fontSize: 14),
              ),
            if (needs != null && needs.isNotEmpty) ...[
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(color: Colors.white.withValues(alpha: .2), borderRadius: BorderRadius.circular(999)),
                child: Text('${t.specialNeeds}: $needs', style: const TextStyle(color: Colors.white, fontSize: 13)),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
