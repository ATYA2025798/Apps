import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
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
    final req = ref.watch(requestProvider(widget.id));
    return Scaffold(
      appBar: AppBar(title: Text(t.requests)),
      body: switch (req) {
        AsyncData(:final value) => _body(context, t, value),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(requestProvider(widget.id))),
        _ => const LoadingList(count: 2),
      },
    );
  }

  Widget _body(BuildContext context, AppLocalizations t, BloodRequestItem r) {
    final theme = Theme.of(context);
    final launch = ref.read(launcherProvider);
    final h = r.hospital;
    final status = _statusMessage(t, r);
    final pending = r.myResponse == 'accepted' || r.myResponse == 'arrived';

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              children: [
                BloodTypeBadge(r.bloodType, size: 80),
                const SizedBox(height: 12),
                Text(componentLabel(t, r.component), style: theme.textTheme.titleMedium),
                const SizedBox(height: 8),
                UrgencyChip(r.urgency),
                const SizedBox(height: 12),
                Text(t.unitsLeft(r.unitsRemaining), key: const Key('unitsLeft'), style: theme.textTheme.headlineSmall),
                const SizedBox(height: 4),
                Text(t.patient(r.patientInitials), style: theme.textTheme.bodyMedium),
                if (r.department != null) Text(t.department(r.department!), style: theme.textTheme.bodyMedium),
                Text(
                  t.expiresIn(MaterialLocalizations.of(context).formatShortDate(r.expiresAt.toLocal())),
                  style: theme.textTheme.bodySmall?.copyWith(color: theme.colorScheme.onSurfaceVariant),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),
        Card(
          child: ListTile(
            leading: const Icon(Icons.local_hospital_rounded),
            title: Text(h.name),
            subtitle: Text([h.city, ?h.address, if (r.distanceKm != null) t.distanceKm(r.distanceKm!.toStringAsFixed(1))].join(' · ')),
          ),
        ),
        const SizedBox(height: 12),
        if (status != null)
          Container(
            key: const Key('responseStatus'),
            padding: const EdgeInsets.all(12),
            margin: const EdgeInsets.only(bottom: 12),
            decoration: BoxDecoration(
              color: theme.colorScheme.secondary.withValues(alpha: .12),
              borderRadius: BorderRadius.circular(AppTokens.radiusMD),
            ),
            child: Text(status, textAlign: TextAlign.center),
          ),
        Row(
          children: [
            Expanded(
              child: OutlinedButton.icon(
                key: const Key('call'),
                onPressed: h.phone.isEmpty ? null : () => launch(Uri(scheme: 'tel', path: h.phone)),
                icon: const Icon(Icons.call_rounded),
                label: Text(t.callBloodBank),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: OutlinedButton.icon(
                key: const Key('map'),
                onPressed: () => launch(
                  h.lat != null && h.lng != null
                      ? Uri.parse('geo:${h.lat},${h.lng}?q=${h.lat},${h.lng}(${Uri.encodeComponent(h.name)})')
                      : Uri.parse('geo:0,0?q=${Uri.encodeComponent('${h.name} ${h.city}')}'),
                ),
                icon: const Icon(Icons.map_rounded),
                label: Text(t.openMap),
              ),
            ),
          ],
        ),
        const SizedBox(height: 16),
        if (r.isOpen && r.myResponse != 'donated' && r.myResponse != 'no_show') ...[
          if (!pending)
            FilledButton.icon(
              key: const Key('accept'),
              onPressed: _busy || !r.canAccept ? null : () => _respond('accept'),
              icon: const Icon(Icons.favorite_rounded),
              label: Text(t.accept),
            ),
          if (!r.canAccept && !pending)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(
                t.notEligibleYet,
                key: const Key('notEligible'),
                textAlign: TextAlign.center,
                style: TextStyle(color: theme.colorScheme.onSurfaceVariant),
              ),
            ),
          if (r.myResponse != 'declined' && r.myResponse != 'arrived') ...[
            const SizedBox(height: 10),
            TextButton(key: const Key('decline'), onPressed: _busy ? null : () => _respond('decline'), child: Text(t.decline)),
          ],
        ] else if (!r.isOpen && status == null)
          Text(t.requestClosed, textAlign: TextAlign.center),
        const SizedBox(height: 16),
        Text(
          t.disclaimer,
          textAlign: TextAlign.center,
          style: theme.textTheme.bodySmall?.copyWith(color: theme.colorScheme.onSurfaceVariant),
        ),
      ],
    );
  }

  String? _statusMessage(AppLocalizations t, BloodRequestItem r) {
    if (r.released) return t.noLongerNeeded;
    return switch (r.myResponse) {
      'accepted' => t.youAccepted,
      'arrived' => t.youArrived,
      'donated' => t.youDonated,
      'declined' => t.youDeclined,
      _ => null,
    };
  }
}
