import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/bidi.dart';
import '../data/distributor_repository.dart';

/// Big green / red verdict: "استلم 2 حصة" or "استلم سابقاً 10:42". Readable at arm's length in the sun.
class ScanResultCard extends StatelessWidget {
  const ScanResultCard({super.key, required this.outcome});

  final ScanOutcome outcome;

  /// With the date when it was not today: "10:42" alone looks like this morning.
  static String _when(DateTime at) {
    final time = DateFormat.Hm().format(at);
    return DateUtils.isSameDay(at, DateTime.now()) ? time : ltr('${DateFormat('yyyy-MM-dd', 'en').format(at)} $time');
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final (ok, icon, title, name, sub) = switch (outcome) {
      ScanAccepted(:final household, :final portions) => (
        true,
        Icons.check_circle_rounded,
        t.scanAccepted(portions),
        household.headName,
        joinFacts('، ', [t.cardNo(household.cardNumber), t.membersCount(household.membersCount)]),
      ),
      ScanAlreadyClaimed(:final household, :final at) => (
        false,
        Icons.block_rounded,
        t.scanAlready(_when(at.toLocal())),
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
        decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(AppTheme.card)),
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
                style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w500),
              ),
            ],
            if (sub != null)
              Text(
                sub,
                textAlign: TextAlign.center,
                style: const TextStyle(color: Colors.white, fontSize: 15),
              ),
            if (needs != null && needs.isNotEmpty) ...[
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: Divider(color: Colors.white38),
              ),
              Text(
                '${t.specialNeeds}: $needs',
                textAlign: TextAlign.center,
                style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w700),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
