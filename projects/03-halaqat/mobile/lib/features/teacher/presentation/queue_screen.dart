import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../../student/presentation/student_screen.dart' show attendanceLabel;
import 'teacher_providers.dart';

final _queueProvider = StreamProvider.autoDispose<List<OutboxData>>((ref) => ref.read(dbProvider).watchQueue());

/// What is still on the device: pending items and items the server refused (with the reason).
class QueueScreen extends ConsumerWidget {
  const QueueScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final items = ref.watch(_queueProvider).value;
    return Scaffold(
      appBar: AppBar(title: Text(t.queue), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: items == null
                ? const LoadingList()
                : items.isEmpty
                ? EmptyView(icon: Icons.cloud_done_rounded, message: t.queueEmpty)
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Sheet(children: [for (final o in items) _item(context, ref, t, o)]),
                    ],
                  ),
          ),
        ],
      ),
    );
  }

  Widget _item(BuildContext context, WidgetRef ref, AppLocalizations t, OutboxData o) {
    final p = jsonDecode(o.payload) as Map<String, dynamic>;
    final error = o.status == 'error';
    final meta = ref.watch(quranMetaProvider).value;
    final name = ref.watch(circleProvider).value?.allStudents.where((s) => s.id == o.studentId).firstOrNull?.name;
    final what = o.kind == 'attendance' ? t.queueAttendance(attendanceLabel(t, p['status'] as String), o.date) : t.queueRecitation(o.date);
    return SheetRow(
      leading: Icon(
        o.kind == 'attendance' ? Icons.event_available_rounded : Icons.mic_rounded,
        color: error ? context.ui.bad : context.ui.mute,
      ),
      title: name ?? what,
      facts: joinFacts('، ', [
        if (name != null) what,
        if (o.kind == 'recitation') meta?.rangeLabel(p, Localizations.localeOf(context).languageCode),
        error ? (o.lastError ?? t.statusRejected) : (o.attempts > 0 ? t.attempts(o.attempts) : t.statusPending),
      ]),
      trailing: error
          ? Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                IconButton(
                  tooltip: t.retry,
                  onPressed: () async {
                    await ref.read(dbProvider).retry(o.clientUuid);
                    await ref.read(syncNowProvider)();
                  },
                  icon: const Icon(Icons.refresh_rounded),
                ),
                IconButton(
                  tooltip: t.discard,
                  onPressed: () => ref.read(dbProvider).discard(o.clientUuid),
                  icon: const Icon(Icons.delete_outline_rounded),
                ),
              ],
            )
          : null,
    );
  }
}
