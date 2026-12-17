import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
import 'trainer_providers.dart';

class TraineesScreen extends ConsumerWidget {
  const TraineesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.myTrainees)),
      body: ref
          .watch(traineesProvider)
          .when(
            loading: () => const LoadingList(),
            error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(traineesProvider)),
            data: (items) => RefreshIndicator(
              onRefresh: () => ref.refresh(traineesProvider.future),
              child: items.isEmpty
                  ? ListView(
                      children: [EmptyView(icon: Icons.groups_rounded, message: t.noTrainees)],
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.all(16),
                      itemCount: items.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (_, i) {
                        final m = items[i];
                        final sub = (m['subscription'] as Map?)?.cast<String, dynamic>();
                        final last = (m['last_measurement'] as Map?)?.cast<String, dynamic>();
                        return ListTile(
                          key: Key('trainee-${m['id']}'),
                          tileColor: Theme.of(context).cardTheme.color,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppTokens.radiusLG)),
                          leading: CircleAvatar(
                            backgroundColor: AppTokens.primary.withValues(alpha: .15),
                            child: Text((m['name'] as String).characters.first),
                          ),
                          title: Text(m['name'] as String),
                          subtitle: Text(
                            last == null
                                ? t.noMeasurementShort
                                : '${t.kg('${last['weight_kg']}')} · ${t.lastMeasurement(ltr(last['measured_on'] as String))}',
                          ),
                          trailing: StatusChip(
                            label: subStatusLabel(t, sub?['status'] as String? ?? 'expired'),
                            color: subStatusColor(sub?['status'] as String? ?? 'expired'),
                          ),
                          onTap: () => context.push('/trainer/members/${m['id']}'),
                        );
                      },
                    ),
            ),
          ),
    );
  }
}
