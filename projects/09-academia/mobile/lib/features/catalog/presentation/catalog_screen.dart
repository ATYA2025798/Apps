import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../academy/data/models.dart';

/// Public catalog (GET /courses). Pre-registration opens the web form (same flow for visitors and students).
class CatalogScreen extends ConsumerWidget {
  const CatalogScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.catalog)),
      body: StaleAsyncView<List<Course>>(
        value: ref.watch(coursesProvider),
        onRefresh: () async {
          ref.invalidate(coursesProvider);
          await ref.read(coursesProvider.future);
        },
        builder: (items) => items.isEmpty
            ? ListView(children: [EmptyView(icon: Icons.menu_book_rounded, message: t.noCatalog)])
            : ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: items.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (_, i) {
                  final c = items[i];
                  return Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('${c.category ?? ''} · ${t.hours(c.durationHours)}', style: const TextStyle(color: AppTokens.muted)),
                          Text(c.title, style: Theme.of(context).textTheme.titleMedium),
                          if (c.description != null) Text(c.description!, maxLines: 3, overflow: TextOverflow.ellipsis),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              Text(c.priceLabel, textDirection: TextDirection.ltr, style: TextStyle(color: Theme.of(context).colorScheme.primary, fontWeight: FontWeight.w700)),
                              const Spacer(),
                              Text(t.openGroups(c.openGroups.length), style: const TextStyle(color: AppTokens.muted)),
                            ],
                          ),
                          for (final g in c.openGroups.take(2)) Text('• ${g.code} — ${t.startsOn(g.startDate)}', style: const TextStyle(fontSize: 13)),
                          const SizedBox(height: 8),
                          FilledButton.tonal(
                            onPressed: () => launchUrl(Uri.parse('${AppConfig.webBaseUrl}/courses/${c.slug}#register'), mode: LaunchMode.externalApplication),
                            child: Text(t.registerOnline),
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
      ),
    );
  }
}
