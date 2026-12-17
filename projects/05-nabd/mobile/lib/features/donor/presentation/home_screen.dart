import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import '../data/blood.dart';
import '../data/models.dart';
import 'widgets.dart';

/// Spec §6 home: my eligibility (countdown circle) + the "available" switch + nearby compatible requests.
class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final profile = ref.watch(profileProvider);
    final unread = ref.watch(unreadPollerProvider).value ?? 0;

    return Scaffold(
      appBar: AppBar(
        title: Text(t.appName),
        actions: [
          IconButton(
            key: const Key('bell'),
            tooltip: t.notifications,
            onPressed: () => context.push('/notifications'),
            icon: Badge(isLabelVisible: unread > 0, label: Text('$unread'), child: const Icon(Icons.notifications_rounded)),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(profileProvider);
          ref.invalidate(nearbyProvider);
          await ref.read(profileProvider.future).catchError((_) => (profile: null, stale: true) as dynamic);
        },
        child: switch (profile) {
          AsyncData(:final value) => ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (value.stale) const StaleNote(),
              _EligibilityCard(profile: value.profile),
              const SizedBox(height: 12),
              _AvailabilityCard(profile: value.profile),
              const SizedBox(height: 20),
              _NearbyPreview(),
            ],
          ),
          AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(profileProvider)),
          _ => const LoadingList(),
        },
      ),
    );
  }
}

class _EligibilityCard extends StatelessWidget {
  const _EligibilityCard({required this.profile});

  final DonorProfile profile;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final e = profile.eligibility;
    final progress = waitingProgress(daysLeft: e.daysLeft, total: e.waitingDaysTotal);
    final theme = Theme.of(context);
    final next = e.nextEligibleAt;
    return Card(
      key: const Key('eligibilityCard'),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          children: [
            Semantics(
              label: e.eligible ? t.eligibleNow : t.daysLeft(e.daysLeft),
              child: SizedBox.square(
                dimension: 176,
                child: Stack(
                  alignment: Alignment.center,
                  children: [
                    SizedBox.expand(
                      child: CircularProgressIndicator(
                        value: progress,
                        strokeWidth: 12,
                        strokeCap: StrokeCap.round,
                        color: e.eligible ? AppTokens.success : AppTokens.accent,
                        backgroundColor: theme.colorScheme.onSurface.withValues(alpha: .08),
                      ),
                    ),
                    Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        BloodTypeBadge(profile.bloodType, size: 52),
                        const SizedBox(height: 8),
                        if (e.eligible)
                          Icon(Icons.check_circle_rounded, color: AppTokens.success, size: 32, semanticLabel: t.eligibleNow)
                        else
                          Text(
                            '${e.daysLeft}',
                            key: const Key('daysLeft'),
                            style: theme.textTheme.displaySmall?.copyWith(color: theme.colorScheme.primary),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),
            Text(
              e.eligible ? t.eligibleNow : t.daysLeft(e.daysLeft),
              key: const Key('eligibilityText'),
              style: theme.textTheme.titleMedium,
              textAlign: TextAlign.center,
            ),
            if (!e.eligible && next != null)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(t.nextEligible(MaterialLocalizations.of(context).formatMediumDate(next)), textAlign: TextAlign.center),
              ),
            const SizedBox(height: 8),
            Text(
              t.youCanGiveTo(redCellRecipients(profile.bloodType).map(ltrIsolate).join('  ')), // LTR isolates keep "O+" readable in RTL
              textAlign: TextAlign.center,
              style: theme.textTheme.bodySmall,
            ),
            const SizedBox(height: 4),
            Text(
              t.disclaimer,
              textAlign: TextAlign.center,
              style: theme.textTheme.bodySmall?.copyWith(color: theme.colorScheme.onSurfaceVariant),
            ),
          ],
        ),
      ),
    );
  }
}

class _AvailabilityCard extends ConsumerStatefulWidget {
  const _AvailabilityCard({required this.profile});

  final DonorProfile profile;

  @override
  ConsumerState<_AvailabilityCard> createState() => _AvailabilityCardState();
}

class _AvailabilityCardState extends ConsumerState<_AvailabilityCard> {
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
    return Card(
      child: SwitchListTile(
        key: const Key('availableSwitch'),
        value: _value ?? widget.profile.available,
        onChanged: _busy ? null : _toggle,
        title: Text(t.available, style: Theme.of(context).textTheme.titleMedium),
        subtitle: Text(t.availableHint),
        secondary: const Icon(Icons.volunteer_activism_rounded),
      ),
    );
  }
}

class _NearbyPreview extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final nearby = ref.watch(nearbyProvider);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            Expanded(child: Text(t.nearbyTitle, style: Theme.of(context).textTheme.titleMedium)),
            TextButton(onPressed: () => context.go('/requests'), child: Text(t.seeAll)),
          ],
        ),
        switch (nearby) {
          AsyncData(:final value) when value.items.isEmpty => Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Text(t.noRequests, textAlign: TextAlign.center),
          ),
          AsyncData(:final value) => Column(
            children: [
              for (final r in value.items.take(3))
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: RequestCard(item: r, onTap: () => context.go('/requests/${r.id}')),
                ),
            ],
          ),
          AsyncError(:final error) => Text(errorMessage(t, error), textAlign: TextAlign.center),
          _ => const Padding(
            padding: EdgeInsets.all(16),
            child: Center(child: CircularProgressIndicator()),
          ),
        },
      ],
    );
  }
}
