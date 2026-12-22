import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/envelope_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/agent_providers.dart';

/// Agent home: this month's due deliveries (offline from Drift), session banner, pull to sync.
class AgentHomeScreen extends ConsumerWidget {
  const AgentHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    ref.watch(autoSyncProvider);
    final due = ref.watch(dueProvider);
    final session = ref.watch(openSessionProvider).value;

    final items = due.value ?? const <DuePayment>[];
    // The agent walks region by region, so the list is split the same way.
    final regions = <String, List<DuePayment>>{};
    for (final d in items) {
      regions.putIfAbsent(d.region, () => []).add(d);
    }

    return Scaffold(
      body: Column(
        children: [
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.read(syncServiceProvider).run(),
              child: ListView(
                padding: EdgeInsets.zero,
                children: [
                  Stage(
                    title: t.agentHomeTitle,
                    note: items.isEmpty ? null : t.dueCount(items.length),
                    actions: const [SyncBadge()],
                    scene: items.isEmpty ? null : PileScene(count: items.length),
                    sceneHeight: 180,
                    footer: session == null
                        ? null
                        : Padding(
                            padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    t.sessionActive(session.region),
                                    style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 14),
                                  ),
                                ),
                                Text(
                                  session.date,
                                  style: const TextStyle(color: UiColors.nightText, fontSize: 14, fontFeatures: UiType.digits),
                                ),
                              ],
                            ),
                          ),
                  ),
                  const OfflineBanner(),
                  if (due.hasError && !due.hasValue)
                    ErrorView(error: due.error!, onRetry: () => ref.invalidate(dueProvider))
                  else if (!due.hasValue)
                    const SizedBox(height: 420, child: LoadingList())
                  else if (items.isEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 80),
                      child: EmptyView(icon: Icons.task_alt_rounded, message: t.noDue),
                    )
                  else
                    for (final r in regions.entries)
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                        child: Sheet(
                          title: r.key,
                          trailing: Text('${r.value.length}', style: UiType.amount.copyWith(color: context.ui.mute)),
                          children: [for (final d in r.value) DueRow(due: d)],
                        ),
                      ),
                  const SizedBox(height: 16),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class DueRow extends ConsumerWidget {
  const DueRow({super.key, required this.due});

  final DuePayment due;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final rejected = ref.watch(rejectedProvider).value?.containsKey(due.paymentId) ?? false;
    void open() => context.push('/agent/deliver/${due.paymentId}');
    return SheetRow(
      title: due.orphanName,
      facts: joinFacts('، ', ['${t.guardian}: ${due.guardianName}', due.guardianPhone, due.address]),
      onTap: open,
      below: Wrap(
        spacing: 14,
        children: [
          Text(due.amountIls, style: UiType.amount.copyWith(fontSize: 15, color: c.ink)),
          if (due.periodMonth != currentMonth()) StateWord(due.periodLabel, c.warn),
          if (rejected) StateWord(t.filmAgain, c.bad),
          if (due.isShared) StateWord(t.sharedSponsorship, c.mute),
          if (due.privacyLevel == 'hidden_face') StateWord(t.hiddenFace, c.warn),
        ],
      ),
      trailing: FilledButton(
        style: FilledButton.styleFrom(
          minimumSize: const Size(72, 48),
          backgroundColor: c.select,
          foregroundColor: c.link,
          padding: const EdgeInsets.symmetric(horizontal: 18),
        ),
        onPressed: open,
        child: Text(t.deliver),
      ),
    );
  }
}
