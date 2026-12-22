import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import 'weight_dialog.dart';

/// Continuous barcode scanning (EAN-13/EAN-8/UPC/Code128) against the local catalogue: each hit goes into the cart.
class ScannerScreen extends ConsumerStatefulWidget {
  const ScannerScreen({super.key});

  @override
  ConsumerState<ScannerScreen> createState() => _ScannerScreenState();
}

class _ScannerScreenState extends ConsumerState<ScannerScreen> {
  final _controller = MobileScannerController(
    detectionSpeed: DetectionSpeed.noDuplicates,
    formats: const [BarcodeFormat.ean13, BarcodeFormat.ean8, BarcodeFormat.upcA, BarcodeFormat.upcE, BarcodeFormat.code128],
  );
  String? _message;
  bool _found = false;
  bool _busy = false;
  Timer? _clear;

  @override
  void dispose() {
    _clear?.cancel();
    unawaited(_controller.dispose());
    super.dispose();
  }

  Future<void> _onDetect(BarcodeCapture capture) async {
    final code = capture.barcodes.firstOrNull?.rawValue;
    if (code == null || _busy) return;
    _busy = true;
    final t = AppLocalizations.of(context);
    try {
      final p = await ref.read(dbProvider).productByBarcode(normalizeDigits(code));
      if (p == null) {
        unawaited(HapticFeedback.heavyImpact());
        _show(t.barcodeUnknown(code), false);
        return;
      }
      int? qty;
      if (p.soldByWeight) {
        await _controller.stop();
        if (!mounted) return;
        qty = await showWeightDialog(context, p);
        await _controller.start();
        if (qty == null) return;
      }
      ref.read(cartProvider.notifier).set(ref.read(cartProvider).add(p, qtyMilli: qty));
      unawaited(HapticFeedback.mediumImpact());
      _show(p.name, true);
    } finally {
      _busy = false;
    }
  }

  void _show(String msg, bool found) {
    if (!mounted) return;
    setState(() {
      _message = msg;
      _found = found;
    });
    _clear?.cancel();
    _clear = Timer(const Duration(milliseconds: 1800), () {
      if (mounted) setState(() => _message = null);
    });
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final cart = ref.watch(cartProvider);
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        title: Text(t.scanBarcode),
        actions: [IconButton(tooltip: t.torch, onPressed: () => _controller.toggleTorch(), icon: const Icon(Icons.flashlight_on_rounded))],
      ),
      body: Stack(
        fit: StackFit.expand,
        children: [
          MobileScanner(
            controller: _controller,
            onDetect: _onDetect,
            errorBuilder: (context, error) => ColoredBox(
              color: context.ui.ground,
              child: EmptyView(icon: Icons.no_photography_rounded, message: t.cameraError),
            ),
          ),
          IgnorePointer(
            child: Center(
              child: Container(
                width: 290,
                height: 140,
                decoration: BoxDecoration(
                  border: Border.all(color: Colors.white, width: 3),
                  borderRadius: BorderRadius.circular(AppTheme.card),
                ),
              ),
            ),
          ),
          if (_message != null)
            Positioned(
              top: 24,
              left: 16,
              right: 16,
              child: Material(
                color: _found ? const Color(0xFF17784A) : const Color(0xFFB3261E),
                borderRadius: BorderRadius.circular(AppTheme.card),
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Row(
                    children: [
                      Icon(_found ? Icons.add_shopping_cart_rounded : Icons.help_outline_rounded, color: Colors.white),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          _message!,
                          style: const TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w700),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          Positioned(
            bottom: 0,
            left: 0,
            right: 0,
            child: SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: FilledButton(
                  onPressed: () => Navigator.pop(context),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Flexible(child: Text(joinFacts('، ', [t.done, t.itemsCount(cart.lines.length)]))),
                      const SizedBox(width: 12),
                      MoneyText(cart.totalMinor, style: const TextStyle(fontWeight: FontWeight.w700)),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
