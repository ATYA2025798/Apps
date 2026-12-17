import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
import '../../reception/data/access_rules.dart';
import '../data/member_repository.dart';
import 'member_providers.dart';

/// "بطاقتي": big QR for the door + subscription status and days left. Cached, so it opens without internet.
class CardScreen extends ConsumerWidget {
  const CardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(membershipProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.myCard)),
      body: value.when(
        loading: () => const LoadingList(count: 2),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(membershipProvider)),
        data: (d) => RefreshIndicator(
          onRefresh: () => ref.refresh(membershipProvider.future),
          child: _CardBody(data: d.$1, fromCache: d.$2),
        ),
      ),
    );
  }
}

class _CardBody extends StatelessWidget {
  const _CardBody({required this.data, required this.fromCache});

  final Json data;
  final bool fromCache;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final card = (data['card'] as Map).cast<String, dynamic>();
    final sub = (data['subscription'] as Map?)?.cast<String, dynamic>();
    final upcoming = (data['upcoming'] as Map?)?.cast<String, dynamic>();
    final door = (data['door_now'] as Map?)?.cast<String, dynamic>();
    final status = sub?['status'] as String?;
    final credits = (sub?['class_credits'] as Map?)?.cast<String, dynamic>();
    final balance = sub?['balance_minor'] as int? ?? 0;

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (fromCache)
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: Row(
              children: [
                const Icon(Icons.wifi_off_rounded, size: 18, color: AppTokens.warning),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(t.offlineCached, style: const TextStyle(color: AppTokens.warning)),
                ),
              ],
            ),
          ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              children: [
                Text(card['name'] as String, style: Theme.of(context).textTheme.headlineSmall, textAlign: TextAlign.center),
                Text(t.membershipNo(card['membership_no'] as String), style: const TextStyle(color: AppTokens.muted)),
                const SizedBox(height: 16),
                Semantics(
                  label: t.showAtDoor,
                  image: true,
                  child: Container(
                    key: const Key('memberQr'),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(AppTokens.radiusLG)),
                    child: QrImageView(data: card['qr_token'] as String, size: 240, backgroundColor: Colors.white),
                  ),
                ),
                const SizedBox(height: 8),
                Text(t.showAtDoor, style: const TextStyle(color: AppTokens.muted)),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: sub == null
                ? Text(t.noSubscription, key: const Key('noSubscription'))
                : Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(child: Text(sub['plan']?['name'] as String? ?? '', style: Theme.of(context).textTheme.titleMedium)),
                          StatusChip(label: subStatusLabel(t, status), color: subStatusColor(status)),
                        ],
                      ),
                      const SizedBox(height: 12),
                      if (status == 'active' || status == 'frozen')
                        Text(
                          t.daysLeft(sub['days_left'] as int),
                          key: const Key('daysLeft'),
                          style: Theme.of(context).textTheme.displaySmall?.copyWith(color: AppTokens.primary, fontWeight: FontWeight.w800),
                        ),
                      // A past end date reads «انتهى في», never «ساري حتى».
                      Text(
                        (sub['end_date'] as String).compareTo(ymd(DateTime.now())) < 0
                            ? t.endedOn(ltr(sub['end_date'] as String))
                            : t.validUntil(ltr(sub['end_date'] as String)),
                        key: const Key('subEnd'),
                      ),
                      if (status == 'frozen') Text(t.frozenUntil, style: const TextStyle(color: AppTokens.info)),
                      const Divider(height: 24),
                      _Line(
                        icon: Icons.pause_circle_outline_rounded,
                        text: t.freezeUsed(sub['frozen_days_used'] as int, (sub['max_freeze_days'] as int?) ?? 0),
                      ),
                      _Line(
                        icon: Icons.groups_rounded,
                        text:
                            '${t.credits}: ${credits?['limit'] == null ? t.unlimited : t.creditsLeft(credits!['remaining'] as int, credits['limit'] as int)}',
                      ),
                      if (balance > 0)
                        _Line(
                          icon: Icons.payments_rounded,
                          text: t.balanceDue(money(balance, sub['currency'] as String)),
                          color: AppTokens.danger,
                        ),
                      if (upcoming != null) _Line(icon: Icons.event_repeat_rounded, text: t.startsOn(ltr(upcoming['start_date'] as String))),
                    ],
                  ),
          ),
        ),
        if (door != null && !fromCache) ...[const SizedBox(height: 12), _DoorNow(door: door)],
      ],
    );
  }
}

class _DoorNow extends StatelessWidget {
  const _DoorNow({required this.door});

  final Json door;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final ok = door['result'] == 'allowed';
    final reason = DenyReasonApi.fromApi(door['reason'] as String?);
    return ListTile(
      tileColor: (ok ? AppTokens.checkinAllowed : AppTokens.checkinDenied).withValues(alpha: .1),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppTokens.radiusMD)),
      leading: Icon(ok ? Icons.check_circle_rounded : Icons.block_rounded, color: ok ? AppTokens.checkinAllowed : AppTokens.checkinDenied),
      title: Text(t.doorNow),
      subtitle: Text(ok ? t.allowed : denyReasonLabel(t, reason)),
    );
  }
}

class _Line extends StatelessWidget {
  const _Line({required this.icon, required this.text, this.color});

  final IconData icon;
  final String text;
  final Color? color;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 4),
    child: Row(
      children: [
        Icon(icon, size: 20, color: color ?? AppTokens.muted),
        const SizedBox(width: 8),
        Expanded(
          child: Text(text, style: TextStyle(color: color)),
        ),
      ],
    ),
  );
}
