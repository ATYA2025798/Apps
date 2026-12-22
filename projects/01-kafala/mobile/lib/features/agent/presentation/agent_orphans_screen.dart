import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/agent_providers.dart';

class AgentOrphansScreen extends ConsumerWidget {
  const AgentOrphansScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final orphans = ref.watch(agentOrphansProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.myOrphans), actions: const [SyncBadge()]),
      body: orphans.when(
        loading: () => const LoadingList(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(agentOrphansProvider)),
        data: (items) => items.isEmpty
            ? EmptyView(icon: Icons.groups_rounded, message: t.noDue)
            : ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Sheet(
                    children: [
                      for (final o in items)
                        SheetRow(
                          title: o.fullName,
                          facts: joinFacts('، ', [t.ageYears(o.age), o.educationStage, o.guardianName, o.region]),
                          trailing: IconButton(
                            tooltip: t.orphanUpdate,
                            color: context.ui.link,
                            icon: const Icon(Icons.edit_note_rounded),
                            onPressed: () => context.push('/agent/orphans/${o.id}/update', extra: o.fullName),
                          ),
                        ),
                    ],
                  ),
                ],
              ),
      ),
    );
  }
}
