import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';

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
    final c = context.ui;
    return Scaffold(
      appBar: AppBar(title: Text(t.sync)),
      bottomNavigationBar: ActionDock(
        children: [FilledButton(key: const Key('syncNowButton'), onPressed: () => ref.read(syncNowProvider)(), child: Text(t.syncNow))],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Sheet(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
                child: Text(t.syncResult(status.name), style: UiType.row.copyWith(color: c.ink)),
              ),
              Fact(t.pendingItems, '$pending'),
              if (last != null) Fact(t.lastSync, _fmt(last), ltr: true),
            ],
          ),
          const SizedBox(height: 16),
          Sheet(
            title: t.syncProblems,
            children: [
              if (problems.isEmpty)
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Text(t.noSyncProblems, style: TextStyle(color: c.mute)),
                ),
              for (final o in problems)
                SheetRow(
                  leading: Icon(
                    o.status == 'rejected' ? Icons.block_rounded : (o.needsReview ? Icons.shield_outlined : Icons.schedule_rounded),
                    size: 22,
                    color: o.status == 'rejected' || o.needsReview ? c.bad : c.mute,
                  ),
                  title: joinFacts('، ', [_kind(t, o.kind), ltr(_fmt(o.createdAt))]),
                  facts: o.needsReview && o.status == 'done' ? t.needsReviewNote : o.lastError,
                ),
            ],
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
