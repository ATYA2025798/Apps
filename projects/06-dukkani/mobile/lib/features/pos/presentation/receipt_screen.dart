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
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';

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
      backgroundColor: UiColors.stage,
      appBar: AppBar(
        title: Text(t.receipt, style: const TextStyle(color: Colors.white)),
        backgroundColor: UiColors.stage,
        foregroundColor: Colors.white,
        shape: const Border(),
      ),
      bottomNavigationBar: r.value == null
          ? null
          : ActionDock(
              children: [
                FilledButton(key: const Key('newSale'), onPressed: () => context.go('/pos'), child: Text(t.newSale)),
                OutlinedButton(
                  key: const Key('shareReceipt'),
                  onPressed: () => _share(context, r.value!),
                  child: Text(t.shareReceipt, textAlign: TextAlign.center, style: const TextStyle(fontSize: 14, height: 1.3)),
                ),
              ],
            ),
      body: r.when(
        loading: () => const LoadingList(count: 1),
        error: (e, _) => ColoredBox(
          color: context.ui.ground,
          child: ErrorView(error: e, onRetry: () => ref.invalidate(_receipt(id))),
        ),
        data: (rec) => rec == null
            ? ColoredBox(
                color: context.ui.ground,
                child: EmptyView(icon: Icons.receipt_long_rounded, message: t.notFound),
              )
            : ListView(
                padding: const EdgeInsets.fromLTRB(24, 8, 24, 28),
                children: [
                  Center(
                    child: ConstrainedBox(
                      constraints: const BoxConstraints(maxWidth: 380),
                      child: _Printer(
                        child: RepaintBoundary(
                          key: _boundary,
                          child: ReceiptCard(receipt: rec, shopName: shop?.name ?? t.appName, shopPhone: shop?.phone),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
      ),
    );
  }
}

/// The till's printer: the slip comes out of the slot once, in short steps like a real one.
class _Printer extends StatelessWidget {
  const _Printer({required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) => Stack(
    children: [
      Padding(
        padding: const EdgeInsets.only(top: 9, left: 10, right: 10),
        child: TweenAnimationBuilder<double>(
          tween: Tween(begin: MediaQuery.disableAnimationsOf(context) ? 1 : 0, end: 1),
          duration: const Duration(milliseconds: 1100),
          curve: const _Feed(),
          child: child,
          builder: (_, v, child) => ClipRect(
            child: Align(alignment: Alignment.bottomCenter, heightFactor: v, child: child),
          ),
        ),
      ),
      Container(
        height: 16,
        decoration: BoxDecoration(
          color: UiColors.night,
          borderRadius: BorderRadius.circular(4),
          border: Border.all(color: UiColors.nightLine),
        ),
        alignment: Alignment.center,
        child: const FractionallySizedBox(
          widthFactor: .96,
          child: SizedBox(height: 4, child: ColoredBox(color: Color(0xFF0B111B))),
        ),
      ),
    ],
  );
}

/// Line by line, with a tiny rest after each.
class _Feed extends Curve {
  const _Feed();

  @override
  double transformInternal(double t) {
    const lines = 9;
    final at = t * lines, line = at.floorToDouble();
    return (line + Curves.easeOut.transform(((at - line) * 1.5).clamp(0, 1))) / lines;
  }
}

/// Paper torn off by the printer: teeth along the foot.
class _TornFoot extends CustomClipper<Path> {
  const _TornFoot();

  @override
  Path getClip(Size size) {
    final n = (size.width / 11).round();
    final w = size.width / n;
    final p = Path()..lineTo(0, size.height - 6);
    for (var i = 0; i < n; i++) {
      p
        ..lineTo((i + .5) * w, size.height)
        ..lineTo((i + 1) * w, size.height - 6);
    }
    return p
      ..lineTo(size.width, 0)
      ..close();
  }

  @override
  bool shouldReclip(_TornFoot old) => false;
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
    const faint = Color(0xFF5A6472);
    const rule = Divider(height: 25, color: Color(0xFFB9BFC6));
    const ink = Color(0xFF1B2535);
    const style = TextStyle(color: ink, fontSize: 14);
    Widget row(String a, int minor, {bool bold = false}) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        children: [
          Expanded(
            child: Text(a, style: style.copyWith(fontWeight: bold ? FontWeight.w700 : null)),
          ),
          Text(
            Money.format(minor),
            textDirection: TextDirection.ltr,
            style: style.copyWith(fontWeight: bold ? FontWeight.w700 : null, fontSize: bold ? 24 : 15),
          ),
        ],
      ),
    );
    final local = receipt.soldAt.toLocal();
    final when =
        '${local.year}-${local.month.toString().padLeft(2, '0')}-${local.day.toString().padLeft(2, '0')} ${local.hour.toString().padLeft(2, '0')}:${local.minute.toString().padLeft(2, '0')}';
    return ClipPath(
      clipper: const _TornFoot(),
      child: ColoredBox(
        color: const Color(0xFFFBFAF6),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(18, 26, 18, 26),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                shopName,
                textAlign: TextAlign.center,
                style: style.copyWith(fontSize: 20, height: 1.4, fontWeight: FontWeight.w700),
              ),
              if (shopPhone != null) Text(shopPhone!, textAlign: TextAlign.center, textDirection: TextDirection.ltr, style: style),
              const SizedBox(height: 6),
              Text(
                '${t.receiptNo}: ${receipt.number ?? t.pendingNumber}',
                textAlign: TextAlign.center,
                style: style.copyWith(fontSize: 13, color: faint),
              ),
              Text(
                when,
                textAlign: TextAlign.center,
                textDirection: TextDirection.ltr,
                style: style.copyWith(fontSize: 13, color: faint),
              ),
              rule,
              for (final i in items)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(i['name'] as String, style: style.copyWith(fontSize: 15, fontWeight: FontWeight.w500)),
                            Text(
                              '${ltr(Qty.display(Qty.parse(i['qty'] as String) ?? 0))} × ${amountIn(i['unit_price_minor'] as int)}',
                              style: style.copyWith(fontSize: 13, color: faint),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 12),
                      MoneyText(i['line_total_minor'] as int, style: style.copyWith(fontSize: 15)),
                    ],
                  ),
                ),
              rule,
              if (receipt.discountMinor > 0) row(t.discount, -receipt.discountMinor),
              row(t.total, receipt.totalMinor, bold: true),
              if (receipt.paidCashMinor > 0) row(t.payCash, receipt.paidCashMinor),
              if (receipt.paidAppMinor > 0) row(t.payApp, receipt.paidAppMinor),
              if (receipt.debtMinor > 0) row(joinFacts('، ', [t.payDebt, receipt.customerName]), receipt.debtMinor),
              const SizedBox(height: 14),
              Text(
                t.thanks,
                textAlign: TextAlign.center,
                style: style.copyWith(fontWeight: FontWeight.w500),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
