import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/bar_scene.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../reception/data/access_rules.dart';
import '../data/member_repository.dart';
import 'member_providers.dart';

/// "بطاقتي": the days left as a loaded bar, then the QR for the door. Cached, so it opens without internet.
class CardScreen extends ConsumerWidget {
  const CardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(membershipProvider);
    return Scaffold(
      body: value.when(
        loading: () => const SafeArea(child: LoadingList(count: 2)),
        error: (e, _) => SafeArea(
          child: ErrorView(error: e, onRetry: () => ref.invalidate(membershipProvider)),
        ),
        data: (d) => RefreshIndicator(
          onRefresh: () => ref.refresh(membershipProvider.future),
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              _Days(sub: (d.$1['subscription'] as Map?)?.cast<String, dynamic>()),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (d.$2) ...[
                      Notice(t.offlineCached, icon: Icons.wifi_off_rounded, color: context.ui.warn),
                      const SizedBox(height: 16),
                    ],
                    _Card(data: d.$1, fromCache: d.$2),
                    if (d.$1['subscription'] != null) ...[const SizedBox(height: 16), _Terms(data: d.$1)],
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Days extends StatelessWidget {
  const _Days({required this.sub});

  final Json? sub;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final s = sub;
    if (s == null) return Stage(title: t.noCurrent, note: t.noSubscription, scene: const BarScene(0), sceneHeight: 180);
    final status = s['status'] as String?;
    final live = status == 'active' || status == 'frozen';
    final days = live ? s['days_left'] as int : 0;
    final end = s['end_date'] as String;
    final credits = (s['class_credits'] as Map?)?.cast<String, dynamic>();
    return Stage(
      title: live ? t.daysLeft(days) : t.noCurrent,
      // A past end date reads «انتهى في», never «ساري حتى».
      note: status == 'frozen'
          ? t.frozenUntil
          : (end.compareTo(ymd(DateTime.now())) < 0 ? t.endedOn(ltr(end)) : (live ? t.validUntil(ltr(end)) : t.endsOn(ltr(end)))),
      scene: BarScene(days, load: loadOf(days, frozen: status == 'frozen')),
      sceneHeight: 180,
      footer: StageFigures([
        StageFigure(
          credits?['limit'] == null ? t.unlimited : t.creditsLeft(credits!['remaining'] as int, credits['limit'] as int),
          t.credits,
        ),
        StageFigure(t.nOfAll(s['frozen_days_used'] as int, (s['max_freeze_days'] as int?) ?? 0), t.freezeDays),
      ]),
    );
  }
}

class _Card extends StatelessWidget {
  const _Card({required this.data, required this.fromCache});

  final Json data;
  final bool fromCache;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final card = (data['card'] as Map).cast<String, dynamic>();
    final door = fromCache ? null : (data['door_now'] as Map?)?.cast<String, dynamic>();
    final ok = door?['result'] == 'allowed';
    return Sheet(
      divided: false,
      children: [
        SheetRow(
          title: card['name'] as String,
          facts: t.membershipNo(ltr(card['membership_no'] as String)),
          trailing: door == null
              ? null
              : Semantics(
                  label: t.doorNow,
                  child: StateWord(
                    ok ? t.allowed : denyReasonLabel(t, DenyReasonApi.fromApi(door['reason'] as String?)),
                    ok ? c.good : c.bad,
                  ),
                ),
        ),
        Center(
          child: Semantics(
            label: t.showAtDoor,
            image: true,
            child: Container(
              key: const Key('memberQr'),
              color: Colors.white,
              padding: const EdgeInsets.all(12),
              child: QrImageView(data: card['qr_token'] as String, size: 220, padding: EdgeInsets.zero, backgroundColor: Colors.white),
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
          child: Text(
            t.showAtDoor,
            textAlign: TextAlign.center,
            style: UiType.label.copyWith(color: c.mute),
          ),
        ),
      ],
    );
  }
}

class _Terms extends StatelessWidget {
  const _Terms({required this.data});

  final Json data;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final sub = (data['subscription'] as Map).cast<String, dynamic>();
    final upcoming = (data['upcoming'] as Map?)?.cast<String, dynamic>();
    final status = sub['status'] as String?;
    final balance = sub['balance_minor'] as int? ?? 0;
    return Sheet(
      children: [
        SheetRow(
          title: sub['plan']?['name'] as String? ?? '',
          facts: upcoming == null ? null : t.startsOn(ltr(upcoming['start_date'] as String)),
          trailing: StateWord(subStatusLabel(t, status), subStatusColor(context, status)),
        ),
        if (balance > 0)
          Padding(
            padding: const EdgeInsets.all(16),
            child: Text(t.balanceDue(money(balance, sub['currency'] as String)), style: UiType.row.copyWith(color: context.ui.bad)),
          ),
      ],
    );
  }
}
