import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/patient_models.dart';
import 'alerts_screen.dart';

final inboxProvider = FutureProvider.autoDispose<(List<InboxItem>, int)>((ref) => ref.read(patientRepositoryProvider).notifications());

/// Notifications ("your medicine is available now"). Polled on open / pull-to-refresh (push needs Firebase).
class InboxScreen extends ConsumerWidget {
  const InboxScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    if (ref.watch(currentUserProvider) == null) return LoginPrompt(title: t.tabInbox);
    final data = ref.watch(inboxProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.tabInbox),
        actions: [
          IconButton(
            tooltip: t.markAllRead,
            onPressed: () async {
              await ref.read(patientRepositoryProvider).markAllRead();
              ref.invalidate(inboxProvider);
            },
            icon: const Icon(Icons.done_all_rounded),
          ),
        ],
      ),
      body: switch (data) {
        AsyncValue(:final value?) when value.$1.isEmpty => EmptyView(icon: Icons.inbox_rounded, message: t.noNotifications),
        AsyncValue(:final value?) => RefreshIndicator(
          onRefresh: () => ref.refresh(inboxProvider.future),
          child: ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: value.$1.length,
            separatorBuilder: (_, _) => const SizedBox(height: 8),
            itemBuilder: (context, i) {
              final n = value.$1[i];
              return Card(
                color: n.read ? null : AppTokens.primary50,
                child: ListTile(
                  leading: Icon(n.kind == 'medicine_available' ? Icons.medication_rounded : Icons.notifications_rounded, color: AppTokens.primary),
                  title: Text(n.title, style: TextStyle(fontWeight: n.read ? FontWeight.w400 : FontWeight.w700)),
                  subtitle: Text(n.body),
                  trailing: n.phone == null ? null : IconButton(tooltip: t.call, onPressed: () => launchUrl(Uri(scheme: 'tel', path: n.phone)), icon: const Icon(Icons.call_rounded)),
                ),
              );
            },
          ),
        ),
        AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(inboxProvider)),
        _ => const LoadingList(),
      },
    );
  }
}
