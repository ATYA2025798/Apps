import 'package:cached_network_image/cached_network_image.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/labels.dart';
import '../data/reception_repository.dart';

/// Full-width green / red verdict with the member photo: "مرحباً — متبقٍ 12 يوماً" or the reason.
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
    final color = ok ? AppTokens.checkinAllowed : AppTokens.checkinDenied;
    final title = ok ? t.welcomeDaysLeft(d.daysLeft ?? 0) : denyReasonLabel(t, d.reason);
    final sub = [
      if (m != null) t.membershipNo(m.membershipNo),
      if (outcome.repeat) t.alreadyIn,
      if (!ok && d.endDate != null) t.endedOn(ltr(d.endDate!)),
    ].join(' · ');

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
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                _Avatar(url: m?.photoUrl, name: m?.name),
                const SizedBox(width: 12),
                Icon(ok ? Icons.check_circle_rounded : Icons.block_rounded, color: Colors.white, size: 56),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              title,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.w800),
            ),
            if (m != null)
              Text(
                m.name,
                textAlign: TextAlign.center,
                style: const TextStyle(color: Colors.white, fontSize: 19, fontWeight: FontWeight.w700),
              ),
            if (sub.isNotEmpty)
              Text(
                sub,
                textAlign: TextAlign.center,
                style: const TextStyle(color: Colors.white70, fontSize: 14),
              ),
          ],
        ),
      ),
    );
  }
}

class _Avatar extends StatelessWidget {
  const _Avatar({this.url, this.name});

  final String? url;
  final String? name;

  @override
  Widget build(BuildContext context) {
    final fallback = CircleAvatar(
      radius: 34,
      backgroundColor: Colors.white24,
      child: Text(
        (name ?? '?').characters.first,
        style: const TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.w700),
      ),
    );
    if (url == null) return fallback;
    return ClipOval(
      child: CachedNetworkImage(imageUrl: url!, width: 68, height: 68, fit: BoxFit.cover, errorWidget: (_, _, _) => fallback),
    );
  }
}
