import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
          AsyncData(:final value) => ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Sheet(children: [for (final r in value) _ReadingRow(r)]),
            ],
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

class _ReadingRow extends StatelessWidget {
  const _ReadingRow(this.r);

  final Map<String, dynamic> r;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    final flag = r['flag'] as String;
    final photo = r['photo_url'] as String?;
    return Padding(
      padding: const EdgeInsetsDirectional.fromSTEB(16, 10, 4, 10),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (r['consumption'] != null) Text(t.consumptionKwh(r['consumption'] as int), style: MwType.amount.copyWith(color: c.ink)),
                Text(
                  DateFormat('yyyy-MM-dd HH:mm').format(DateTime.parse(r['read_at'] as String).toLocal()),
                  style: MwType.label.copyWith(color: c.mute, fontFeatures: MwType.digits),
                ),
                if (flag != 'none') StateWord(t.flag(flag), c.warn),
              ],
            ),
          ),
          Text(
            '${r['value']} kWh',
            textDirection: TextDirection.ltr,
            style: MwType.label.copyWith(fontSize: 15, color: c.text, fontFeatures: MwType.digits),
          ),
          IconButton(
            tooltip: t.viewPhoto,
            color: photo == null ? c.mute : Theme.of(context).colorScheme.primary,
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
        ],
      ),
    );
  }
}
