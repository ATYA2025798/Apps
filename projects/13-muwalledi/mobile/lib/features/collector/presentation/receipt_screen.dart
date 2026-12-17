import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/state_views.dart';

final paymentProvider = StreamProvider.family<LocalPayment?, String>(
  (ref, uuid) =>
      (ref.watch(dbProvider).select(ref.watch(dbProvider).localPayments)..where((p) => p.clientUuid.equals(uuid))).watchSingleOrNull(),
);

/// wa.me link with an Arabic receipt text (free; the collector taps send).
Uri whatsappReceiptUri(AppLocalizations t, LocalPayment p) {
  final text = t.whatsappReceipt(
    p.subscriberName,
    Money.format(p.amountMinor),
    p.accountNo,
    [
      if (p.receiptNo != null) t.receiptNo(p.receiptNo!),
      if (p.balanceAfterMinor != null) t.balanceAfter(Money.format(p.balanceAfterMinor!)),
    ].join('\n'),
  );
  final phone = p.phone == null ? '' : (p.phone!.startsWith('05') ? '970${p.phone!.substring(1)}' : p.phone!.replaceFirst('+', ''));
  return Uri.parse('https://wa.me/$phone?text=${Uri.encodeComponent(text)}');
}

class ReceiptScreen extends ConsumerWidget {
  const ReceiptScreen({super.key, required this.uuid});

  final String uuid;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final p = ref.watch(paymentProvider(uuid));
    return Scaffold(
      appBar: AppBar(title: Text(t.receiptTitle)),
      body: switch (p) {
        AsyncData(:final value?) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  children: [
                    const Icon(Icons.check_circle_rounded, color: AppTokens.success, size: 56),
                    const SizedBox(height: 8),
                    Text(
                      Money.format(value.amountMinor),
                      textDirection: TextDirection.ltr,
                      style: const TextStyle(fontSize: 34, fontWeight: FontWeight.w800),
                    ),
                    Text('${value.subscriberName} · ${value.accountNo}'),
                    Text('${t.methodName(value.method)} · ${DateFormat('yyyy-MM-dd HH:mm').format(value.paidAt.toLocal())}'),
                    const Divider(height: 24),
                    Text(value.receiptNo == null ? t.receiptPending : t.receiptNo(value.receiptNo!), key: const Key('receiptNo')),
                    if (value.balanceAfterMinor != null) Text(t.balanceAfter(Money.format(value.balanceAfterMinor!))),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),
            FilledButton.icon(
              style: FilledButton.styleFrom(backgroundColor: AppTokens.success),
              onPressed: () => launchUrl(whatsappReceiptUri(t, value), mode: LaunchMode.externalApplication),
              icon: const Icon(Icons.chat_rounded),
              label: Text(t.shareWhatsapp),
            ),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: value.receiptUrl == null ? null : () => _sharePdf(ref, value),
              icon: const Icon(Icons.picture_as_pdf_rounded),
              label: Text(value.receiptUrl == null ? t.pdfAfterSync : t.sharePdf),
            ),
            const SizedBox(height: 12),
            TextButton(onPressed: () => context.go('/c/route'), child: Text(t.done)),
          ],
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(paymentProvider(uuid))),
        _ => const LoadingList(count: 1),
      },
    );
  }

  Future<void> _sharePdf(WidgetRef ref, LocalPayment p) async {
    final bytes = await ref.read(apiClientProvider).download(p.receiptUrl!);
    final file = File('${(await getTemporaryDirectory()).path}/receipt-${p.receiptNo}.pdf');
    await file.writeAsBytes(bytes);
    await SharePlus.instance.share(
      ShareParams(
        files: [XFile(file.path, mimeType: 'application/pdf')],
        text: p.receiptNo,
      ),
    );
  }
}
