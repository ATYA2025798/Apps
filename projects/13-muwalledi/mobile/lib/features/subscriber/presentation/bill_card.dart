import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';

Color billColor(String s) => switch (s) {
  'paid' => AppTokens.success,
  'partial' => AppTokens.warning,
  _ => AppTokens.danger,
};

class BillCard extends ConsumerWidget {
  const BillCard({super.key, required this.bill});

  final Map<String, dynamic> bill;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final period = (bill['period'] as Map?)?.cast<String, dynamic>();
    final status = bill['status'] as String;
    final kwh = bill['consumption_kwh'] as int?;
    final amps = bill['amperes'] as int?;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    period == null ? bill['number'] as String : t.period(period['starts_on'] as String, period['ends_on'] as String),
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(color: billColor(status).withValues(alpha: .12), borderRadius: BorderRadius.circular(999)),
                  child: Text(
                    t.billStatus(status),
                    style: TextStyle(color: billColor(status), fontWeight: FontWeight.w700, fontSize: 12),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Wrap(
              spacing: 12,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                Text(
                  Money.format(bill['amount_minor'] as int),
                  textDirection: TextDirection.ltr,
                  style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800),
                ),
                if (kwh != null) Text('${t.consumptionKwh(kwh)} × ${Money.format(bill['unit_price_minor'] as int)}'),
                if (amps != null) Text('${t.amperes(amps)} × ${Money.format(bill['unit_price_minor'] as int)}'),
              ],
            ),
            Text('${t.dueDate(bill['due_date'] as String)} · ${bill['number']}', style: const TextStyle(fontSize: 12)),
            Align(
              alignment: AlignmentDirectional.centerEnd,
              child: TextButton.icon(
                onPressed: () => _share(ref, bill),
                icon: const Icon(Icons.picture_as_pdf_rounded),
                label: Text(t.billPdf),
              ),
            ),
          ],
        ),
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
