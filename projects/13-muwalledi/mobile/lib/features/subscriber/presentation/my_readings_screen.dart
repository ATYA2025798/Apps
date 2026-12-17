import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import 'providers.dart';

/// «قراءاتي بالصور»: every reading with the collector's meter photo (transparency ends disputes).
class MyReadingsScreen extends ConsumerWidget {
  const MyReadingsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final readings = ref.watch(myReadingsProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.tabReadings)),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(myReadingsProvider.future),
        child: switch (readings) {
          AsyncData(:final value) when value.isEmpty => ListView(
            children: [
              const SizedBox(height: 80),
              EmptyView(icon: Icons.speed_rounded, message: t.readingsEmpty),
            ],
          ),
          AsyncData(:final value) => ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: value.length,
            separatorBuilder: (_, _) => const SizedBox(height: 8),
            itemBuilder: (_, i) {
              final r = value[i];
              final flag = r['flag'] as String;
              final photo = r['photo_url'] as String?;
              return Card(
                child: ListTile(
                  leading: const Icon(Icons.speed_rounded, color: AppTokens.primary),
                  title: Text(
                    '${r['value']} kWh',
                    textDirection: TextDirection.ltr,
                    textAlign: TextAlign.start,
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                  subtitle: Text(
                    [
                      DateFormat('yyyy-MM-dd HH:mm').format(DateTime.parse(r['read_at'] as String).toLocal()),
                      if (r['consumption'] != null) t.consumptionKwh(r['consumption'] as int),
                      if (flag != 'none') t.flag(flag),
                    ].join(' · '),
                  ),
                  trailing: IconButton(
                    tooltip: t.viewPhoto,
                    icon: Icon(photo == null ? Icons.hide_image_rounded : Icons.photo_rounded),
                    onPressed: photo == null
                        ? () => ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.noPhoto)))
                        : () => showDialog<void>(
                            context: context,
                            builder: (c) => Dialog(
                              child: InteractiveViewer(child: Image.network(photo, semanticLabel: t.viewPhoto)),
                            ),
                          ),
                  ),
                ),
              );
            },
          ),
          AsyncError(:final error) => ListView(
            children: [
              const SizedBox(height: 60),
              ErrorView(error: error, onRetry: () => ref.invalidate(myReadingsProvider)),
            ],
          ),
          _ => const LoadingList(),
        },
      ),
    );
  }
}
