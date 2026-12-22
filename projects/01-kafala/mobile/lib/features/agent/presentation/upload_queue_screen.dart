import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
                  : ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        Sheet(children: [for (final (u, d) in items) _UploadRow(u, d)]),
                      ],
                    ),
            ),
          ),
        ],
      ),
    );
  }
}

class _UploadRow extends ConsumerWidget {
  const _UploadRow(this.u, this.d);

  final Upload u;
  final LocalDelivery? d;

  /// What the server answered in plain words; a technical error says nothing to the agent.
  String _reason(AppLocalizations t) {
    final e = u.lastError ?? '';
    return e.isEmpty || e.contains('Exception') || e.contains('Error') ? t.uploadProblem : e;
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final done = u.state == 'uploaded' || u.state == 'attached';
    final part = u.length > 0 ? u.offset / u.length : 0.0;
    final (label, color) = switch (u.state) {
      'compressing' => (t.statusCompressing, c.link),
      'uploading' => (t.statusUploading((part * 100).floor()), c.link),
      'uploaded' || 'attached' => (t.statusDone, c.good),
      'failed' => (t.statusFailed(_reason(t)), c.bad),
      _ => (t.statusQueued, c.mute),
    };
    return SheetRow(
      title: d?.orphanName ?? u.deliveryUuid,
      below: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          StateWord(label, color),
          if (!done && u.state != 'failed') ...[
            const SizedBox(height: 8),
            LinearProgressIndicator(
              value: u.state == 'compressing' ? null : part,
              minHeight: 4,
              color: c.action,
              backgroundColor: c.lineSoft,
            ),
          ],
          if (d?.status == 'rejected' && d?.rejectionReason != null)
            Text(t.rejectedReason(d!.rejectionReason!), style: TextStyle(fontSize: 14, color: c.bad)),
        ],
      ),
      trailing: u.state == 'failed' || (u.lastError != null && u.state == 'uploading')
          ? IconButton(
              tooltip: t.retry,
              color: c.link,
              icon: const Icon(Icons.refresh_rounded),
              onPressed: () async {
                await ref.read(agentRepositoryProvider).retryUpload(u.deliveryUuid);
                await ref.read(syncServiceProvider).run();
              },
            )
          : null,
    );
  }
}
