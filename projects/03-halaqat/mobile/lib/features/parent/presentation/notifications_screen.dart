import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/cached_api.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';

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
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Sheet(
                  children: [
                    for (final n in rows)
                      SheetRow(
                        leading: (n['data'] as Json)['kind'] == 'absence_corrected'
                            ? Icon(Icons.event_available_rounded, color: n['read_at'] != null ? context.ui.mute : context.ui.good)
                            : Icon(Icons.event_busy_rounded, color: n['read_at'] != null ? context.ui.mute : context.ui.bad),
                        title: (n['data'] as Json)['title'] as String? ?? '',
                        facts: (n['data'] as Json)['body'] as String?,
                        // A dot on the far edge: not read yet. Tapping the row marks it as read.
                        trailing: n['read_at'] != null ? null : Icon(Icons.circle, size: 10, color: context.ui.action),
                        onTap: n['read_at'] != null
                            ? null
                            : () async {
                                await ref.read(parentRepositoryProvider).markRead(n['id'] as String);
                                ref.invalidate(notificationsProvider);
                              },
                      ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}
