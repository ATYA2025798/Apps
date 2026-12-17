import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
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
        _rotation = QrRotation(fetchedAt: ref.read(clockProvider)(), rotateSeconds: f.rotateSeconds, expiresAt: f.expiresAt.toLocal());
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
      backgroundColor: AppTokens.surfaceDark,
      appBar: AppBar(backgroundColor: AppTokens.surfaceDark, foregroundColor: AppTokens.onSurfaceDark, title: Text(t.showQr)),
      body: f == null
          ? (_error != null ? ErrorView(error: _error!, onRetry: _fetch) : const Center(child: CircularProgressIndicator()))
          : LayoutBuilder(
              builder: (context, c) {
                final size = (c.biggest.shortestSide - 48).clamp(160.0, 640.0);
                return Center(
                  child: SingleChildScrollView(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(AppTokens.radiusLG)),
                          child: QrImageView(
                            key: ValueKey(f.payload),
                            data: f.payload,
                            size: size - 32,
                            eyeStyle: const QrEyeStyle(eyeShape: QrEyeShape.square, color: AppTokens.onSurface),
                            dataModuleStyle: const QrDataModuleStyle(dataModuleShape: QrDataModuleShape.square, color: AppTokens.onSurface),
                            semanticsLabel: t.showQr,
                          ),
                        ),
                        const SizedBox(height: 12),
                        SizedBox(
                          width: size,
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(99),
                            child: LinearProgressIndicator(value: _rotation!.progress(now), minHeight: 8, color: AppTokens.accent, backgroundColor: Colors.white12),
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(t.qrRefreshIn(_rotation!.secondsLeft(now)), key: const Key('qrCountdown'), style: const TextStyle(color: AppTokens.onSurfaceDark)),
                        const SizedBox(height: 16),
                        Text(
                          t.presentCount(f.presentCount, f.enrolledCount),
                          key: const Key('qrPresent'),
                          style: const TextStyle(color: AppTokens.accent, fontSize: 28, fontWeight: FontWeight.w700),
                        ),
                        if (_error != null) Text(errorMessage(t, _error!), style: const TextStyle(color: AppTokens.danger)),
                      ],
                    ),
                  ),
                );
              },
            ),
    );
  }
}
