import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../../core/config.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/reception_repository.dart';
import 'scan_result_card.dart';

/// Full-screen QR camera. Each code is decided locally (works offline) and shown as a big lime/red card;
/// the same code is ignored while its verdict is on screen.
class ScannerScreen extends ConsumerStatefulWidget {
  const ScannerScreen({super.key});

  @override
  ConsumerState<ScannerScreen> createState() => _ScannerScreenState();
}

class _ScannerScreenState extends ConsumerState<ScannerScreen> {
  final _controller = MobileScannerController(detectionSpeed: DetectionSpeed.noDuplicates, formats: const [BarcodeFormat.qrCode]);
  ScanOutcome? _result;
  String? _lastCode;
  Timer? _clear;
  bool _busy = false;

  @override
  void dispose() {
    _clear?.cancel();
    unawaited(_controller.dispose());
    super.dispose();
  }

  Future<void> _onDetect(BarcodeCapture capture) async {
    final code = capture.barcodes.firstOrNull?.rawValue;
    if (code == null || _busy || (code == _lastCode && _result != null)) return;
    _busy = true;
    try {
      final outcome = await ref.read(receptionRepositoryProvider).scan(code);
      unawaited(ref.read(pushNowProvider)());
      unawaited(outcome.decision.allowed ? HapticFeedback.mediumImpact() : HapticFeedback.heavyImpact());
      if (!mounted) return;
      setState(() {
        _result = outcome;
        _lastCode = code;
      });
      _clear?.cancel();
      _clear = Timer(AppConfig.scanResultDuration, () {
        if (mounted) setState(() => _result = null);
      });
    } finally {
      _busy = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      backgroundColor: UiColors.night,
      appBar: AppBar(
        backgroundColor: UiColors.night,
        foregroundColor: Colors.white,
        shape: const Border(),
        title: Text(t.scan, style: const TextStyle(color: Colors.white)),
        actions: [
          IconButton(tooltip: t.torch, onPressed: () => _controller.toggleTorch(), icon: const Icon(Icons.flashlight_on_rounded)),
          const SyncBadge(),
        ],
      ),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: Stack(
              fit: StackFit.expand,
              children: [
                MobileScanner(
                  controller: _controller,
                  onDetect: _onDetect,
                  errorBuilder: (context, error) => ColoredBox(
                    color: context.ui.ground,
                    child: EmptyView(
                      icon: Icons.no_photography_rounded,
                      message: t.cameraError,
                      action: FilledButton.icon(
                        onPressed: () => context.pushReplacement('/reception/search'),
                        icon: const Icon(Icons.search_rounded),
                        label: Text(t.manualSearch),
                      ),
                    ),
                  ),
                ),
                IgnorePointer(
                  child: Center(
                    child: Container(
                      width: 240,
                      height: 240,
                      decoration: BoxDecoration(
                        border: Border.all(color: Colors.white, width: 3),
                        borderRadius: BorderRadius.circular(AppTheme.card),
                      ),
                    ),
                  ),
                ),
                if (_result != null) Positioned(left: 16, right: 16, bottom: 24, child: ScanResultCard(outcome: _result!)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
