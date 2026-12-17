import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/access_rules.dart';
import 'reception_providers.dart';

/// Reception home: today's counter (this device), chosen section, big "scan" button, manual search, recent scans.
class ReceptionHomeScreen extends ConsumerWidget {
  const ReceptionHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    ref.watch(autoSyncProvider);
    final t = AppLocalizations.of(context);
    final scans = ref.watch(todayScansProvider).value ?? const [];
    final sections = ref.watch(sectionsProvider).value ?? const [];
    final sectionId = ref.watch(sectionProvider);
    final section = sections.where((s) => s.id == sectionId).firstOrNull;
    final membersCount = ref.watch(membersCountProvider).value ?? 0;
    final visits = scans.where((c) => c.localResult == 'allowed').map((c) => c.memberId).toSet().length;
    final denied = scans.where((c) => c.localResult == 'denied').length;

    return Scaffold(
      appBar: AppBar(title: Text(t.door), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () async {
                await ref.read(syncNowProvider)();
                ref.invalidate(sectionsProvider);
              },
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  ListTile(
                    key: const Key('sectionTile'),
                    tileColor: Theme.of(context).cardTheme.color,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppTokens.radiusLG)),
                    leading: const Icon(Icons.meeting_room_rounded, color: AppTokens.primary),
                    title: Text(section?.name ?? t.chooseSection),
                    subtitle: Text(t.membersOnDevice(membersCount)),
                    trailing: const Icon(Icons.chevron_left_rounded),
                    onTap: () => context.push('/reception/sections'),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Expanded(
                        child: _Counter(
                          key: const Key('todayVisits'),
                          label: t.todayVisits,
                          value: visits,
                          color: AppTokens.checkinAllowed,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _Counter(label: t.todayDenied, value: denied, color: AppTokens.checkinDenied),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  FilledButton.icon(
                    key: const Key('scanButton'),
                    style: FilledButton.styleFrom(
                      minimumSize: const Size.fromHeight(72),
                      textStyle: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700),
                    ),
                    onPressed: section == null ? null : () => context.push('/reception/scan'),
                    icon: const Icon(Icons.qr_code_scanner_rounded, size: 32),
                    label: Text(t.scan),
                  ),
                  const SizedBox(height: 12),
                  OutlinedButton.icon(
                    onPressed: section == null ? null : () => context.push('/reception/search'),
                    icon: const Icon(Icons.search_rounded),
                    label: Text(t.manualSearch),
                  ),
                  const SizedBox(height: 20),
                  if (scans.isNotEmpty) Text(t.recentScans, style: Theme.of(context).textTheme.titleMedium),
                  for (final c in scans.take(15))
                    ListTile(
                      dense: true,
                      contentPadding: EdgeInsets.zero,
                      leading: Icon(
                        c.localResult == 'allowed' ? Icons.check_circle_rounded : Icons.block_rounded,
                        color: c.localResult == 'allowed' ? AppTokens.checkinAllowed : AppTokens.checkinDenied,
                      ),
                      title: Text(c.memberName ?? t.reasonUnknownCard),
                      subtitle: Text(c.localResult == 'allowed' ? t.allowed : denyReasonLabel(t, DenyReasonApi.fromApi(c.localReason))),
                      trailing: Text(DateFormat.Hm().format(c.checkedAt.toLocal()), textDirection: TextDirection.ltr),
                    ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _Counter extends StatelessWidget {
  const _Counter({super.key, required this.label, required this.value, required this.color});

  final String label;
  final int value;
  final Color color;

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        children: [
          Text(
            '$value',
            style: TextStyle(fontSize: 40, fontWeight: FontWeight.w800, color: color),
          ),
          Text(label, style: const TextStyle(color: AppTokens.muted)),
        ],
      ),
    ),
  );
}
