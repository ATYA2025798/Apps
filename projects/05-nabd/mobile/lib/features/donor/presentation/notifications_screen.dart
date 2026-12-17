import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../data/blood.dart';

/// In-app notifications (new matching requests, "no longer needed", donation confirmed).
class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final list = ref.watch(notificationsProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.notifications),
        actions: [
          IconButton(
            tooltip: t.markAllRead,
            icon: const Icon(Icons.done_all_rounded),
            onPressed: () async {
              await ref.read(donorRepositoryProvider).markAllRead();
              ref.invalidate(notificationsProvider);
              ref.invalidate(unreadPollerProvider);
            },
          ),
        ],
      ),
      body: switch (list) {
        AsyncData(:final value) when value.items.isEmpty => EmptyView(icon: Icons.notifications_none_rounded, message: t.noNotifications),
        AsyncData(:final value) => ListView.separated(
          itemCount: value.items.length,
          separatorBuilder: (_, _) => const Divider(height: 1),
          itemBuilder: (_, i) {
            final n = value.items[i];
            return ListTile(
              leading: Icon(
                n.kind == 'new_request' ? Icons.bloodtype_rounded : Icons.favorite_rounded,
                color: n.read ? null : Theme.of(context).colorScheme.primary,
              ),
              title: Text(isolateBloodTypes(n.title), style: TextStyle(fontWeight: n.read ? FontWeight.w400 : FontWeight.w700)),
              subtitle: Text(isolateBloodTypes(n.body)),
              onTap: n.requestId == null ? null : () => context.go('/requests/${n.requestId}'),
            );
          },
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(notificationsProvider)),
        _ => const LoadingList(),
      },
    );
  }
}
