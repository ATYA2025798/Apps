import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/bar_scene.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/surfaces.dart';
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

    // One plate per person, at the hour they first came in.
    final byHour = <int, int>{}, refused = <int, int>{}, seen = <int?>{};
    for (final c in [...scans]..sort((a, b) => a.checkedAt.compareTo(b.checkedAt))) {
      final h = c.checkedAt.toLocal().hour;
      if (c.localResult == 'denied') refused[h] = (refused[h] ?? 0) + 1;
      if (c.localResult == 'allowed' && seen.add(c.memberId)) byHour[h] = (byHour[h] ?? 0) + 1;
    }
    final ui = context.ui;

    return Scaffold(
      body: Column(
        children: [
          Expanded(
            child: RefreshIndicator(
              onRefresh: () async {
                await ref.read(syncNowProvider)();
                ref.invalidate(sectionsProvider);
              },
              child: ListView(
                padding: EdgeInsets.zero,
                children: [
                  Stage(
                    key: const Key('todayVisits'),
                    title: t.enteredToday(visits),
                    note: scans.isEmpty ? null : t.refusedToday(denied),
                    actions: const [SyncBadge()],
                    scene: RackScene(visits: byHour, refused: refused, now: DateTime.now().hour),
                    sceneHeight: 200,
                  ),
                  const OfflineBanner(),
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Sheet(
                          children: [
                            SheetRow(
                              key: const Key('sectionTile'),
                              title: section?.name ?? t.chooseSection,
                              facts: t.membersOnDevice(membersCount),
                              trailing: Icon(
                                Directionality.of(context) == TextDirection.rtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                                color: ui.mute,
                              ),
                              onTap: () => context.push('/reception/sections'),
                            ),
                          ],
                        ),
                        if (scans.isNotEmpty) ...[
                          const SizedBox(height: 16),
                          Sheet(
                            title: t.recentScans,
                            children: [
                              for (final c in scans.take(15))
                                SheetRow(
                                  title: c.memberName ?? t.reasonUnknownCard,
                                  below: StateWord(
                                    c.localResult == 'allowed' ? t.allowed : denyReasonLabel(t, DenyReasonApi.fromApi(c.localReason)),
                                    c.localResult == 'allowed' ? ui.good : ui.bad,
                                  ),
                                  trailing: Text(
                                    DateFormat.Hm('en').format(c.checkedAt.toLocal()),
                                    textDirection: TextDirection.ltr,
                                    style: UiType.amount.copyWith(color: ui.text),
                                  ),
                                ),
                            ],
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          ActionDock(
            children: [
              FilledButton.icon(
                key: const Key('scanButton'),
                onPressed: section == null ? null : () => context.push('/reception/scan'),
                icon: const Icon(Icons.qr_code_scanner_rounded),
                label: Text(t.scan),
              ),
              OutlinedButton(onPressed: section == null ? null : () => context.push('/reception/search'), child: Text(t.manualSearch)),
            ],
          ),
        ],
      ),
    );
  }
}
