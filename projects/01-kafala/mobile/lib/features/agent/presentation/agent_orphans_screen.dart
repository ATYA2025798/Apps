import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/widgets/state_views.dart';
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
            : ListView.builder(
                itemCount: items.length,
                itemBuilder: (_, i) {
                  final o = items[i];
                  return ListTile(
                    minTileHeight: 64,
                    leading: CircleAvatar(child: Text(o.fullName.characters.first)),
                    title: Text(o.fullName),
                    subtitle: Text('${t.ageYears(o.age)} · ${o.educationStage ?? ''}\n${o.guardianName ?? ''} · ${o.region ?? ''}'),
                    isThreeLine: true,
                    trailing: IconButton(
                      tooltip: t.orphanUpdate,
                      icon: const Icon(Icons.edit_note_rounded),
                      onPressed: () => context.push('/agent/orphans/${o.id}/update', extra: o.fullName),
                    ),
                  );
                },
              ),
      ),
    );
  }
}
