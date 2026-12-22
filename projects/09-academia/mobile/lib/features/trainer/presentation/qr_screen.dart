import 'dart:async';
import 'dart:math' as math;

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/academy_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../data/trainer_models.dart';

/// Full-screen rotating QR for the hall (phone or tablet): a new signed payload every 30 s + live counter.
class QrScreen extends ConsumerStatefulWidget {
  const QrScreen({super.key, required this.sessionId});

  final int sessionId;

  @override
  ConsumerState<QrScreen> createState() => _QrScreenState();
}

class _QrScreenState extends ConsumerState<QrScreen> {
  QrFrame? _frame;
  QrRotation? _rotation;
  Object? _error;
  Timer? _ticker;
  bool _loading = false;

  @override
  void initState() {
    super.initState();
    _fetch();
    _ticker = Timer.periodic(const Duration(seconds: 1), (_) => _tick());
  }

  @override
  void dispose() {
    _ticker?.cancel();
    super.dispose();
  }

  void _tick() {
    if (!mounted) return;
    final now = ref.read(clockProvider)();
    if (_rotation != null && _rotation!.due(now)) {
      _fetch();
    } else {
      setState(() {});
    }
  }

  Future<void> _fetch() async {
    if (_loading) return;
    _loading = true;
    try {
      final f = await ref.read(trainerRepositoryProvider).qr(widget.sessionId);
      if (!mounted) return;
      setState(() {
        _frame = f;
        _error = null;
        // Counted from the arrival on this phone, not from the server's hour: a phone clock a minute ahead would ask every second.
        final now = ref.read(clockProvider)();
        _rotation = QrRotation(fetchedAt: now, rotateSeconds: f.rotateSeconds, expiresAt: now.add(Duration(seconds: f.ttlSeconds)));
      });
    } catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      _loading = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final f = _frame;
    final now = ref.read(clockProvider)();
    return Scaffold(
      backgroundColor: UiColors.night,
      appBar: AppBar(
        backgroundColor: UiColors.night,
        foregroundColor: Colors.white,
        title: Text(t.showQr, style: const TextStyle(color: Colors.white)),
        shape: const Border(),
      ),
      body: f == null
          ? (_error != null
                ? Theme(
                    data: AppTheme.dark(),
                    child: ErrorView(error: _error!, onRetry: _fetch),
                  )
                : const Center(child: CircularProgressIndicator(color: Colors.white)))
          : LayoutBuilder(
              builder: (context, c) {
                final size = (c.biggest.shortestSide - 40).clamp(160.0, 640.0);
                return Center(
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    child: SizedBox(
                      width: size,
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          // The board turns over when the code is renewed.
                          AnimatedSwitcher(
                            duration: MediaQuery.disableAnimationsOf(context) ? Duration.zero : const Duration(milliseconds: 520),
                            layoutBuilder: (now, before) => Stack(alignment: Alignment.center, children: [...before, ?now]),
                            transitionBuilder: (child, a) => AnimatedBuilder(
                              animation: a,
                              child: child,
                              builder: (_, child) => Visibility(
                                visible: a.value > .5,
                                maintainState: true,
                                child: Transform(
                                  alignment: Alignment.center,
                                  transform: Matrix4.identity()
                                    ..setEntry(3, 2, .0009)
                                    ..rotateY((1 - Curves.easeInOut.transform(a.value)) * math.pi),
                                  child: child,
                                ),
                              ),
                            ),
                            child: Container(
                              key: ValueKey(f.payload),
                              padding: const EdgeInsets.all(18),
                              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(AppTheme.card)),
                              child: QrImageView(
                                data: f.payload,
                                size: size - 36,
                                padding: EdgeInsets.zero,
                                eyeStyle: const QrEyeStyle(eyeShape: QrEyeShape.square, color: Color(0xFF16143A)),
                                dataModuleStyle: const QrDataModuleStyle(
                                  dataModuleShape: QrDataModuleShape.square,
                                  color: Color(0xFF16143A),
                                ),
                                semanticsLabel: t.showQr,
                              ),
                            ),
                          ),
                          const SizedBox(height: 14),
                          LinearProgressIndicator(
                            value: _rotation!.progress(now),
                            minHeight: 5,
                            color: UiColors.nightText,
                            backgroundColor: UiColors.nightLine,
                          ),
                          const SizedBox(height: 6),
                          Text(
                            t.qrRefreshIn(_rotation!.secondsLeft(now)),
                            key: const Key('qrCountdown'),
                            style: const TextStyle(fontSize: 14, color: UiColors.nightText, fontFeatures: UiType.digits),
                          ),
                          const SizedBox(height: 20),
                          Text(
                            t.presentCount(f.presentCount, f.enrolledCount),
                            key: const Key('qrPresent'),
                            style: UiType.figure.copyWith(color: UiColors.here),
                          ),
                          const SizedBox(height: 10),
                          SeatStrip(
                            filled: f.presentCount,
                            held: f.enrolledCount,
                            size: (size / (f.enrolledCount * 1.25)).clamp(9, 20),
                            onNight: true,
                          ),
                          if (_error != null)
                            Padding(
                              padding: const EdgeInsets.only(top: 16),
                              child: Text(errorMessage(t, _error!), style: const TextStyle(color: Color(0xFFF58B82))),
                            ),
                        ],
                      ),
                    ),
                  ),
                );
              },
            ),
    );
  }
}
