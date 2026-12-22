import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
            ? ListView(
                children: [EmptyView(icon: Icons.menu_book_rounded, message: t.noCatalog)],
              )
            : ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: items.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (_, i) {
                  final c = items[i];
                  final ui = context.ui;
                  return Sheet(
                    children: [
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(c.title, style: UiType.row.copyWith(fontSize: 18, color: ui.ink)),
                            if (c.description != null)
                              Padding(
                                padding: const EdgeInsets.only(top: 4),
                                child: Text(
                                  c.description!,
                                  maxLines: 3,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(fontSize: 14, height: 1.6, color: ui.text),
                                ),
                              ),
                          ],
                        ),
                      ),
                      Fact(t.price, c.priceLabel, ltr: true, style: const TextStyle(fontSize: 18)),
                      Fact(t.length, t.hours(c.durationHours)),
                      Fact(
                        t.nextGroup,
                        c.openGroups.isEmpty ? t.registerInterest : c.openGroups.first.startDate.replaceAll('-', '/'),
                        ltr: c.openGroups.isNotEmpty,
                      ),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
                        child: OutlinedButton(
                          onPressed: () => launchUrl(
                            Uri.parse('${AppConfig.webBaseUrl}/courses/${c.slug}#register'),
                            mode: LaunchMode.externalApplication,
                          ),
                          child: Text(t.registerOnline),
                        ),
                      ),
                    ],
                  );
                },
              ),
      ),
    );
  }
}
