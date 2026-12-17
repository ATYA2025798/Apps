import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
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

    return Scaffold(
      appBar: AppBar(title: Text(t.agentHomeTitle), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          if (session != null)
            ListTile(
              tileColor: AppTokens.primary50,
              leading: const Icon(Icons.event_available_rounded, color: AppTokens.primary),
              title: Text(t.sessionActive(session.region)),
              subtitle: Text(session.date),
            ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.read(syncServiceProvider).run(),
              child: due.when(
                loading: () => const LoadingList(),
                error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(dueProvider)),
                data: (items) => items.isEmpty
                    ? ListView(
                        children: [
                          const SizedBox(height: 80),
                          EmptyView(icon: Icons.task_alt_rounded, message: t.noDue),
                        ],
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: items.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 12),
                        itemBuilder: (_, i) => DueCard(due: items[i]),
                      ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class DueCard extends StatelessWidget {
  const DueCard({super.key, required this.due});

  final DuePayment due;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final theme = Theme.of(context);
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(AppTokens.radiusLG),
        onTap: () => context.push('/agent/deliver/${due.paymentId}'),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              CircleAvatar(
                radius: 24,
                backgroundColor: AppTokens.primary100,
                child: Text(
                  due.orphanName.characters.first,
                  style: const TextStyle(color: AppTokens.primary800, fontWeight: FontWeight.w700),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(due.orphanName, style: theme.textTheme.titleMedium),
                    Text('${t.guardian}: ${due.guardianName} · ${due.region}', style: theme.textTheme.bodySmall),
                    const SizedBox(height: 4),
                    Wrap(
                      spacing: 6,
                      children: [
                        Chip(label: Text(due.amountIls), visualDensity: VisualDensity.compact),
                        if (due.isShared) Chip(label: Text(t.sharedSponsorship), visualDensity: VisualDensity.compact),
                        if (due.privacyLevel == 'hidden_face')
                          const Chip(
                            avatar: Icon(Icons.face_retouching_off_rounded, size: 16),
                            label: Text('—'),
                            visualDensity: VisualDensity.compact,
                          ),
                      ],
                    ),
                  ],
                ),
              ),
              FilledButton(onPressed: () => context.push('/agent/deliver/${due.paymentId}'), child: Text(t.deliver)),
            ],
          ),
        ),
      ),
    );
  }
}
