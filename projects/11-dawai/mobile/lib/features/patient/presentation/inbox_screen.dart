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
import 'alerts_screen.dart';

final inboxProvider = FutureProvider.autoDispose<(List<InboxItem>, int)>((ref) => ref.read(patientRepositoryProvider).notifications());

/// Notifications ("your medicine is available now"). Loaded on open, on pull-to-refresh and when a push arrives.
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
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Sheet(
                children: [
                  for (final n in value.$1)
                    ColoredBox(
                      color: n.read ? context.ui.card : context.ui.select,
                      child: SheetRow(
                        title: dose(n.title),
                        facts: dose(n.body),
                        trailing: n.phone == null
                            ? null
                            : IconButton(
                                tooltip: t.call,
                                onPressed: () => launchUrl(Uri(scheme: 'tel', path: n.phone)),
                                icon: Icon(Icons.call_rounded, color: context.ui.link),
                              ),
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
        AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(inboxProvider)),
        _ => const LoadingList(),
      },
    );
  }
}
