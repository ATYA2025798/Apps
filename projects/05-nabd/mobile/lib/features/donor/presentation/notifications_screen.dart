import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/blood.dart';
import 'widgets.dart';

/// In-app notifications (new matching requests, "no longer needed", donation confirmed).
class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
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
      body: switch (ref.watch(notificationsProvider)) {
        AsyncData(:final value) when value.items.isEmpty => EmptyView(icon: Icons.notifications_none_rounded, message: t.noNotifications),
        AsyncData(:final value) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Sheet(
              children: [
                for (final n in value.items)
                  InkWell(
                    onTap: n.requestId == null ? null : () => context.go('/requests/${n.requestId}'),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  isolateBloodTypes(n.title),
                                  style: UiType.row.copyWith(color: c.ink, fontWeight: n.read ? FontWeight.w400 : FontWeight.w700),
                                ),
                                Text(isolateBloodTypes(n.body), style: TextStyle(fontSize: 14, height: 1.55, color: c.text)),
                                if (n.createdAt != null)
                                  Text(dateLabel(context, n.createdAt!.toLocal()), style: UiType.label.copyWith(color: c.mute)),
                              ],
                            ),
                          ),
                          if (!n.read)
                            Padding(
                              padding: const EdgeInsetsDirectional.only(start: 12, top: 9),
                              child: SizedBox.square(
                                dimension: 8,
                                child: DecoratedBox(
                                  decoration: BoxDecoration(color: c.action, shape: BoxShape.circle),
                                ),
                              ),
                            ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ],
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(notificationsProvider)),
        _ => const LoadingList(),
      },
    );
  }
}
