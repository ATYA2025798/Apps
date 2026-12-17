import 'dart:convert';
import 'dart:io';
import 'dart:ui' as ui;

import 'package:flutter/rendering.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/state_views.dart';

final _receipt = StreamProvider.autoDispose.family<Receipt?, String>(
  (ref, id) => (ref.watch(dbProvider).select(ref.watch(dbProvider).receipts)..where((r) => r.clientUuid.equals(id))).watchSingleOrNull(),
);

/// The receipt, rendered as a white "paper" card that can be shared as an image (WhatsApp, etc.).
class ReceiptScreen extends ConsumerWidget {
  ReceiptScreen({super.key, required this.id});

  final String id;
  final _boundary = GlobalKey();

  Future<void> _share(BuildContext context, Receipt r) async {
    final t = AppLocalizations.of(context);
    final ro = _boundary.currentContext?.findRenderObject() as RenderRepaintBoundary?;
    if (ro == null) return;
    final img = await ro.toImage(pixelRatio: 3);
    final bytes = await img.toByteData(format: ui.ImageByteFormat.png);
    final dir = await getTemporaryDirectory();
    final f = File('${dir.path}/receipt-${r.number ?? r.clientUuid.substring(0, 8)}.png');
    await f.writeAsBytes(bytes!.buffer.asUint8List());
    await SharePlus.instance.share(
      ShareParams(
        files: [XFile(f.path, mimeType: 'image/png')],
        text: t.receiptShareText,
      ),
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final r = ref.watch(_receipt(id));
    final shop = ref.watch(currentUserProvider)?.shop;
    return Scaffold(
      appBar: AppBar(title: Text(t.receipt)),
      body: r.when(
        loading: () => const LoadingList(count: 1),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_receipt(id))),
        data: (rec) => rec == null
            ? EmptyView(icon: Icons.receipt_long_rounded, message: t.notFound)
            : ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  RepaintBoundary(
                    key: _boundary,
                    child: ReceiptCard(receipt: rec, shopName: shop?.name ?? t.appName, shopPhone: shop?.phone),
                  ),
                  const SizedBox(height: 16),
                  FilledButton.icon(
                    key: const Key('shareReceipt'),
                    onPressed: () => _share(context, rec),
                    icon: const Icon(Icons.share_rounded),
                    label: Text(t.shareReceipt),
                  ),
                  const SizedBox(height: 8),
                  OutlinedButton.icon(
                    key: const Key('newSale'),
                    onPressed: () => context.go('/pos'),
                    icon: const Icon(Icons.add_shopping_cart_rounded),
                    label: Text(t.newSale),
                  ),
                ],
              ),
      ),
    );
  }
}

class ReceiptCard extends StatelessWidget {
  const ReceiptCard({super.key, required this.receipt, required this.shopName, this.shopPhone});

  final Receipt receipt;
  final String shopName;
  final String? shopPhone;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final items = (jsonDecode(receipt.itemsJson) as List).cast<Map<String, dynamic>>();
    const ink = AppTokens.onSurface;
    const style = TextStyle(color: ink, fontSize: 14);
    Widget row(String a, int minor, {bool bold = false}) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        children: [
          Expanded(
            child: Text(a, style: style.copyWith(fontWeight: bold ? FontWeight.w800 : null)),
          ),
          Text(
            Money.format(minor),
            textDirection: TextDirection.ltr,
            style: style.copyWith(fontWeight: bold ? FontWeight.w800 : null, fontSize: bold ? 18 : 14),
          ),
        ],
      ),
    );
    final local = receipt.soldAt.toLocal();
    final when =
        '${local.year}-${local.month.toString().padLeft(2, '0')}-${local.day.toString().padLeft(2, '0')} ${local.hour.toString().padLeft(2, '0')}:${local.minute.toString().padLeft(2, '0')}';
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFF3E3D6)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Image.asset('assets/brand/splash-mark.png', height: 48),
          Text(
            shopName,
            textAlign: TextAlign.center,
            style: style.copyWith(fontSize: 18, fontWeight: FontWeight.w800),
          ),
          if (shopPhone != null) Text(shopPhone!, textAlign: TextAlign.center, textDirection: TextDirection.ltr, style: style),
          const SizedBox(height: 8),
          Text(
            '${t.receiptNo}: ${receipt.number ?? t.pendingNumber} · $when',
            textAlign: TextAlign.center,
            style: style.copyWith(fontSize: 12),
          ),
          const Divider(height: 24),
          for (final i in items)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 3),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Text(
                      '${i['name']}\n${Qty.display(Qty.parse(i['qty'] as String) ?? 0)} × ${Money.format(i['unit_price_minor'] as int)}',
                      style: style,
                    ),
                  ),
                  Text(Money.format(i['line_total_minor'] as int), textDirection: TextDirection.ltr, style: style),
                ],
              ),
            ),
          const Divider(height: 24),
          if (receipt.discountMinor > 0) row(t.discount, -receipt.discountMinor),
          row(t.total, receipt.totalMinor, bold: true),
          if (receipt.paidCashMinor > 0) row(t.payCash, receipt.paidCashMinor),
          if (receipt.paidAppMinor > 0) row(t.payApp, receipt.paidAppMinor),
          if (receipt.debtMinor > 0)
            row('${t.payDebt}${receipt.customerName == null ? '' : ' — ${receipt.customerName}'}', receipt.debtMinor),
          const SizedBox(height: 12),
          Text(
            t.thanks,
            textAlign: TextAlign.center,
            style: style.copyWith(fontWeight: FontWeight.w700),
          ),
        ],
      ),
    );
  }
}
