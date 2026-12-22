import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/surfaces.dart';

/// 2026-12-05 → 05/12
String dayMonth(String iso) => iso.length < 10 ? iso : '${iso.substring(8, 10)}/${iso.substring(5, 7)}';

/// One bill on a sheet: cycle and amount first, then how the amount was worked out.
class BillRow extends ConsumerWidget {
  const BillRow({super.key, required this.bill});

  final Map<String, dynamic> bill;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    final period = (bill['period'] as Map?)?.cast<String, dynamic>();
    final status = bill['status'] as String;
    final kwh = bill['consumption_kwh'] as int?;
    final amps = bill['amperes'] as int?;
    final used = kwh != null ? t.consumptionKwh(kwh) : (amps != null ? t.amperes(amps) : null);
    final muted = MwType.label.copyWith(color: c.mute, fontFeatures: MwType.digits);
    return Padding(
      padding: const EdgeInsetsDirectional.fromSTEB(16, 12, 4, 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  period == null
                      ? bill['number'] as String
                      : '${dayMonth(period['starts_on'] as String)} – ${dayMonth(period['ends_on'] as String)}',
                  style: MwType.amount.copyWith(color: c.ink),
                ),
                if (used != null) Text('$used × ${Money.format(bill['unit_price_minor'] as int)}', style: muted),
                Text(t.dueDate(dayMonth(bill['due_date'] as String)), style: muted),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                Money.format(bill['amount_minor'] as int),
                textDirection: TextDirection.ltr,
                style: MwType.amount.copyWith(fontSize: 17, color: c.ink),
              ),
              const SizedBox(height: 2),
              StateWord(t.billStatus(status), switch (status) {
                'paid' => c.good,
                'partial' => c.warn,
                _ => c.bad,
              }),
            ],
          ),
          IconButton(tooltip: t.billPdf, color: c.mute, onPressed: () => _share(ref, bill), icon: const Icon(Icons.picture_as_pdf_rounded)),
        ],
      ),
    );
  }

  Future<void> _share(WidgetRef ref, Map<String, dynamic> bill) async {
    final bytes = await ref.read(subscriberRepositoryProvider).pdf(bill['receipt_url'] as String);
    final file = File('${(await getTemporaryDirectory()).path}/bill-${bill['number']}.pdf');
    await file.writeAsBytes(bytes);
    await SharePlus.instance.share(ShareParams(files: [XFile(file.path, mimeType: 'application/pdf')]));
  }
}
