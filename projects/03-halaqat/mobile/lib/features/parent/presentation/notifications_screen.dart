import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/cached_api.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';

final notificationsProvider = FutureProvider.autoDispose<CachedResult>(retry: noAutoRetry, (ref) {
  ref.watch(dataVersionProvider);
  return ref.read(parentRepositoryProvider).notifications();
});

/// In-app notifications (absence alerts). Tapping marks one as read.
class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final unread = ref.watch(notificationsProvider).value?.data['unread'] as int? ?? 0;
    return Scaffold(
      appBar: AppBar(
        title: Text(t.notifications),
        actions: [
          if (unread > 0)
            IconButton(
              tooltip: t.markAllRead,
              onPressed: () async {
                await ref.read(parentRepositoryProvider).markAllRead();
                ref.invalidate(notificationsProvider);
              },
              icon: const Icon(Icons.done_all_rounded),
            ),
        ],
      ),
      body: CachedView(
        value: ref.watch(notificationsProvider),
        onRetry: () => ref.invalidate(notificationsProvider),
        builder: (d) {
          final rows = (d['data'] as List).cast<Json>();
          if (rows.isEmpty) return EmptyView(icon: Icons.notifications_none_rounded, message: t.noNotifications);
          return RefreshIndicator(
            onRefresh: () => ref.refresh(notificationsProvider.future),
            child: ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: rows.length,
              itemBuilder: (_, i) {
                final n = rows[i];
                final data = n['data'] as Json;
                final read = n['read_at'] != null;
                return Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    leading: Icon(Icons.event_busy_rounded, color: read ? AppTokens.muted : AppTokens.danger),
                    title: Text(data['title'] as String? ?? '', style: TextStyle(fontWeight: read ? FontWeight.w400 : FontWeight.w700)),
                    subtitle: Text(data['body'] as String? ?? ''),
                    onTap: read
                        ? null
                        : () async {
                            await ref.read(parentRepositoryProvider).markRead(n['id'] as String);
                            ref.invalidate(notificationsProvider);
                          },
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}
