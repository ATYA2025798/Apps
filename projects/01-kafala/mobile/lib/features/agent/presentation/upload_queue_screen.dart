import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/agent_providers.dart';

/// Per-video progress (compress → tus upload → attach) with manual retry.
class UploadQueueScreen extends ConsumerWidget {
  const UploadQueueScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final uploads = ref.watch(uploadsProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.uploadQueue), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: uploads.when(
              loading: () => const LoadingList(),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(uploadsProvider)),
              data: (items) => items.isEmpty
                  ? EmptyView(icon: Icons.cloud_done_rounded, message: t.uploadsEmpty)
                  : ListView.separated(
                      padding: const EdgeInsets.all(16),
                      itemCount: items.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 12),
                      itemBuilder: (_, i) {
                        final (u, d) = items[i];
                        final pct = u.length > 0 ? (u.offset * 100 ~/ u.length) : 0;
                        final (label, color, icon) = switch (u.state) {
                          'compressing' => (t.statusCompressing, AppTokens.info, Icons.compress_rounded),
                          'uploading' => (t.statusUploading(pct), AppTokens.primary, Icons.cloud_upload_rounded),
                          'uploaded' || 'attached' => (t.statusDone, AppTokens.success, Icons.cloud_done_rounded),
                          'failed' => (t.statusFailed(u.lastError ?? ''), AppTokens.danger, Icons.error_outline_rounded),
                          _ => (t.statusQueued, AppTokens.muted, Icons.schedule_rounded),
                        };
                        return Card(
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Icon(icon, color: color),
                                    const SizedBox(width: 8),
                                    Expanded(child: Text(d?.orphanName ?? u.deliveryUuid, style: Theme.of(context).textTheme.titleMedium)),
                                    if (u.state == 'failed' || (u.lastError != null && u.state == 'uploading'))
                                      IconButton(
                                        tooltip: t.retry,
                                        icon: const Icon(Icons.refresh_rounded),
                                        onPressed: () async {
                                          await ref.read(agentRepositoryProvider).retryUpload(u.deliveryUuid);
                                          await ref.read(syncServiceProvider).run();
                                        },
                                      ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                LinearProgressIndicator(
                                  value: u.state == 'attached' ? 1 : (u.length > 0 ? u.offset / u.length : null),
                                  minHeight: 6,
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                const SizedBox(height: 6),
                                Text(label, style: TextStyle(color: color)),
                                if (d?.status == 'rejected' && d?.rejectionReason != null)
                                  Text(t.rejectedReason(d!.rejectionReason!), style: const TextStyle(color: AppTokens.danger)),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
            ),
          ),
        ],
      ),
    );
  }
}
