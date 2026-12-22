import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../../core/config.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/distributor_repository.dart';
import 'distributor_home_screen.dart';
import 'scan_result_card.dart';
import 'session.dart';

/// Full-screen QR camera. Each detected code is decided locally (works offline) and shown as a big
/// green/red card for ~2 seconds; the same code is ignored while its result is on screen.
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
      final outcome = await ref.read(distributorRepositoryProvider).scan(code);
      if (outcome is ScanAccepted) {
        ref.read(sessionProvider.notifier).add(outcome.portions);
        unawaited(ref.read(pushNowProvider)());
        unawaited(HapticFeedback.mediumImpact());
      } else {
        unawaited(HapticFeedback.heavyImpact());
      }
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
    final session = ref.watch(sessionProvider);
    final (:distributed, :allocation) = ref.watch(pointFiguresProvider);
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        title: Text(t.scan),
        actions: [
          // The queue may be longer than the meals: the one who serves sees it coming.
          Center(
            child: Text(
              '${t.remaining} ${ltr('${allocation - distributed}')}',
              key: const Key('scannerRemaining'),
              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
            ),
          ),
          Center(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 8),
              child: Text(
                '${session.claims}',
                key: const Key('scannerSession'),
                style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
              ),
            ),
          ),
          IconButton(tooltip: t.torch, onPressed: () => _controller.toggleTorch(), icon: const Icon(Icons.flashlight_on_rounded)),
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
                    color: Theme.of(context).colorScheme.surface,
                    child: EmptyView(
                      icon: Icons.no_photography_rounded,
                      message: t.cameraError,
                      action: FilledButton.icon(
                        onPressed: () => context.go('/distributor/search'),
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
                        borderRadius: BorderRadius.circular(24),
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
