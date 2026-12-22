import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/bag_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/blood.dart';
import '../data/models.dart';
import 'widgets.dart';

/// Spec §6 home: when I can give again (my bag fills up as the day comes closer), the "available" switch and
/// the nearest compatible requests.
class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final profile = ref.watch(profileProvider);
    final unread = ref.watch(unreadPollerProvider).value ?? 0;
    final p = profile.value?.profile;

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(profileProvider);
          ref.invalidate(nearbyProvider);
          await ref.read(profileProvider.future).catchError((_) => (profile: null, stale: true) as dynamic);
        },
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            Stage(
              title: t.appName,
              note: p?.name,
              sceneHeight: 236,
              scene: p == null ? null : _MyBag(profile: p),
              actions: [
                IconButton(
                  key: const Key('bell'),
                  tooltip: t.notifications,
                  onPressed: () => context.push('/notifications'),
                  icon: Badge(isLabelVisible: unread > 0, label: Text('$unread'), child: const Icon(Icons.notifications_rounded)),
                ),
              ],
            ),
            ...switch (profile) {
              AsyncData(:final value) => [
                if (value.stale) const StaleNote(),
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      _Giving(profile: value.profile),
                      const SizedBox(height: 16),
                      const _Nearby(),
                      const SizedBox(height: 16),
                      Text(t.disclaimer, style: UiType.label.copyWith(color: context.ui.mute)),
                    ],
                  ),
                ),
              ],
              AsyncError(:final error) => [ErrorView(error: error, onRetry: () => ref.invalidate(profileProvider))],
              _ => const [SizedBox(height: 420, child: LoadingList())],
            },
          ],
        ),
      ),
    );
  }
}

class _MyBag extends StatelessWidget {
  const _MyBag({required this.profile});

  final DonorProfile profile;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final e = profile.eligibility;
    final next = e.nextEligibleAt;
    const quiet = TextStyle(fontSize: 14, height: 1.55, color: UiColors.nightText);
    return Stack(
      key: const Key('eligibilityCard'),
      children: [
        Positioned.fill(
          child: BagScene([
            (label: profile.bloodType, level: waitingProgress(daysLeft: e.daysLeft, total: e.waitingDaysTotal)),
          ], aside: true),
        ),
        Positioned.fill(
          child: FractionallySizedBox(
            widthFactor: .56,
            alignment: AlignmentDirectional.centerStart,
            child: Padding(
              padding: const EdgeInsetsDirectional.only(start: 16, top: 44),
              child: Align(
                alignment: AlignmentDirectional.centerStart,
                child: FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: AlignmentDirectional.centerStart,
                  child: SizedBox(
                    width: 200,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        if (!e.eligible) Text(t.untilNext, style: quiet),
                        Text(
                          e.eligible ? t.eligibleNow : t.daysLeft(e.daysLeft),
                          key: Key(e.eligible ? 'eligibilityText' : 'daysLeft'),
                          style: TextStyle(fontSize: e.eligible ? 26 : 34, height: 1.35, fontWeight: FontWeight.w700, color: Colors.white),
                        ),
                        if (!e.eligible && next != null) Text(t.nextEligible(dayLabel(context, next)), style: quiet),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

/// Whether I receive requests at all, and who my blood can reach.
class _Giving extends ConsumerStatefulWidget {
  const _Giving({required this.profile});

  final DonorProfile profile;

  @override
  ConsumerState<_Giving> createState() => _GivingState();
}

class _GivingState extends ConsumerState<_Giving> {
  bool? _value;
  bool _busy = false;

  Future<void> _toggle(bool v) async {
    final t = AppLocalizations.of(context);
    setState(() {
      _value = v;
      _busy = true;
    });
    try {
      await ref.read(donorRepositoryProvider).setAvailable(v);
      ref.invalidate(nearbyProvider);
    } catch (e) {
      if (!mounted) return;
      setState(() => _value = !v);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return Sheet(
      children: [
        SwitchListTile(
          key: const Key('availableSwitch'),
          contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          value: _value ?? widget.profile.available,
          onChanged: _busy ? null : _toggle,
          title: Text(t.available, style: UiType.row.copyWith(color: c.ink)),
          subtitle: Text(t.availableHint, style: UiType.label.copyWith(color: c.mute)),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Text(
            t.youCanGiveTo(redCellRecipients(widget.profile.bloodType).map(ltrIsolate).join('، ')),
            style: TextStyle(fontSize: 15, height: 1.6, color: c.text),
          ),
        ),
      ],
    );
  }
}

class _Nearby extends ConsumerWidget {
  const _Nearby();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    Widget words(String s) => Padding(
      padding: const EdgeInsets.all(16),
      child: Text(s, style: TextStyle(fontSize: 15, height: 1.6, color: context.ui.text)),
    );
    return Sheet(
      title: t.nearbyTitle,
      trailing: TextButton(onPressed: () => context.go('/requests'), child: Text(t.seeAll)),
      children: switch (ref.watch(nearbyProvider)) {
        AsyncData(:final value) when value.items.isEmpty => [words(t.noRequests)],
        AsyncData(:final value) => [for (final r in value.items.take(3)) RequestRow(item: r, onTap: () => context.go('/requests/${r.id}'))],
        AsyncError(:final error) => [words(errorMessage(t, error))],
        _ => const [
          Padding(
            padding: EdgeInsets.all(20),
            child: Center(child: CircularProgressIndicator()),
          ),
        ],
      },
    );
  }
}
