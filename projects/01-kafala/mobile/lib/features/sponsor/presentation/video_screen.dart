import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:video_player/video_player.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../data/sponsor_repository.dart';

/// Streams the delivery video with the bearer token and reports the view (first_viewed_at).
class VideoScreen extends ConsumerStatefulWidget {
  const VideoScreen({super.key, required this.delivery});

  final Map<String, dynamic> delivery;

  @override
  ConsumerState<VideoScreen> createState() => _VideoScreenState();
}

class _VideoScreenState extends ConsumerState<VideoScreen> {
  VideoPlayerController? _c;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final token = await ref.read(secureStoreProvider).token();
      final c = VideoPlayerController.networkUrl(
        Uri.parse(widget.delivery['video_url'] as String),
        httpHeaders: {if (token != null) 'Authorization': 'Bearer $token'},
      );
      await c.initialize();
      await c.play();
      if (!mounted) {
        await c.dispose();
        return;
      }
      setState(() => _c = c);
      ref.read(sponsorRepositoryProvider).markViewed(widget.delivery['id'] as int).ignore();
    } catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  @override
  void dispose() {
    _c?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = _c;
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(title: Text(widget.delivery['period_label'] as String), backgroundColor: Colors.black, foregroundColor: Colors.white),
      body: Center(
        child: _error != null
            ? Text(t.errorNetwork, style: const TextStyle(color: Colors.white))
            : c == null
            ? const CircularProgressIndicator()
            : Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  AspectRatio(aspectRatio: c.value.aspectRatio, child: VideoPlayer(c)),
                  VideoProgressIndicator(
                    c,
                    allowScrubbing: true,
                    colors: const VideoProgressColors(
                      playedColor: UiColors.seen,
                      bufferedColor: Colors.white38,
                      backgroundColor: Colors.white24,
                    ),
                    padding: const EdgeInsets.all(12),
                  ),
                  IconButton(
                    iconSize: 56,
                    color: Colors.white,
                    tooltip: c.value.isPlaying ? t.pause : t.play,
                    icon: Icon(c.value.isPlaying ? Icons.pause_circle_rounded : Icons.play_circle_rounded),
                    onPressed: () => setState(() => c.value.isPlaying ? c.pause() : c.play()),
                  ),
                ],
              ),
      ),
    );
  }
}
