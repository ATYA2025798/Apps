import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/patient_models.dart';

final alertsProvider = FutureProvider.autoDispose<List<AlertItem>>((ref) => ref.read(patientRepositoryProvider).alerts());

/// The patient's own "notify me" alerts.
class AlertsScreen extends ConsumerWidget {
  const AlertsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    if (ref.watch(currentUserProvider) == null) return _LoginPrompt(title: t.tabAlerts);
    return Scaffold(
      appBar: AppBar(title: Text(t.tabAlerts)),
      body: switch (ref.watch(alertsProvider)) {
        AsyncValue(:final value?) when value.isEmpty => EmptyView(icon: Icons.notifications_none_rounded, message: t.noAlerts),
        AsyncValue(:final value?) => RefreshIndicator(
          onRefresh: () => ref.refresh(alertsProvider.future),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Sheet(
                children: [
                  for (final a in value)
                    SheetRow(
                      title: dose(a.target),
                      below: StateWord(
                        a.active
                            ? (a.radiusKm != null ? t.withinKm(a.radiusKm!) : (a.district ?? t.anywhere))
                            : t.foundAt(a.pharmacy ?? '-'),
                        a.active ? context.ui.edge : context.ui.good,
                      ),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (!a.active && a.pharmacyPhone != null)
                            IconButton(
                              tooltip: t.call,
                              onPressed: () => launchUrl(Uri(scheme: 'tel', path: a.pharmacyPhone)),
                              icon: Icon(Icons.call_rounded, color: context.ui.link),
                            ),
                          IconButton(
                            key: Key('deleteAlert-${a.id}'),
                            tooltip: t.delete,
                            onPressed: () async {
                              try {
                                await ref.read(patientRepositoryProvider).deleteAlert(a.id);
                                ref.invalidate(alertsProvider);
                              } catch (e) {
                                if (context.mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
                                }
                              }
                            },
                            icon: const Icon(Icons.delete_outline_rounded),
                          ),
                        ],
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
        AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(alertsProvider)),
        _ => const LoadingList(),
      },
    );
  }
}

class _LoginPrompt extends ConsumerWidget {
  const _LoginPrompt({required this.title});

  final String title;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: EmptyView(
        icon: Icons.lock_person_rounded,
        message: t.loginForAlerts,
        action: FilledButton(
          key: const Key('promptLogin'),
          onPressed: () => ref.read(authProvider.notifier).leaveGuest(),
          child: Text(t.login),
        ),
      ),
    );
  }
}

/// Exposed for the inbox screen.
class LoginPrompt extends _LoginPrompt {
  const LoginPrompt({required super.title});
}
