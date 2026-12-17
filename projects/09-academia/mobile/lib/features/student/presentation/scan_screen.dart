import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../../academy/data/models.dart';

/// Camera scanner for the rotating hall QR. Online only: the payload expires after 45 s, so an offline queue
/// would always be rejected (decision recorded in docs/ANALYSIS.md).
class ScanScreen extends ConsumerStatefulWidget {
  const ScanScreen({super.key});

  @override
  ConsumerState<ScanScreen> createState() => _ScanScreenState();
}

class _ScanScreenState extends ConsumerState<ScanScreen> {
  bool _sending = false;
  ScanResult? _result;
  String? _error;
  String? _lastCode;

  Future<void> _onCode(String code) async {
    if (_sending || _result != null || code == _lastCode) return;
    final t = AppLocalizations.of(context);
    _lastCode = code;
    if (!looksLikeAttendanceQr(code)) {
      setState(() => _error = t.notAcademiaQr);
      return;
    }
    setState(() {
      _sending = true;
      _error = null;
    });
    try {
      final r = await ref.read(studentRepositoryProvider).scan(code);
      ref.invalidate(scheduleProvider);
      ref.invalidate(enrollmentsProvider);
      if (mounted) setState(() => _result = r);
    } catch (e) {
      if (mounted) setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  void _again() => setState(() {
    _result = null;
    _error = null;
    _lastCode = null;
  });

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final online = ref.watch(connectivityProvider).value ?? true;
    final builder = ref.watch(scannerBuilderProvider);

    Widget body;
    if (_result != null) {
      body = _ResultView(result: _result!, onAgain: _again);
    } else if (!online) {
      body = EmptyView(icon: Icons.wifi_off_rounded, message: t.offlineScan);
    } else {
      body = Stack(
        children: [
          Positioned.fill(
            child: builder != null
                ? builder(context, _onCode)
                : MobileScanner(
                    controller: MobileScannerController(formats: const [BarcodeFormat.qrCode], detectionSpeed: DetectionSpeed.noDuplicates),
                    onDetect: (capture) {
                      final v = capture.barcodes.firstOrNull?.rawValue;
                      if (v != null) _onCode(v);
                    },
                    errorBuilder: (context, error) => EmptyView(icon: Icons.no_photography_rounded, message: t.cameraDenied),
                  ),
          ),
          Center(
            child: Container(
              width: 260,
              height: 260,
              decoration: BoxDecoration(
                border: Border.all(color: AppTokens.accent, width: 4),
                borderRadius: BorderRadius.circular(AppTokens.radiusLG),
              ),
            ),
          ),
          Positioned(
            left: 16,
            right: 16,
            bottom: 24,
            child: Column(
              children: [
                if (_error != null)
                  Container(
                    key: const Key('scanError'),
                    padding: const EdgeInsets.all(12),
                    margin: const EdgeInsets.only(bottom: 8),
                    decoration: BoxDecoration(color: AppTokens.danger, borderRadius: BorderRadius.circular(AppTokens.radiusMD)),
                    child: Text(_error!, style: const TextStyle(color: Colors.white), textAlign: TextAlign.center),
                  ),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(color: Colors.black54, borderRadius: BorderRadius.circular(AppTokens.radiusMD)),
                  child: _sending
                      ? Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const SizedBox.square(dimension: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white)),
                            const SizedBox(width: 8),
                            Text(t.sending, style: const TextStyle(color: Colors.white)),
                          ],
                        )
                      : Text(t.pointCamera, style: const TextStyle(color: Colors.white), textAlign: TextAlign.center),
                ),
              ],
            ),
          ),
        ],
      );
    }

    return Scaffold(appBar: AppBar(title: Text(t.scanTitle)), body: body);
  }
}

class _ResultView extends StatelessWidget {
  const _ResultView({required this.result, required this.onAgain});

  final ScanResult result;
  final VoidCallback onAgain;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final late = result.status == 'late';
    final color = result.alreadyRecorded ? AppTokens.info : (late ? AppTokens.warning : AppTokens.success);
    return Center(
      key: const Key('scanResult'),
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(result.alreadyRecorded ? Icons.info_rounded : Icons.check_circle_rounded, size: 96, color: color),
            const SizedBox(height: 16),
            Text(result.message, textAlign: TextAlign.center, style: Theme.of(context).textTheme.headlineSmall),
            if (result.courseTitle != null) ...[const SizedBox(height: 8), Text(result.courseTitle!, textAlign: TextAlign.center)],
            const SizedBox(height: 32),
            FilledButton(key: const Key('scanDone'), onPressed: () => Navigator.of(context).maybePop(), child: Text(t.done)),
            TextButton(onPressed: onAgain, child: Text(t.scanAgain)),
          ],
        ),
      ),
    );
  }
}
