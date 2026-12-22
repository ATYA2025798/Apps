import 'dart:async';

import 'package:camera/camera.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/config.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';

/// In-app recorder with a visible countdown; stops automatically at the 3-minute limit.
class VideoRecorder extends StatefulWidget {
  const VideoRecorder({super.key, required this.onRecorded, this.maxSeconds = AppConfig.maxVideoSeconds});

  final void Function(String path, int seconds) onRecorded;
  final int maxSeconds;

  @override
  State<VideoRecorder> createState() => _VideoRecorderState();
}

class _VideoRecorderState extends State<VideoRecorder> {
  CameraController? _controller;
  Timer? _timer;
  int _elapsed = 0;
  bool _recording = false;
  bool _failed = false;

  @override
  void initState() {
    super.initState();
    _init();
  }

  Future<void> _init() async {
    try {
      final cams = await availableCameras();
      final back = cams.firstWhere((c) => c.lensDirection == CameraLensDirection.back, orElse: () => cams.first);
      final c = CameraController(back, ResolutionPreset.high, enableAudio: true);
      await c.initialize();
      if (!mounted) {
        await c.dispose();
        return;
      }
      setState(() => _controller = c);
    } catch (_) {
      if (mounted) setState(() => _failed = true);
    }
  }

  Future<void> _start() async {
    await _controller!.startVideoRecording();
    setState(() {
      _recording = true;
      _elapsed = 0;
    });
    _timer = Timer.periodic(const Duration(seconds: 1), (t) {
      setState(() => _elapsed++);
      if (_elapsed >= widget.maxSeconds) _stop();
    });
  }

  Future<void> _stop() async {
    _timer?.cancel();
    if (!_recording) return;
    final file = await _controller!.stopVideoRecording();
    setState(() => _recording = false);
    widget.onRecorded(file.path, _elapsed);
  }

  @override
  void dispose() {
    _timer?.cancel();
    _controller?.dispose();
    super.dispose();
  }

  String _fmt(int s) => '${(s ~/ 60).toString().padLeft(2, '0')}:${(s % 60).toString().padLeft(2, '0')}';

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    if (_failed) return Center(child: Text(t.cameraUnavailable, textAlign: TextAlign.center));
    final c = _controller;
    if (c == null) return const Center(child: CircularProgressIndicator());
    final remaining = widget.maxSeconds - _elapsed;
    return Stack(
      children: [
        Positioned.fill(
          child: ClipRRect(borderRadius: BorderRadius.circular(AppTheme.card), child: CameraPreview(c)),
        ),
        Positioned(
          top: 12,
          left: 12,
          child: DecoratedBox(
            decoration: BoxDecoration(
              color: _recording ? const Color(0xFFB91C1C) : Colors.black54,
              borderRadius: BorderRadius.circular(AppTheme.control),
            ),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              child: Text(
                _recording ? '${_fmt(_elapsed)} / ${_fmt(widget.maxSeconds)}' : t.videoLimit(widget.maxSeconds),
                style: const TextStyle(color: Colors.white, fontFeatures: [FontFeature.tabularFigures()]),
                textDirection: TextDirection.ltr,
              ),
            ),
          ),
        ),
        if (_recording && remaining <= 15)
          Positioned(
            top: 56,
            left: 12,
            child: Text('$remaining', style: const TextStyle(color: Colors.white, fontSize: 28)),
          ),
        Positioned(
          bottom: 16,
          left: 0,
          right: 0,
          child: Center(
            child: FilledButton.icon(
              style: FilledButton.styleFrom(
                backgroundColor: _recording ? const Color(0xFFB91C1C) : context.ui.action,
                minimumSize: const Size(180, 56),
              ),
              onPressed: _recording ? _stop : _start,
              icon: Icon(_recording ? Icons.stop_rounded : Icons.fiber_manual_record_rounded),
              label: Text(_recording ? t.stopRecording : t.recordVideo),
            ),
          ),
        ),
      ],
    );
  }
}
