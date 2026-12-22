import 'package:cached_network_image/cached_network_image.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/bar_scene.dart';
import '../../../core/widgets/labels.dart';
import '../data/access_rules.dart';
import '../data/reception_repository.dart';

/// Full-width lime / red verdict with the member photo: "مرحباً، متبقٍ 12 يوماً" or the reason.
/// Big type, icon + text (never colour alone), readable at arm's length.
class ScanResultCard extends StatelessWidget {
  const ScanResultCard({super.key, required this.outcome});

  final ScanOutcome outcome;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final d = outcome.decision;
    final m = outcome.member;
    final ok = d.allowed;
    final color = ok ? UiColors.go : const Color(0xFFB3261E);
    final ink = ok ? UiColors.night : Colors.white;
    final title = ok ? t.welcomeDaysLeft(d.daysLeft ?? 0) : denyReasonLabel(t, d.reason);
    final sub = joinFacts('، ', [
      if (m != null) t.membershipNo(ltr(m.membershipNo)),
      if (outcome.repeat) t.alreadyIn,
      if (!ok && d.endDate != null) endDateLabel(t, d.endDate!, outcome.at ?? DateTime.now()),
    ]);

    return Semantics(
      liveRegion: true,
      child: Material(
        key: Key(ok ? 'scanOk' : 'scanBad'),
        color: color,
        borderRadius: BorderRadius.circular(AppTheme.card),
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  Icon(ok ? Icons.check_rounded : Icons.block_rounded, color: ink, size: 44),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      title,
                      style: TextStyle(color: ink, fontSize: 25, height: 1.35, fontWeight: FontWeight.w800),
                    ),
                  ),
                ],
              ),
              if (ok && (d.daysLeft ?? 0) > 0)
                Padding(
                  padding: const EdgeInsets.only(top: 14),
                  child: PlateStrip(d.daysLeft!, height: 38, color: ink),
                ),
              if (m != null || sub.isNotEmpty) ...[
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  child: Divider(height: 1, color: ink.withValues(alpha: .25)),
                ),
                Row(
                  children: [
                    if (m != null) ...[_Avatar(url: m.photoUrl, name: m.name, ink: ink), const SizedBox(width: 14)],
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (m != null)
                            Text(
                              m.name,
                              style: TextStyle(color: ink, fontSize: 19, height: 1.4, fontWeight: FontWeight.w700),
                            ),
                          if (sub.isNotEmpty) Text(sub, style: TextStyle(color: ink, fontSize: 14, height: 1.5)),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _Avatar extends StatelessWidget {
  const _Avatar({this.url, this.name, required this.ink});

  final String? url;
  final String? name;
  final Color ink;

  @override
  Widget build(BuildContext context) {
    final fallback = CircleAvatar(
      radius: 34,
      backgroundColor: ink.withValues(alpha: .14),
      child: Text(
        (name ?? '?').characters.first,
        style: TextStyle(color: ink, fontSize: 26, fontWeight: FontWeight.w700),
      ),
    );
    if (url == null) return fallback;
    return ClipOval(
      child: CachedNetworkImage(imageUrl: url!, width: 68, height: 68, fit: BoxFit.cover, errorWidget: (_, _, _) => fallback),
    );
  }
}

/// «انتهى في» only for a date already past; «ينتهي في» for today or later (e.g. a frozen subscription that is still running).
String endDateLabel(AppLocalizations t, String endDate, DateTime today) =>
    endDate.compareTo(ymd(today)) < 0 ? t.endedOn(ltr(endDate)) : t.endsOn(ltr(endDate));
