import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/bag_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/models.dart';
import 'widgets.dart';

/// Opens the dialer / a map. Overridable in tests.
final launcherProvider = Provider<Future<bool> Function(Uri)>(
  (ref) =>
      (uri) => launchUrl(uri, mode: LaunchMode.externalApplication),
);

/// Spec §6 request details: accept / decline, call the blood bank, map.
class RequestDetailScreen extends ConsumerStatefulWidget {
  const RequestDetailScreen({super.key, required this.id});

  final int id;

  @override
  ConsumerState<RequestDetailScreen> createState() => _RequestDetailScreenState();
}

class _RequestDetailScreenState extends ConsumerState<RequestDetailScreen> {
  bool _busy = false;

  Future<void> _respond(String action) async {
    final t = AppLocalizations.of(context);
    setState(() => _busy = true);
    try {
      await ref.read(donorRepositoryProvider).respond(widget.id, action);
      ref.invalidate(requestProvider(widget.id));
      ref.invalidate(nearbyProvider);
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    // A donor on the way must see a cancelled request without pulling the page.
    ref.listen(unreadPollerProvider, (_, _) {});
    final req = ref.watch(requestProvider(widget.id));
    return switch (req) {
      AsyncData(:final value) => _page(t, value),
      AsyncError(:final error) => Scaffold(
        appBar: AppBar(title: Text(t.requests)),
        body: ErrorView(error: error, onRetry: () => ref.invalidate(requestProvider(widget.id))),
      ),
      _ => Scaffold(
        appBar: AppBar(title: Text(t.requests)),
        body: const LoadingList(count: 2),
      ),
    };
  }

  Widget _page(AppLocalizations t, BloodRequestItem r) {
    final c = context.ui;
    final launch = ref.read(launcherProvider);
    final h = r.hospital;
    final status = _statusMessage(t, r);
    final quiet = r.released || r.myResponse == 'declined' || r.myResponse == 'no_show';
    final going = r.myResponse == 'accepted' || r.myResponse == 'arrived';
    final canAnswer = r.isOpen && r.myResponse != 'donated' && r.myResponse != 'no_show';
    final ends = r.expiresAt.toLocal();

    return Scaffold(
      bottomNavigationBar: !canAnswer || r.myResponse == 'arrived'
          ? null
          : ActionDock(
              children: [
                if (r.myResponse != 'declined')
                  OutlinedButton(key: const Key('decline'), onPressed: _busy ? null : () => _respond('decline'), child: Text(t.decline)),
                if (!going)
                  FilledButton(
                    key: const Key('accept'),
                    onPressed: _busy || !r.canAccept ? null : () => _respond('accept'),
                    child: Text(t.accept),
                  ),
              ],
            ),
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          Stage(
            back: true,
            title: h.name,
            note: joinFacts('، ', [h.city, componentLabel(t, r.component)]),
            sceneHeight: 200,
            scene: BagScene.units(r.bloodType, received: r.unitsNeeded - r.unitsRemaining, needed: r.unitsNeeded),
            footer: Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          t.unitsLeft(r.unitsRemaining),
                          key: const Key('unitsLeft'),
                          style: const TextStyle(fontSize: 24, height: 1.4, fontWeight: FontWeight.w700, color: Colors.white),
                        ),
                        Text(
                          t.unitsOf(r.unitsNeeded - r.unitsRemaining, r.unitsNeeded),
                          style: const TextStyle(fontSize: 14, height: 1.5, color: UiColors.nightText),
                        ),
                      ],
                    ),
                  ),
                  if (r.urgency != 'normal')
                    Text(
                      urgencyLabel(t, r.urgency),
                      style: TextStyle(
                        fontSize: 20,
                        height: 1.4,
                        fontWeight: FontWeight.w700,
                        color: r.urgency == 'critical' ? UiColors.critical : Colors.white,
                      ),
                    ),
                ],
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (status != null) ...[
                  Notice(
                    status,
                    key: const Key('responseStatus'),
                    icon: quiet ? Icons.info_outline_rounded : Icons.check_circle_outline_rounded,
                    color: quiet ? c.mute : c.good,
                  ),
                  const SizedBox(height: 16),
                ] else if (!r.isOpen) ...[
                  Notice(t.requestClosed, icon: Icons.info_outline_rounded, color: c.mute),
                  const SizedBox(height: 16),
                ] else if (!r.canAccept) ...[
                  Notice(t.notEligibleYet, key: const Key('notEligible'), icon: Icons.hourglass_bottom_rounded, color: c.warn),
                  const SizedBox(height: 16),
                ],
                if (r.isOpen && r.myResponse == null && r.canAccept && r.coming >= r.unitsRemaining) ...[
                  Notice(t.enoughComing(r.coming), key: const Key('enoughComing'), icon: Icons.groups_rounded, color: c.warn),
                  const SizedBox(height: 16),
                ],
                Sheet(
                  children: [
                    Padding(
                      padding: const EdgeInsets.all(12),
                      child: Row(
                        children: [
                          Expanded(
                            flex: 3,
                            child: OutlinedButton.icon(
                              key: const Key('call'),
                              onPressed: h.phone.isEmpty ? null : () => launch(Uri(scheme: 'tel', path: h.phone)),
                              icon: const Icon(Icons.call_rounded, size: 20),
                              label: Text(t.callBloodBank),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            flex: 2,
                            child: OutlinedButton.icon(
                              key: const Key('map'),
                              onPressed: () => launch(
                                h.lat != null && h.lng != null
                                    ? Uri.parse('geo:${h.lat},${h.lng}?q=${h.lat},${h.lng}(${Uri.encodeComponent(h.name)})')
                                    : Uri.parse('geo:0,0?q=${Uri.encodeComponent('${h.name} ${h.city}')}'),
                              ),
                              icon: const Icon(Icons.map_rounded, size: 20),
                              label: Text(t.openMap),
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (h.address != null) Fact(t.address, h.address!),
                    Fact(t.distance, distanceLabel(t, r)),
                    if (r.department != null) Fact(t.departmentLabel, r.department!),
                    Fact(t.patientLabel, r.patientInitials),
                    Fact(
                      t.endsAt,
                      joinFacts('، ', [
                        dayLabel(context, ends),
                        MaterialLocalizations.of(context).formatTimeOfDay(TimeOfDay.fromDateTime(ends)),
                      ]),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Text(t.disclaimer, style: UiType.label.copyWith(color: c.mute)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  String? _statusMessage(AppLocalizations t, BloodRequestItem r) {
    if (r.released) {
      return switch (r.status) {
        'cancelled' => t.cancelledByHospital,
        'expired' => t.ranOutOfTime,
        _ => t.noLongerNeeded,
      };
    }    return switch (r.myResponse) {
      'accepted' => t.youAccepted,
      'arrived' => t.youArrived,
      'donated' => t.youDonated,
      'declined' => t.youDeclined,
      'no_show' => t.markedNoShow,
      _ => null,
    };
  }
}
