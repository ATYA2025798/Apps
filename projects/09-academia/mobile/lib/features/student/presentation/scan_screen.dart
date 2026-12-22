import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/academy_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
          const Center(child: _Frame()),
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
                    decoration: BoxDecoration(color: const Color(0xFFB3261E), borderRadius: BorderRadius.circular(AppTheme.control)),
                    child: Text(
                      _error!,
                      style: const TextStyle(color: Colors.white),
                      textAlign: TextAlign.center,
                    ),
                  ),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(color: UiColors.night, borderRadius: BorderRadius.circular(AppTheme.control)),
                  child: _sending
                      ? Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const SizedBox.square(dimension: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white)),
                            const SizedBox(width: 8),
                            Text(t.sending, style: const TextStyle(color: Colors.white)),
                          ],
                        )
                      : Text(
                          t.pointCamera,
                          style: const TextStyle(color: Colors.white),
                          textAlign: TextAlign.center,
                        ),
                ),
              ],
            ),
          ),
        ],
      );
    }

    return Scaffold(
      appBar: AppBar(title: Text(t.scanTitle)),
      body: body,
    );
  }
}

/// The student's seat fills as soon as the server has recorded the scan.
class _ResultView extends StatelessWidget {
  const _ResultView({required this.result, required this.onAgain});

  final ScanResult result;
  final VoidCallback onAgain;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return ColoredBox(
      key: const Key('scanResult'),
      color: UiColors.night,
      child: SafeArea(
        top: false,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Expanded(child: HallScene.student(present: true, open: true)),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 24, 20, 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    result.message,
                    style: const TextStyle(fontSize: 24, height: 1.4, fontWeight: FontWeight.w700, color: Colors.white),
                  ),
                  if (result.courseTitle != null)
                    Text(result.courseTitle!, style: const TextStyle(fontSize: 15, height: 1.6, color: UiColors.nightText)),
                  if (result.status == 'late' && !result.alreadyRecorded)
                    Padding(padding: const EdgeInsets.only(top: 8), child: StateWord(t.statusLate, UiColors.here, onNight: true)),
                  const SizedBox(height: 24),
                  FilledButton(
                    key: const Key('scanDone'),
                    style: FilledButton.styleFrom(backgroundColor: Colors.white, foregroundColor: UiColors.night),
                    onPressed: () => Navigator.of(context).maybePop(),
                    child: Text(t.done),
                  ),
                  TextButton(
                    style: TextButton.styleFrom(foregroundColor: Colors.white),
                    onPressed: onAgain,
                    child: Text(t.scanAgain),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Four corners around the place for the code, like the marks of a code itself.
class _Frame extends StatelessWidget {
  const _Frame();

  @override
  Widget build(BuildContext context) => SizedBox.square(
    dimension: 260,
    child: Stack(
      children: [
        for (final (a, top, left) in const [
          (Alignment.topLeft, true, true),
          (Alignment.topRight, true, false),
          (Alignment.bottomLeft, false, true),
          (Alignment.bottomRight, false, false),
        ])
          Align(
            alignment: a,
            child: Container(
              width: 54,
              height: 54,
              decoration: BoxDecoration(
                border: Border(
                  top: top ? _side : BorderSide.none,
                  bottom: top ? BorderSide.none : _side,
                  left: left ? _side : BorderSide.none,
                  right: left ? BorderSide.none : _side,
                ),
              ),
            ),
          ),
      ],
    ),
  );

  static const _side = BorderSide(color: Colors.white, width: 6);
}
