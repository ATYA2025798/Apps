import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/state_views.dart';

final _problems = StreamProvider.autoDispose<List<OutboxData>>((ref) => ref.watch(dbProvider).watchProblems());

/// What is waiting to be sent, what the server refused (with its reason) and sales flagged for the owner's review.
class SyncScreen extends ConsumerWidget {
  const SyncScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final pending = ref.watch(pendingCountProvider).value ?? 0;
    final last = ref.watch(prefsProvider).lastSyncAt;
    final status = ref.watch(syncStatusProvider);
    final problems = ref.watch(_problems).value ?? const [];
    return Scaffold(
      appBar: AppBar(title: Text(t.sync)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: const Icon(Icons.cloud_upload_rounded),
                  title: Text(t.pendingItems),
                  trailing: Text('$pending', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
                ),
                ListTile(
                  leading: const Icon(Icons.schedule_rounded),
                  title: Text(t.lastSync),
                  trailing: Text(last == null ? '—' : _fmt(last), textDirection: TextDirection.ltr),
                ),
                ListTile(leading: const Icon(Icons.info_outline_rounded), title: Text(t.syncResult(status.name))),
              ],
            ),
          ),
          const SizedBox(height: 12),
          FilledButton.icon(
            key: const Key('syncNowButton'),
            onPressed: () => ref.read(syncNowProvider)(),
            icon: const Icon(Icons.sync_rounded),
            label: Text(t.syncNow),
          ),
          const SizedBox(height: 16),
          Text(t.syncProblems, style: Theme.of(context).textTheme.titleMedium),
          if (problems.isEmpty) EmptyView(icon: Icons.check_circle_rounded, message: t.noSyncProblems),
          for (final o in problems)
            ListTile(
              leading: Icon(
                o.status == 'rejected' ? Icons.block_rounded : (o.needsReview ? Icons.shield_rounded : Icons.hourglass_bottom_rounded),
                color: o.status == 'rejected' || o.needsReview ? Theme.of(context).colorScheme.error : null,
              ),
              title: Text('${_kind(t, o.kind)} · ${_fmt(o.createdAt)}'),
              subtitle: Text(o.needsReview && o.status == 'done' ? t.needsReviewNote : (o.lastError ?? '')),
            ),
        ],
      ),
    );
  }

  static String _kind(AppLocalizations t, String k) => switch (k) {
    'sale' => t.kindSale,
    'payment' => t.kindPayment,
    _ => t.kindCustomer,
  };

  static String _fmt(DateTime d) {
    final l = d.toLocal();
    String two(int n) => n.toString().padLeft(2, '0');
    return '${l.month}/${l.day} ${two(l.hour)}:${two(l.minute)}';
  }
}
